# Deploying and restoring smileagile.io on AWS

Step-by-step guide to bring www.smileagile.io back online with version **1.1.0** (PHP 8.4):
1. Restore the MySQL database from a snapshot of DB instance `<old-db-instance-id>` (MySQL 8.0.42)
2. Deploy to the Elastic Beanstalk environment `<environment-id>` on the PHP 8.4 platform

SmileAgile isn't a critical service, so every choice below favours **lowest cost** over high availability.

> - Prices are approximate, for `us-east-1`, and change over time: check the AWS pricing pages before deciding.
> - Commands run on your Mac unless stated otherwise. Replace `<…>` placeholders with your values.
> - `<environment-id>` is the Elastic Beanstalk environment ID (`e-` followed by 10 characters): `aws elasticbeanstalk describe-environments --query "Environments[].[EnvironmentName,EnvironmentId]" --output table`. `<old-db-instance-id>` is the identifier of the database instance the snapshots come from (step 1.1).
> - Each step gives the AWS CLI command and the matching console path.

## Target architecture (cheapest reasonable setup)

```
Visitors ──HTTPS──> CloudFront (free tier) ──HTTP──> Elastic Beanstalk, single instance
   (certificate: ACM, free)                          t4g.micro (Graviton), PHP 8.4, Amazon Linux 2023
                                                                  │
                                                                  ▼
                                                     RDS MySQL 8.4, db.t4g.micro, Single-AZ
```

| Resource | Setting | Approx. cost / month |
|---|---|---|
| EC2 (Elastic Beanstalk) | 1 × `t4g.micro`, **single instance, no load balancer** | ~$6 |
| Public IPv4 address | 1 (AWS charges every public IPv4 since 2024) | ~$3.65 |
| RDS MySQL | `db.t4g.micro`, **Single-AZ**, gp3 20 GiB | ~$12 + ~$2.30 |
| RDS backups | 1-day retention, up to the DB size | free |
| CloudFront + ACM certificate | HTTPS in front of the instance | free at this traffic |
| Route 53 | 1 hosted zone | $0.50 |
| **Total** | | **~$25** |

Traps that cost far more than the service itself (all covered below):

| Trap | Extra cost / month |
|---|---|
| **MySQL 8.0 left running**: RDS Extended Support since 31 July 2026, billed per vCPU-hour (2 vCPUs for a `db.t4g.micro`) | **~$146** |
| Application Load Balancer (+ its 2 public IPv4 addresses) | ~$16 + ~$7 |
| Multi-AZ database | doubles the RDS price |
| NAT Gateway left in the VPC | ~$33 |
| Old DB instance kept "stopped" (still billed for storage, restarts by itself after 7 days) | ~$15+ |

---

## 0. Before you start

### 0.1 Tools and sign-in
Installed on this Mac:

| Tool | Version | Update |
|---|---|---|
| AWS CLI v2 | 2.37.5 (`~/.local/bin/aws`) | Re-run the AWS CLI installer from the [AWS CLI install page](https://docs.aws.amazon.com/cli/latest/userguide/getting-started-install.html) |
| EB CLI | 3.27.3, **the latest release** (29 June 2026) | `~/.ebcli-virtual-env/bin/pip install --upgrade awsebcli` |

Sign in with the deploy user of step 0.1b (not the root user). `aws login` opens the browser, then stores **temporary** credentials that refresh automatically. No long-lived access keys are stored on the Mac, so there's nothing to leak.
```bash
aws login --region us-east-1
```
```bash
aws configure set region us-east-1
```
Check which account you're using:
```bash
aws sts get-caller-identity
```
The EB CLI reads the same credentials: sign in once for both. When the session expires, run `aws login` again.

Region `us-east-1` is the one used by the existing environment names (`smileagile-*.us-east-1.elasticbeanstalk.com`).

For a shell on the instance without SSH keys (step 2.8), also install the Session Manager plugin:
```bash
brew install --cask session-manager-plugin
```

### 0.1b A deploy user (do it once, then stop using the root user)
Signing in as the account's root user works, but root can do everything (including closing the account). Deploying needs much less. Do steps 1 and 2 once, signed in as the account owner.

1. **Create the user** (console: IAM → Users → Create user), named `smileagile-deployer`:
   - tick **Provide user access to the AWS Management Console** and choose a password in the console (never in a command line), with **User must create a new password at next sign-in** (the console then attaches `IAMUserChangePassword`)
   - **Attach policies directly**, two AWS managed policies:
     - **`AdministratorAccess-AWSElasticBeanstalk`**: `eb deploy`, `eb setenv`, `eb status`, `eb events`, `eb logs`
     - **`SignInLocalDevelopmentAccess`**: `aws login` needs it to turn the browser sign-in into CLI credentials (`signin:AuthorizeOAuth2Access`, `signin:CreateOAuth2Token`). Without it, the console sign-in works but `aws login` ends on a `400 Bad Request` page. The root user doesn't need it
   - **no access keys**: `aws login` uses temporary credentials
   - then IAM → the user → **Security credentials** → **Assign MFA device**

   CLI equivalent (the password and the MFA device are set in the console):
   ```bash
   aws iam create-user --user-name smileagile-deployer
   ```
   ```bash
   aws iam attach-user-policy --user-name smileagile-deployer --policy-arn arn:aws:iam::aws:policy/AdministratorAccess-AWSElasticBeanstalk
   ```
   ```bash
   aws iam attach-user-policy --user-name smileagile-deployer --policy-arn arn:aws:iam::aws:policy/SignInLocalDevelopmentAccess
   ```
2. **Sign in as that user** on the Mac: `aws login --region us-east-1`, and in the browser choose the IAM user sign-in (account ID or alias, user name, password, MFA code). Check it:
   ```bash
   aws sts get-caller-identity --query Arn --output text
   ```
   It must end with `user/smileagile-deployer`, not `:root`. Then `eb status`, and the deploy of step 2.
3. **Allow the snapshot before a deploy** (a release upgrading the database starts with one, f.e. 8.1, 9.4). The managed policies don't allow it (`AccessDenied ... rds:CreateDBSnapshot`). An inline policy, as narrow as possible: create a snapshot of `smileagile-db` only, named `smileagile-before-*` only, and watch it. Save it as `snapshot-policy.json`:
   ```json
   {
     "Version": "2012-10-17",
     "Statement": [
       {
         "Sid": "SnapshotBeforeDeploy",
         "Effect": "Allow",
         "Action": "rds:CreateDBSnapshot",
         "Resource": [
           "arn:aws:rds:us-east-1:<account-id>:db:smileagile-db",
           "arn:aws:rds:us-east-1:<account-id>:snapshot:smileagile-before-*"
         ]
       },
       {
         "Sid": "WatchTheSnapshot",
         "Effect": "Allow",
         "Action": "rds:DescribeDBSnapshots",
         "Resource": "*"
       }
     ]
   }
   ```
   Attach it as the account owner (or an administrator): the deploy user can't change IAM. The `file://` prefix matters: without it, the CLI sends the file's name as the policy (`MalformedPolicyDocument: Syntax errors in policy`).
   ```bash
   aws iam put-user-policy --user-name smileagile-deployer --policy-name SmileagileSnapshotBeforeDeploy --policy-document file://snapshot-policy.json
   ```
   Check it (back as the deploy user): `aws rds create-db-snapshot --db-instance-identifier smileagile-db --db-snapshot-identifier test-1` is refused (not `smileagile-before-*`), `smileagile-before-<version>` works.

   Why both resources: `CreateDBSnapshot` checks the database **and** the new snapshot's name; the name is what keeps the user to `smileagile-before-*`. `DescribeDBSnapshots` only reads metadata (for `aws rds wait db-snapshot-available`), and can't be restricted to a resource. Deliberately **not** allowed: deleting (`DeleteDBSnapshot`), restoring (`RestoreDBInstanceFromDBSnapshot`), sharing with other accounts (`ModifyDBSnapshotAttribute`), copying (`CopyDBSnapshot`): those stay with the account owner. The worst a leaked deploy user can do with it: snapshots, billed per GB-month.
4. **Allow the upload of a large release** (1.11.0 and later, about 8 MB with Swagger UI): past its threshold, the EB CLI uploads the zip to the release bucket in parts, and `AdministratorAccess-AWSElasticBeanstalk` doesn't allow listing them (`NotAuthorizedError ... s3:ListBucketMultipartUploads on resource "arn:aws:s3:::elasticbeanstalk-us-east-1-<account-id>"`). An inline policy, the release bucket only. Save it as `eb-multipart-policy.json` (outside the repository, as the snapshot's):
   ```json
   {
     "Version": "2012-10-17",
     "Statement": [
       {
         "Sid": "ListTheReleaseUploads",
         "Effect": "Allow",
         "Action": "s3:ListBucketMultipartUploads",
         "Resource": "arn:aws:s3:::elasticbeanstalk-us-east-1-<account-id>"
       },
       {
         "Sid": "UploadTheReleaseInParts",
         "Effect": "Allow",
         "Action": ["s3:PutObject", "s3:ListMultipartUploadParts", "s3:AbortMultipartUpload"],
         "Resource": "arn:aws:s3:::elasticbeanstalk-us-east-1-<account-id>/*"
       }
     ]
   }
   ```
   Attach it as the account owner (or an administrator), as step 3:
   ```bash
   aws iam put-user-policy --user-name smileagile-deployer --policy-name SmileagileEbMultipartUpload --policy-document file://eb-multipart-policy.json
   ```
   Check it: `eb deploy` as the deploy user. Never deploy with the root user's credentials instead (step 5).
5. **Lock the root user**: MFA on, no access keys, and use it only for what the deploy user can't do.

**Why a managed policy, not a narrower one.** A first policy allowed only the Elastic Beanstalk calls on this application and the release bucket (`SmileagileDeploy`, #910). It wasn't enough: `eb setenv` and `eb deploy` change the environment, and Elastic Beanstalk applies the change through the environment's CloudFormation stack, then EC2 and Auto Scaling, **with the caller's permissions**. The first missing action was `cloudformation:GetTemplate` on `awseb-<environment-id>-stack`, and more would follow (`UpdateStack`, the EC2 and Auto Scaling calls). `AdministratorAccess-AWSElasticBeanstalk` is maintained by AWS for exactly these commands. If `SmileagileDeploy` is still attached, it's redundant: detach it (`aws iam detach-user-policy --user-name smileagile-deployer --policy-arn arn:aws:iam::<account-id>:policy/SmileagileDeploy`).

What this user can do: deploy and configure Elastic Beanstalk environments, and the services they drive (CloudFormation, EC2, Auto Scaling, its S3 bucket, CloudWatch…); create the snapshot of `smileagile-db` before a deploy (step 3); upload a large release in parts (step 4). It's broader than "this application only": keep it for deploying. What it can't do: IAM users and policies, billing, account settings, CloudFront, Route 53, deleting or restoring a snapshot. Use an administrator user for those (f.e. the CloudFront behavior of step 8.3).

The EB CLI error `LoginError ... refreshing a login session profile` is not a permission error: the session expired, run `aws login` again.

### 0.2 Budget alert (do this first, it's free)
Create a $30 monthly budget with an email alert at 80%:
```bash
aws budgets create-budget --account-id "$(aws sts get-caller-identity --query Account --output text)" --budget '{"BudgetName":"smileagile-monthly","BudgetLimit":{"Amount":"30","Unit":"USD"},"TimeUnit":"MONTHLY","BudgetType":"COST"}' --notifications-with-subscribers '[{"Notification":{"NotificationType":"ACTUAL","ComparisonOperator":"GREATER_THAN","Threshold":80,"ThresholdType":"PERCENTAGE"},"Subscribers":[{"SubscriptionType":"EMAIL","Address":"<your-email>"}]}]'
```
Console: Billing and Cost Management → **Budgets**.

Also enable Billing and Cost Management → **Cost Anomaly Detection** (free, console): it emails you when a service suddenly costs more, like the MySQL Extended Support charge (issue #873).

### 0.3 Collect the secrets
The app reads these environment variables (`src/classes/Core/Env.php`):

| Variable | Value | Warning |
|---|---|---|
| `RDS_HOSTNAME` | Endpoint of the restored database (step 1.4) | |
| `RDS_PORT` | `3306` | |
| `RDS_USERNAME` / `RDS_PASSWORD` | The app's MySQL user | The database name is hardcoded: `team_happiness` |
| `JWT_SECRET` | At least **32 characters** | `lcobucci/jwt` 5 and `firebase/php-jwt` 7 reject shorter keys: nobody could log in |
| `PWD_PEPPER` | **The same value as before** | A different pepper makes **every existing password invalid** |
| `SMTP_USERNAME` / `SMTP_PASSWORD` | The **Amazon SES SMTP credentials** (not an AWS access key) | Missing or wrong: no email (sign-up, email validation, password reset); see step 2.8, *Emails* |
| `SMTP_HOST` | **Never set in production**: the dev, CI and UAT stacks' mail catcher (Mailpit) | Set: the emails go to that host, not to SES, without a login |
| `ORIGIN_VERIFY_SECRET` | At least **32 characters**, the value of CloudFront's `X-Origin-Verify` header (step 12) | Missing: the site in maintenance (read only); different from CloudFront's: every request refused (`403`) |

If the environment still exists, save its current values. First find its name and application (step 2.1 has more details):
```bash
aws elasticbeanstalk describe-environments --environment-ids <environment-id> --include-deleted --query "Environments[].[ApplicationName,EnvironmentName,Status]" --output table
```
Then print its environment variables:
```bash
aws elasticbeanstalk describe-configuration-settings --application-name <application> --environment-name <environment> --query "ConfigurationSettings[0].OptionSettings[?Namespace=='aws:elasticbeanstalk:application:environment'].[OptionName,Value]" --output table
```
Keep them in your password manager. If the environment was terminated, look for a saved configuration:
```bash
aws elasticbeanstalk describe-applications --query "Applications[].[ApplicationName,ConfigurationTemplates]" --output json
```
Without the old `PWD_PEPPER`, users must reset their password.

### 0.4 Build the release zip
The release is built from the Git tag `v1.1.0`, which contains `DEPLOYED_ENV = self::_PROD` and version `1.1.0`.

1. Make sure `~/.docker-build.env` exists and contains your `GITHUB_TOKEN`.
2. Build:
   ```bash
   make build -- -t v1.1.0 -f prod
   ```
3. Check the zip `~/happy_zips/smileagile-1.1.0-prod.zip`:
   ```bash
   unzip -l ~/happy_zips/smileagile-1.1.0-prod.zip | grep -E "composer\.(json|lock)|\.ebextensions/" | head
   ```
   ```bash
   unzip -p ~/happy_zips/smileagile-1.1.0-prod.zip src/classes/Core/Env.php | grep -E "DEPLOYED_ENV =|VERSION_"
   ```
   Expected: `composer.lock` is in the zip, `DEPLOYED_ENV = self::_PROD`, version constants `1`, `1`, `0`.

### 0.5 Test MySQL 8.4 in dev
The restore (step 1.4) upgrades the database to MySQL 8.4, so test the app on 8.4 first:
1. In `scripts/docker/docker-compose-dev.yml`, set `image: mysql:8.4` and **remove** `--default-authentication-plugin=mysql_native_password` from `command:`. That option no longer exists in 8.4: MySQL won't start with it.
2. Load a copy of the data (or `scripts/database/database.sql`), start the app, run `composer test`, log in.
3. Watch for authentication errors: MySQL 8.4 disables the old `mysql_native_password` plugin by default. If the app user was created with it, switch it to `caching_sha2_password` and check that PHP (PDO / mysqlnd) still connects:
   ```sql
   ALTER USER '<RDS_USERNAME>'@'%' IDENTIFIED WITH caching_sha2_password BY '<password>';
   ```

### 0.6 Known issue to fix soon
Some code reads the JWT without checking its signature (`Charts\Controller::drawByToken()`, `Core\Middleware\UserProfile`, `Auth\AclMiddleware`): anyone can forge a public chart link for any team. Plan a **1.1.1** with the fix shortly after this deployment.

---

## 1. Restore the MySQL database

### 1.1 Find the snapshot
Manual and automated snapshots of the old instance:
```bash
aws rds describe-db-snapshots --db-instance-identifier <old-db-instance-id> --query "DBSnapshots[].[DBSnapshotIdentifier,SnapshotCreateTime,EngineVersion,AllocatedStorage,SnapshotType,VpcId]" --output table
```
Backups kept after the instance was deleted:
```bash
aws rds describe-db-instance-automated-backups --db-instance-identifier <old-db-instance-id> --query "DBInstanceAutomatedBackups[].[DBInstanceAutomatedBackupsArn,Status,RestoreWindow.LatestTime]" --output table
```
Pick the most recent snapshot. Note its **allocated storage** (a restore can't be smaller) and **VPC**.

Console: RDS → **Snapshots** (Manual, System, Backup service tabs) and **Automated backups → Retained**.

Also check whether the old instance still exists:
```bash
aws rds describe-db-instances --db-instance-identifier <old-db-instance-id> --query "DBInstances[].[DBInstanceStatus,DBInstanceClass,EngineVersion,MultiAZ,EngineLifecycleSupport]" --output table
```
If it exists (even **stopped**), it's still billed. It's cleaned up in step 5.

### 1.2 Find the environment's network
The database must be in the same VPC as the Elastic Beanstalk instance, and accept connections from its security group. Find the instance:
```bash
aws elasticbeanstalk describe-environment-resources --environment-id <environment-id> --query "EnvironmentResources.Instances[].Id" --output text
```
Then its VPC and security groups:
```bash
aws ec2 describe-instances --instance-ids <instance-id> --query "Reservations[].Instances[].[VpcId,SecurityGroups[].[GroupId,GroupName]]" --output json
```
The instance security group is named like `awseb-<environment-id>-stack-AWSEBSecurityGroup-…`.

If the environment has no instance (terminated), do step 2.1 first, then come back.

### 1.3 Security group for the database
Create it in the environment's VPC:
```bash
aws ec2 create-security-group --group-name smileagile-db --description "SmileAgile MySQL" --vpc-id <vpc-id> --query GroupId --output text
```
Allow MySQL only from the instance security group:
```bash
aws ec2 authorize-security-group-ingress --group-id <smileagile-db-sg-id> --protocol tcp --port 3306 --source-group <instance-sg-id>
```
No rule open to `0.0.0.0/0`.

Console: EC2 → **Security groups** → Create security group.

### 1.4 Restore the snapshot (and upgrade to MySQL 8.4 at the same time)
MySQL 8.0 is past its end of standard support on RDS. By default, a restore enrolls the instance in **RDS Extended Support** (~$146/month here). With `--engine-lifecycle-support open-source-rds-extended-support-disabled`, RDS instead **upgrades the restored instance automatically** to a supported version: no Extended Support charge. That's why step 0.5 tests the app on MySQL 8.4 first.

```bash
aws rds restore-db-instance-from-db-snapshot --db-instance-identifier smileagile-db --db-snapshot-identifier <snapshot-id> --db-instance-class db.t4g.micro --no-multi-az --storage-type gp3 --allocated-storage 20 --no-publicly-accessible --vpc-security-group-ids <smileagile-db-sg-id> --deletion-protection --auto-minor-version-upgrade --copy-tags-to-snapshot --engine-lifecycle-support open-source-rds-extended-support-disabled --tags Key=project,Value=smileagile
```

| Setting | Value | Why |
|---|---|---|
| Identifier | `smileagile-db` | A stable name, **not** tied to Elastic Beanstalk |
| Class | **`db.t4g.micro`** (Graviton) | Cheapest class that runs MySQL well |
| `--no-multi-az` | Single-AZ | Multi-AZ doubles the cost |
| `--storage-type gp3` | gp3 | Same price as gp2, better baseline |
| `--allocated-storage 20` | 20 GiB | The minimum for gp2 and gp3. Required when the snapshot is smaller (old 5 GiB volumes): without it, the restore fails with `Invalid storage size for engine name mysql and storage type gp3: 5` |
| `--no-publicly-accessible` | Private | Only the app connects |
| `--deletion-protection` | On | |
| `--engine-lifecycle-support …-disabled` | No Extended Support | Automatic upgrade instead of ~$146/month |
| `--tags project=smileagile` | Tag | Filter costs by project in Cost Explorer (activate the tag in Billing → Cost allocation tags) |

Performance Insights, Enhanced Monitoring and log exports stay off (they're billed). If the snapshot isn't in the environment's VPC, add `--db-subnet-group-name <subnet-group>`.

Console: RDS → Snapshots → select the snapshot → **Actions → Restore snapshot**, with the same settings; **uncheck RDS Extended Support**.

Wait for the restore and the automatic upgrade (20–40 minutes):
```bash
aws rds wait db-instance-available --db-instance-identifier smileagile-db
```
Check the result, and note the **endpoint**: it becomes `RDS_HOSTNAME`.
```bash
aws rds describe-db-instances --db-instance-identifier smileagile-db --query "DBInstances[0].[DBInstanceStatus,EngineVersion,EngineLifecycleSupport,DBParameterGroups[0].DBParameterGroupName,Endpoint.Address]" --output table
```
Expected: `available`, engine version `8.4.x`, `open-source-rds-extended-support-disabled`.

If the engine version is still `8.0.x`, the automatic upgrade didn't happen (its pre-checks may have failed): read the events, then do step 1.6. In the actual restore (2026-09-30) the instance stayed on 8.0.42 with Extended Support disabled, so expect to do step 1.6.
```bash
aws rds describe-events --source-type db-instance --source-identifier smileagile-db --duration 180 --query "Events[].[Date,Message]" --output table
```

The master user and password are the ones from the snapshot. If the master user can't log in after the upgrade (old authentication plugin), set a new master password:
```bash
aws rds modify-db-instance --db-instance-identifier smileagile-db --master-user-password '<new-password>' --apply-immediately
```

### 1.5 Check the data
Connect from inside the VPC, for example from the Elastic Beanstalk instance (step 2.8 shows how to open a shell there). On Amazon Linux 2023, the MySQL client is installed with `sudo dnf install -y mariadb105`. Then:
```bash
mysql -h <RDS endpoint> -u <RDS_USERNAME> -p team_happiness -e "select * from setting; select count(*) from user; select count(*) from vote;"
```
You should see the settings rows (including the database version, 14 or more) and your users and votes.

Check the users' authentication plugins, and switch the app user as tested in step 0.5 if needed:
```sql
SELECT user, host, plugin FROM mysql.user;
```

### 1.6 Manual upgrade to MySQL 8.4 (only if step 1.4 left it on 8.0)
Done on 2026-09-30: `8.0.42` to `8.4.9` (the default 8.4 version), about 10 minutes of downtime.

Available upgrade targets:
```bash
aws rds describe-db-engine-versions --engine mysql --engine-version <current 8.0.x> --query "DBEngineVersions[0].ValidUpgradeTarget[?IsMajorVersionUpgrade].EngineVersion" --output text
```
Snapshot first (the upgrade can't be undone in place):
```bash
aws rds create-db-snapshot --db-instance-identifier smileagile-db --db-snapshot-identifier smileagile-db-before-8-4
```
```bash
aws rds wait db-snapshot-available --db-snapshot-identifier smileagile-db-before-8-4
```
Upgrade:
```bash
aws rds modify-db-instance --db-instance-identifier smileagile-db --engine-version 8.4.9 --allow-major-version-upgrade --db-parameter-group-name default.mysql8.4 --apply-immediately
```
The status stays `available` for a few seconds before it becomes `upgrading`, so `aws rds wait db-instance-available` can return immediately. Wait for the new version instead:
```bash
until [ "$(aws rds describe-db-instances --db-instance-identifier smileagile-db --query 'DBInstances[0].[EngineVersion,DBInstanceStatus]' --output text | tr '\t' ' ')" = "8.4.9 available" ]; do sleep 30; done
```
Then check `/health` (`"Database is connected"`) and log in. RDS keeps `mysql_native_password` enabled on 8.4 (`mysql_native_password = ON`, not modifiable), so existing users keep working.

If the pre-upgrade checks fail, the reason is in the console: RDS → `smileagile-db` → Logs & events → `PrePatchCompatibility.log`. The instance stays on 8.0 (and on Extended Support) until it's fixed.

Once the site has run fine for a week or two, delete the safety snapshot: `aws rds delete-db-snapshot --db-snapshot-identifier smileagile-db-before-8-4`.

### 1.7 Backup settings
1-day retention: automated backups up to the DB size are free, and you keep point-in-time restore.
```bash
aws rds modify-db-instance --db-instance-identifier smileagile-db --backup-retention-period 1 --apply-immediately
```
Before every risky change (upgrade, DB migrations), take a **manual snapshot**, named `smileagile-before-<version>` (the deploy user can take it, step 0.1b, 3), and delete old ones you don't need (the account owner: the deploy user can't delete): manual snapshots are billed per GB-month.

---

## 2. Deploy version 1.1.0 on PHP 8.4

### 2.1 Check the environment `<environment-id>`
```bash
aws elasticbeanstalk describe-environments --environment-ids <environment-id> --include-deleted --query "Environments[].[ApplicationName,EnvironmentName,Status,Health,PlatformArn,CNAME,DateUpdated]" --output table
```
Its environment type, instance types and load balancer:
```bash
aws elasticbeanstalk describe-configuration-settings --application-name <application> --environment-name <environment> --query "ConfigurationSettings[0].OptionSettings[?OptionName=='EnvironmentType' || OptionName=='InstanceTypes' || OptionName=='LoadBalancerType' || OptionName=='SystemType'].[Namespace,OptionName,Value]" --output table
```

- **Ready**: continue with step 2.2.
- **Terminated**: a terminated environment can be restored for about 6 weeks after termination:
  ```bash
  eb restore <environment-id>
  ```
  After that, create a new environment (step 2.4, option B).

The platform ARN tells you the current PHP and Amazon Linux versions: it decides between options A and B in step 2.4.

### 2.2 Connect the EB CLI
In the project folder:
```bash
eb init
```
Choose region `us-east-1` and your SmileAgile application, no CodeCommit. Then select the environment:
```bash
eb use <environment>
```
Save the current configuration, to roll back if needed:
```bash
eb config save <environment> --cfg before-php84
```

### 2.3 Remove any database coupled to the environment
A database created by Elastic Beanstalk is **deleted with the environment**. Check whether there's one:
```bash
aws elasticbeanstalk describe-configuration-settings --application-name <application> --environment-name <environment> --query "ConfigurationSettings[0].OptionSettings[?Namespace=='aws:rds:dbinstance'].[OptionName,Value]" --output table
```
If this lists settings (like `DBEngine`, `DBDeletionPolicy`), in the console: Configuration → **Database**:
- Set **Database deletion policy** to *Create snapshot* (or *Retain*).
- Then **Decouple database**, and keep only the standalone `smileagile-db` from step 1.

From now on, the database is independent: you can rebuild or terminate the environment without losing data.

### 2.4 Switch to the PHP 8.4 platform
List the PHP 8.4 platform versions:
```bash
aws elasticbeanstalk list-platform-versions --filters '[{"Type":"PlatformBranchName","Operator":"=","Values":["PHP 8.4 running on 64bit Amazon Linux 2023"]},{"Type":"PlatformStatus","Operator":"=","Values":["Ready"]}]' --query "PlatformSummaryList[].[PlatformVersion,PlatformArn]" --output table
```
Take the ARN with the highest version.

**Option A: in place** (the environment already runs Amazon Linux 2023, for example PHP 8.3):
```bash
aws elasticbeanstalk update-environment --environment-id <environment-id> --platform-arn <php-8.4-platform-arn>
```
```bash
aws elasticbeanstalk wait environment-updated --environment-ids <environment-id>
```

**Option B: blue/green** (required if the environment runs Amazon Linux 2 or older, or if option A is refused). Create a new, cheap environment next to the old one:
```bash
eb create smileagile-php84 --single --instance_type t4g.micro --platform "PHP 8.4 running on 64bit Amazon Linux 2023"
```
Do steps 2.5 to 2.8 on it, test it on its own `*.elasticbeanstalk.com` URL, then swap the URLs:
```bash
eb swap smileagile-php84 --destination_name <old-environment>
```
Terminate the old environment after a few days (step 5). Both environments run in parallel for a short time only: a few cents per hour. Keep `<environment-id>` untouched until the new one works: it's your rollback.

In the following steps, replace `--environment-id <environment-id>` with `--environment-name smileagile-php84` for option B.

### 2.5 Capacity, monitoring and updates
**Single instance, Graviton `t4g.micro`.** This removes the load balancer (~$23/month with its IP addresses) and its HTTPS listener: HTTPS moves to CloudFront (step 3). `t4g.nano` (512 MiB) is cheaper but too tight for Apache + PHP + Composer.
```bash
aws elasticbeanstalk update-environment --environment-id <environment-id> --option-settings Namespace=aws:elasticbeanstalk:environment,OptionName=EnvironmentType,Value=SingleInstance Namespace=aws:ec2:instances,OptionName=InstanceTypes,Value=t4g.micro Namespace=aws:ec2:instances,OptionName=SupportedArchitectures,Value=arm64
```
```bash
aws elasticbeanstalk wait environment-updated --environment-ids <environment-id>
```

**Monitoring:** basic health (enhanced health's CloudWatch custom metrics are billed), no log streaming to CloudWatch.
```bash
aws elasticbeanstalk update-environment --environment-id <environment-id> --option-settings Namespace=aws:elasticbeanstalk:healthreporting:system,OptionName=SystemType,Value=basic Namespace=aws:elasticbeanstalk:cloudwatch:logs,OptionName=StreamLogs,Value=false
```

**Logs, kept 30 days** (the privacy policy's period): Apache's rotated daily into `/var/log/httpd/rotated`, 30 kept (`.platform/hooks/postdeploy/10_logrotate.sh` replaces the platform's rule, rotated past 10 MB: months with little traffic); the app's, a file a day, `logs/app-<date>.log`, 30 kept (`Core\Logger::DAYS`), and erased at each deployment. Enhanced health's request log (`/var/log/httpd/healthd/`, a file an hour, the visitors' IPs) is cleaned hourly by the platform: about 2 hours kept. No copy elsewhere: no streaming to CloudWatch, no publication to S3 (`LogPublicationControl`), no CloudFront logging (`DistributionConfig.Logging`). The MCP access log (the database) is kept a year (`McpServer\AccessLog\Mapper::RETENTION_DAYS`). To check them:
```bash
aws elasticbeanstalk describe-configuration-settings --application-name <application-name> --environment-name <environment-name> --query "ConfigurationSettings[0].OptionSettings[?OptionName=='LogPublicationControl' || OptionName=='StreamLogs']"
```
On the instance: the rule, the files and the oldest line.
```bash
cat /etc/logrotate.elasticbeanstalk.hourly/*httpd*; ls -la /var/log/httpd/ /var/log/httpd/rotated/ /var/app/current/logs/; head -1 /var/log/httpd/access_log
```

**Managed platform updates:** free weekly security updates of the platform (minor and patch versions).
```bash
aws elasticbeanstalk update-environment --environment-id <environment-id> --option-settings Namespace=aws:elasticbeanstalk:managedactions,OptionName=ManagedActionsEnabled,Value=true Namespace=aws:elasticbeanstalk:managedactions,OptionName=PreferredStartTime,Value=Sun:08:00 Namespace=aws:elasticbeanstalk:managedactions:platformupdate,OptionName=UpdateLevel,Value=minor
```
Managed updates need enhanced health: if the command is refused with basic health, keep enhanced health and only turn off its CloudWatch custom metrics (Configuration → Monitoring).

Console: Configuration → **Capacity**, **Monitoring**, **Managed updates**.

### 2.6 Environment properties
Set the secrets from step 0.3 (this restarts the app). Start the command with a space so zsh doesn't save it in the history (with `setopt HIST_IGNORE_SPACE`):
```bash
 eb setenv RDS_HOSTNAME=<endpoint from step 1.4> RDS_PORT=3306 RDS_USERNAME=<user> RDS_PASSWORD=<password> JWT_SECRET=<32+ characters> PWD_PEPPER=<same value as before> SMTP_USERNAME=<SES SMTP user> SMTP_PASSWORD=<SES SMTP password>
```
Console: Configuration → **Updates, monitoring, and logging** → Environment properties.

With option B (new environment), the instance has a **new security group**: allow it on the database too (step 1.3, `authorize-security-group-ingress` with the new group).

### 2.7 Deploy the zip
Find the Elastic Beanstalk S3 bucket (created if needed):
```bash
aws elasticbeanstalk create-storage-location --query S3Bucket --output text
```
Upload the zip:
```bash
aws s3 cp ~/happy_zips/smileagile-1.1.0-prod.zip s3://<bucket>/smileagile/smileagile-1.1.0-prod.zip
```
Create the application version:
```bash
aws elasticbeanstalk create-application-version --application-name <application> --version-label v1.1.0 --source-bundle S3Bucket=<bucket>,S3Key=smileagile/smileagile-1.1.0-prod.zip --process
```
Deploy it:
```bash
aws elasticbeanstalk update-environment --environment-id <environment-id> --version-label v1.1.0
```
Follow the deployment:
```bash
eb events -f
```

EB CLI alternative: in `.elasticbeanstalk/config.yml`, add
```yaml
deploy:
  artifact: ~/happy_zips/smileagile-1.1.0-prod.zip
```
then:
```bash
eb deploy --label v1.1.0
```

Console alternative: environment overview → **Upload and deploy**.

What happens on the instance:
- `.ebextensions/02_php-settings.config` sets `document_root: /public`, `memory_limit: 128M`, `display_errors: Off`, and `zend.exception_ignore_args = On` (a file in `/etc/php.d/`: the `phpini` namespace doesn't take it).
- The platform runs `composer install` with the committed `composer.lock`: the exact tested versions are installed. `.ebextensions/02_php-settings.config` sets `composer_options: --no-dev`, otherwise Composer also checks the lock's `platform-dev` section and fails on `ext-xdebug` (the release removes `require-dev` from `composer.json`, but not from `composer.lock`). A warning that the lock file "is not up to date" is expected (the release removes `require-dev` from `composer.json`).

If the deployment fails, download the logs and read `eb-engine.log` (see step 7):
```bash
eb logs --all
```

### 2.8 Check the instance
**A terminal on the instance, with Session Manager** (no SSH key, no port open). Once:
- on the Mac, the Session Manager plugin: `brew install --cask session-manager-plugin` (step 0.1)
- the instance role, the Session Manager policy:
  ```bash
  aws iam attach-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-arn arn:aws:iam::aws:policy/AmazonSSMManagedInstanceCore
  ```

Then, signed in (`aws login`), the running instance's ID (it changes when the environment replaces its instance; also in `eb health`, or the folder name of `eb logs --all`):
```bash
aws ec2 describe-instances --filters "Name=tag:elasticbeanstalk:environment-name,Values=Smileagile-prod-env" "Name=instance-state-name,Values=running" --query "Reservations[].Instances[].InstanceId" --output text
```
```bash
aws ssm start-session --target <instance-id>
```
`exit` closes it. `TargetNotConnected`: the instance role without the policy above (a few minutes after attaching it). `AccessDenied`: the user can't start a session (`ssm:StartSession`): an administrator's credentials. `eb ssh` needs the environment's EC2 key pair (`aws-eb`) in `~/.ssh` (`The EB CLI cannot find your SSH key file`): Session Manager instead.

**The database, from the instance** (the MySQL client, `mariadb1011`, is installed by `.ebextensions/20_database.config`). Its settings are the environment's properties (step 2.6): read with `get-config`, the password never typed nor shown (`MYSQL_PWD`, not `-p<password>`, visible in the process list):
```bash
cfg() { sudo /opt/elasticbeanstalk/bin/get-config environment -k "$1"; }
```
```bash
MYSQL_PWD="$(cfg RDS_PASSWORD)" mysql -h "$(cfg RDS_HOSTNAME)" -P "$(cfg RDS_PORT)" -u "$(cfg RDS_USERNAME)" team_happiness -e "SELECT * FROM setting\G"
```
Without `-e`, an interactive `mysql>` prompt; `\G` ends a query with one column per line (f.e. a client's redirect URIs: `SELECT client_id, name, redirect_uris, created_ip, created_on FROM oauth_client ORDER BY created_on DESC LIMIT 3\G`). The production data: read before changing anything, and a snapshot first for a change (step 0.1b, 3).

On the instance:
```bash
php -v
```
```bash
php -m | grep -i -E "gettext|gd|pdo_mysql|mbstring"
```
```bash
locale -a | grep -E "de_DE|es_ES|fr_FR|hi_IN|ru_RU|sr_RS|te_IN"
```
```bash
php -i | grep zend.exception_ignore_args
```
```bash
curl -s http://localhost/health
```
```bash
composer --version
```

| Check | Expected | If not |
|---|---|---|
| `php -v` | PHP 8.4.x | Wrong platform: step 2.4 |
| `php -m` | `gettext`, `gd`, `pdo_mysql`, `mbstring` | Composer fails with `requires ext-…`: install the missing PHP extension with a `.ebextensions` file |
| `locale -a` | the 7 locales + `en_US` | Pages stay in English (see below) |
| `zend.exception_ignore_args` | `On`: the stack traces without the calls' arguments. Set by `.ebextensions/02_php-settings.config` (`/etc/php.d/zz-smileagile.ini`): the app's secrets are marked `#[\SensitiveParameter]`, but not every library's (f.e. `lcobucci/jwt`'s parser shows the login cookie) | `ls /etc/php.d/zz-smileagile.ini`: missing, the deploy didn't apply `.ebextensions`; present, PHP-FPM not restarted since (`sudo systemctl restart php-fpm`) |
| `/health` | `"version":"1.1.0"`, `"Database is connected"` | Check `RDS_*` and the security group |
| `composer --version` | Composer 2, Elastic Beanstalk's: it installs `vendor/` at each deploy (`composer_options` in `.ebextensions/02_php-settings.config`: `--no-dev --optimize-autoloader`), not our images' (pinned there) | An old one: a newer platform version (step 2.4); `composer diagnose` audits its own dependencies |
| Emails | A "Forgotten password" email arrives | See *Emails* below |

**Missing locales.** gettext only translates languages whose system locale is installed. On Amazon Linux 2023, add `.ebextensions/05_locales.config` to the project (then tag and build a new release):
```yaml
packages:
  yum:
    glibc-langpack-de: []
    glibc-langpack-es: []
    glibc-langpack-fr: []
    glibc-langpack-hi: []
    glibc-langpack-ru: []
    glibc-langpack-sr: []
    glibc-langpack-te: []
```

**Emails.** The app sends them through **Amazon SES over SMTP** (`Core\Settings::setMailServer()`): `email-smtp.us-east-1.amazonaws.com`, port 587, STARTTLS, logged in with `SMTP_USERNAME` / `SMTP_PASSWORD`, from `no-reply@smileagile.io`. No `sendmail` on the instance is needed. SES needs:
- **Production access** (out of the sandbox, which only delivers to verified addresses), sending enabled:
  ```bash
  aws sesv2 get-account --region us-east-1 --query "{SendingEnabled:SendingEnabled,ProductionAccess:ProductionAccessEnabled,Sent24h:SendQuota.SentLast24Hours}" --output table
  ```
- **The `smileagile.io` domain verified**: Easy DKIM, three `CNAME` records `<token>._domainkey.smileagile.io` in Route 53; and the custom MAIL FROM domain `no-reply.smileagile.io` (an `MX` to `feedback-smtp.us-east-1.amazonses.com` and an SPF `TXT` `v=spf1 include:amazonses.com ~all`):
  ```bash
  aws sesv2 get-email-identity --email-identity smileagile.io --region us-east-1 --query "{Verification:VerificationStatus,Dkim:DkimAttributes.Status,MailFrom:MailFromAttributes.MailFromDomainStatus,OnMxFailure:MailFromAttributes.BehaviorOnMxFailure,LastChecked:VerificationInfo.LastCheckedTimestamp,Error:VerificationInfo.ErrorType}" --output table
  ```
  Expected: `SUCCESS` everywhere.
- **SMTP credentials**: SES console → SMTP settings → Create SMTP credentials (an IAM user allowed to send; its SMTP password is derived from its secret key, not the secret key itself).

**SES marked the domain `FAILED`** (what stopped the emails until 2026-10-02, #954): on 2026-01-28, SES got a DNS error (`DNS_SERVER_ERROR`) while rechecking the DKIM records, marked the domain and its MAIL FROM `FAILED`, and **stopped checking**, even once the DNS was right again. Every email was then rejected: `554 Message rejected: Email address is not verified … no-reply@smileagile.io` in `/var/log/php-fpm/www-error.log` (the app's own log only says `Message could not be sent`). Check that the records are in DNS, then restart both checks:
```bash
dig +short CNAME <token>._domainkey.smileagile.io
dig +short MX no-reply.smileagile.io
aws ses verify-domain-dkim --domain smileagile.io --region us-east-1
aws ses set-identity-mail-from-domain --identity smileagile.io --mail-from-domain no-reply.smileagile.io --behavior-on-mx-failure UseDefaultValue --region us-east-1
```
The tokens come from the `get-email-identity` command above (`DkimAttributes.Tokens`); the statuses go `PENDING`, then `SUCCESS` within minutes. `UseDefaultValue`: if the MAIL FROM check fails again, SES sends from its own `amazonses.com` domain instead of rejecting every email.

---

## 3. HTTPS and DNS

HTTPS is **required**: in production, the `token` cookie is `Secure`, so logging in only works over HTTPS.

### 3.1 Option A (recommended, free): CloudFront + ACM
1. **Certificate** (must be in `us-east-1` for CloudFront, free):
   ```bash
   aws acm request-certificate --region us-east-1 --domain-name www.smileagile.io --subject-alternative-names smileagile.io --validation-method DNS --query CertificateArn --output text
   ```
   Console: Certificate Manager → the certificate → **Create records in Route 53** (one click for DNS validation). Wait for *Issued*:
   ```bash
   aws acm wait certificate-validated --region us-east-1 --certificate-arn <certificate-arn>
   ```
2. **CloudFront** (console, the settings are easier to review there) → Create distribution:
   - Origin: the environment URL (`<env>.us-east-1.elasticbeanstalk.com`), protocol **HTTP only**
   - Viewer protocol policy: **Redirect HTTP to HTTPS**
   - Allowed HTTP methods: **GET, HEAD, OPTIONS, PUT, POST, PATCH, DELETE** (the API uses them)
   - Cache policy: **CachingDisabled** (the pages are per-user)
   - Origin request policy: **AllViewerAndCloudFrontHeaders-2022-06**. It forwards the `Host` header, cookies, query strings and the `CloudFront-*` headers. The `Host` header matters: the app redirects any other host name to `www.smileagile.io` (`Core\Middleware\Redirect`), which would loop; and the JWT middleware only accepts plain HTTP from the hosts in `Env::getRelaxedHosts()`, which include `www.smileagile.io`. `CloudFront-Forwarded-Proto` matters too: CloudFront never sends `X-Forwarded-Proto` to the origin (even as a custom origin header), so `.platform/httpd/conf.d/cloudfront.conf` (in the zip) translates it. Without it the app redirects `https` to `https` forever.
   - Alternate domain names: `www.smileagile.io`, `smileagile.io`, with the ACM certificate
   - Price class: **Use only North America and Europe** (cheapest)
3. **Cache the static files** (distribution → **Behaviors** → Create behavior), once, for the path pattern **`/assets/*`**: the CSS, the JS and the images, all under `public/assets/`. The default behavior (`*`, step 2) stays on **CachingDisabled**: the pages and the API are never cached. One behavior for the three keeps the plan's limit in reach: it allows **5 behaviors**, the default included (here: `*`, `/assets/*`, `/mcp` (step 8.3), `/media/*` (step 10.2), one free).
   - Origin: the same Elastic Beanstalk origin
   - Viewer protocol policy: **Redirect HTTP to HTTPS**
   - Allowed HTTP methods: **GET, HEAD**
   - Cache policy: **CachingOptimized** (managed, `658327ea-f89d-4fab-a63d-7e88639e58f6`). It honors the `Cache-Control: max-age` sent by `public/assets/{css,js,images}/.htaccess` (1 month for CSS and JS, 1 week for images)
   - Origin request policy: **None**. Apache serves these files itself (no PHP, no redirect), so the `Host` header, the cookies and the other viewer headers aren't needed
   - Compress objects automatically: **Yes**

   Why it is safe: nothing is dynamic under this path; the release puts the CSS and JS in a folder per version (`/assets/css/1.1.3/...`, `/assets/js/1.1.3/...`), so a new release means new URLs and there is nothing to invalidate; the team pictures kept on the disk (`/assets/images/teams/`, before S3) have unique file names. The favicons carry a version in their name (`/assets/images/favicon-v2-*.png`, `favicon-v2.svg`): new icons, a new version (`v3`) and its references (`layout.html`, `manifest.json`, `assets/images/browserconfig.xml`, `McpServer\Controller`), nothing to invalidate. The other images keep their name: after replacing one, invalidate its path (`aws cloudfront create-invalidation --distribution-id <id> --paths "/assets/images/<file>"`), or browsers and CloudFront keep the old one for up to a week.

   The images' former addresses (`/images/…`, before 1.5) answer a `301` to `/assets/images/…` (`public/.htaccess`): the sharing images cached by the social platforms, the emails already sent. They go through the default behavior: not cached, a redirect each time, cheap at this traffic.

   Check it (the first request is a `Miss`, the next ones are a `Hit` with a growing `age`):
   ```bash
   curl -sI https://www.smileagile.io/assets/css/<version>/smileagile.min.css | grep -i -E "x-cache|^age:"
   ```
   The pages must never be a `Hit`: `curl -sI https://www.smileagile.io/health | grep -i x-cache`. `manifest.json`, `favicon.ico` and `robots.txt` are in the web root, not cached (tiny).
4. **Route 53** → hosted zone `smileagile.io`:
   - `www` → A and AAAA records, **Alias** to the CloudFront distribution
   - `smileagile.io` (apex) → the same aliases (the app redirects to `www`)

CloudFront's always-free tier (1 TB and 10 million requests per month) covers this service.

The instance only answers CloudFront: its port 80 open to CloudFront only, and a secret header CloudFront sends (step 12). Otherwise anybody could call the instance directly, skipping CloudFront (and its HTTPS) and choosing the headers the app trusts.

### 3.2 Option B: keep a load balancer
Load-balanced environment with an HTTPS listener (port 443) using the ACM certificate. Simpler, but ~$23/month more for the load balancer and its IPv4 addresses.

---

## 4. Check the service

| Check | Expected |
|---|---|
| `curl -s https://www.smileagile.io/health` | `"version":"1.1.0"`, `"Database is connected"`, database version |
| `curl -sI http://smileagile.io` | Redirect to `https://www.smileagile.io` |
| Log in with an existing account | Works: `PWD_PEPPER` and `JWT_SECRET` are right |
| A survey vote page with `?lang=hi`, `?lang=de`, `?lang=te` | Translated (Hindi, German, Telugu) |
| A team chart | The chart is displayed |
| "Forgotten password" | The email arrives (step 2.8, *Emails*) |
| `eb health` | Ok / green |
| The instance directly (step 12.1, the request with the forged headers) | No answer (`000`): only CloudFront reaches it |

No database still on MySQL 8.0 (Extended Support):
```bash
aws rds describe-db-instances --query "DBInstances[].[DBInstanceIdentifier,EngineVersion,EngineLifecycleSupport,DBInstanceClass,MultiAZ]" --output table
```

After 48 hours, check the daily cost by service. Each Cost Explorer API call costs $0.01; the console view is free.
```bash
aws ce get-cost-and-usage --time-period Start=<YYYY-MM-DD>,End=<YYYY-MM-DD> --granularity DAILY --metrics UnblendedCost --group-by Type=DIMENSION,Key=SERVICE --output table
```
Expected: around $0.80 per day in total.

---

## 5. Clean up (to stop paying for what you don't use)

Only after step 4 is fully green.

**Old DB instance `<old-db-instance-id>`**: a *stopped* instance is still billed for storage and restarts by itself after 7 days. Delete it with a final snapshot (disable its deletion protection first if it's on):
```bash
aws rds modify-db-instance --db-instance-identifier <old-db-instance-id> --no-deletion-protection --apply-immediately
```
```bash
aws rds delete-db-instance --db-instance-identifier <old-db-instance-id> --final-db-snapshot-identifier <old-db-instance-id>-final
```

**Old environment (blue/green)**, a few days after the swap:
```bash
eb terminate <old-environment>
```

**Manual snapshots**: keep 1–2 recent ones, delete the rest with `aws rds delete-db-snapshot --db-snapshot-identifier <id>`.
```bash
aws rds describe-db-snapshots --snapshot-type manual --query "DBSnapshots[].[DBSnapshotIdentifier,SnapshotCreateTime,AllocatedStorage]" --output table
```

**Resources that cost money even when unused.** Each command lists them, delete what isn't needed:

| Resource | List | Cost if left |
|---|---|---|
| Unassociated Elastic IPs | `aws ec2 describe-addresses --query "Addresses[?AssociationId==null].[PublicIp,AllocationId]" --output table` | ~$3.65/month each |
| NAT gateways | `aws ec2 describe-nat-gateways --filter Name=state,Values=available --query "NatGateways[].[NatGatewayId,VpcId]" --output table` | ~$33/month each |
| Load balancers | `aws elbv2 describe-load-balancers --query "LoadBalancers[].[LoadBalancerName,State.Code,DNSName]" --output table` | ~$16/month + IPs |
| EFS file systems | `aws efs describe-file-systems --query "FileSystems[].[FileSystemId,Name,SizeInBytes.Value]" --output table` | per GB. `.ebextensions/03`/`04` are empty: EFS isn't used |
| CloudWatch log groups | `aws logs describe-log-groups --log-group-name-prefix /aws/elasticbeanstalk --query "logGroups[].[logGroupName,retentionInDays,storedBytes]" --output table` | per GB stored |

For the log groups you keep, set a 7-day retention:
```bash
aws logs put-retention-policy --log-group-name <log-group> --retention-in-days 7
```

**Old application versions** (zips in S3): Elastic Beanstalk console → Application versions → **Settings** → lifecycle policy: keep the last 5, delete the source bundle from S3.

**Later, if the service stays online for a year or more:** a 1-year **Reserved Instance** for `db.t4g.micro` (no upfront) and a **Compute Savings Plan** for the EC2 instance save about 30%.

**Even cheaper, if you accept more maintenance:** run MySQL on the EC2 instance instead of RDS (saves ~$14/month), but you then handle backups, upgrades and disk space yourself, and replacing the instance loses the data unless it's backed up. For a service with user accounts, RDS Single-AZ is the better trade-off.

---

## 6. Rollback

| Problem | Rollback |
|---|---|
| Version 1.1.0 doesn't work | Deploy the previous version: `aws elasticbeanstalk describe-application-versions --application-name <application> --query "ApplicationVersions[].VersionLabel"`, then `aws elasticbeanstalk update-environment --environment-id <environment-id> --version-label <previous>` |
| Platform change failed (option A) | Apply the saved configuration: `eb config <environment> --cfg before-php84` |
| Blue/green | `eb swap` back to the old environment (keep it until everything is checked) |
| MySQL 8.4 problem | Restore the last 8.0 snapshot to a new instance (Extended Support charges apply again), update `RDS_HOSTNAME` |

---

## 7. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| `aws`/`eb`: `Unable to locate credentials`, expired token, or `LoginError ... refreshing a login session profile` | The `aws login` session ended | `aws login --region us-east-1` |
| `/oauth/authorize`: `403`, `server: CloudFront`, `x-cache: Error from cloudfront`, with `redirect_uri=http://localhost:<port>/…` (Claude Code, `agy`) | The WAF's `EC2MetaDataSSRF_QUERYARGUMENTS` (web ACL → **Sampled requests**, action `BLOCK`, column "Rule inside rule group") | Step 8.7: the rule on Count |
| `/oauth/authorize`: `500`, `Invalid key supplied` or `OAUTH_PRIVATE_KEY is not a valid RSA private key` in the logs | The private key's line breaks were lost on the way (systemd turns `\n` into `n`), or the value isn't a key | Step 8.2: store it base64-encoded on one line |
| `aws login`: `400 Bad Request` after the sign-in page, while the console session works | The IAM user lacks `SignInLocalDevelopmentAccess` (`signin:AuthorizeOAuth2Access`, `signin:CreateOAuth2Token`) | Step 0.1b: attach the AWS managed policy `SignInLocalDevelopmentAccess` to the user, then `aws login` again |
| `aws rds create-db-snapshot`: `AccessDenied ... is not authorized to perform: rds:CreateDBSnapshot` | The deploy user has no RDS permission, or the snapshot isn't named `smileagile-before-*` | Step 0.1b, 3: the inline policy `SmileagileSnapshotBeforeDeploy`, and a `smileagile-before-<version>` name |
| `eb deploy`: `NotAuthorizedError ... is not authorized to perform: s3:ListBucketMultipartUploads on resource "arn:aws:s3:::elasticbeanstalk-us-east-1-<account-id>"` | The release zip past the EB CLI's multipart threshold (about 8 MB since 1.11.0): its upload in parts, not allowed by the managed policy | Step 0.1b, 4: the inline policy `SmileagileEbMultipartUpload`; not the root user's credentials |
| `aws iam put-user-policy`: `MalformedPolicyDocument: Syntax errors in policy` | The policy's file name given without `file://`: the CLI sends the name as the policy | `--policy-document file://snapshot-policy.json` |
| `eb setenv` / `eb deploy`: `is not authorized to perform: cloudformation:GetTemplate` (or another CloudFormation, EC2, Auto Scaling action) | The deploy user only has a narrow Elastic Beanstalk policy: the changes go through the environment's CloudFormation stack, with the caller's permissions | Step 0.1b: attach `AdministratorAccess-AWSElasticBeanstalk` to the user |
| Deploy fails on `packages: yum: mariadb-devel` (`.ebextensions/20_database.config`) | Package name on Amazon Linux 2023 is `mariadb105-devel` | Replace it with `mariadb105` (the client is enough), or remove the `packages:` block: the `container_commands` script exits immediately anyway |
| Composer fails: `requires ext-gettext` (or another `ext-*`) | PHP extension missing on the platform | Install it with a `.ebextensions` file, then redeploy |
| `/health`: HTTP 503, `Database is not connected` / `SQLSTATE[HY000] [2002]` | Wrong `RDS_HOSTNAME`, or security group | Step 2.6 and step 1.3 (source = instance security group) |
| `SQLSTATE[HY000] [1045] Access denied` | Wrong user/password, or `mysql_native_password` disabled on MySQL 8.4 | Steps 0.5 and 1.5 |
| `SQLSTATE[08004] [1040] Too many connections` | `db.t4g.micro` allows few connections | Custom parameter group: raise `max_connections` (for example 150) |
| `aws ssm start-session`: `TargetNotConnected` | Instance role without the Session Manager policy | Step 2.8: `attach-role-policy`, then wait a few minutes |
| Login loops back to the login page | HTTP instead of HTTPS (`Secure` cookie), or `Host` header not forwarded | Step 3.1: HTTPS, origin request policy **AllViewerAndCloudFrontHeaders-2022-06** |
| Redirect loop (`Location` = the URL requested) | The origin doesn't get `X-Forwarded-Proto: https` (`http => https` in `logs/app-<date>.log`) | Origin request policy **AllViewerAndCloudFrontHeaders-2022-06** and `.platform/httpd/conf.d/cloudfront.conf` in the zip |
| Redirect loop (to `www.smileagile.io`) | CloudFront sends the origin host name, the app redirects to `www.smileagile.io` | Origin request policy forwarding the `Host` header (AllViewer family) |
| `Insecure use of middleware over HTTP denied by configuration` | Plain HTTP with a host name not in `Env::getRelaxedHosts()` | Use `www.smileagile.io` through CloudFront; for a new `*.elasticbeanstalk.com` name, add it to `getRelaxedHosts()` |
| Nobody can log in, "invalid password" | `PWD_PEPPER` differs from the old value | Put back the old value (step 0.3) |
| Pages stay in English | System locales missing | Step 2.8, `05_locales.config` |
| No emails; `554 Message rejected: Email address is not verified` in `/var/log/php-fpm/www-error.log` | The SES identity `smileagile.io` is `FAILED` (f.e. after a DNS error, SES stops checking) | Step 2.8, *Emails*: restart the DKIM and MAIL FROM checks |
| No emails; `Could not authenticate` (`535`) in the same log | Wrong or missing `SMTP_USERNAME` / `SMTP_PASSWORD` | Step 0.3; new SES SMTP credentials if lost |
| No emails, only to some addresses | They're on the SES suppression list (earlier bounces or complaints) | `aws sesv2 list-suppressed-destinations --region us-east-1`; remove an address with `delete-suppressed-destination` |
| Uploaded team pictures disappear | Stored on the instance (`public/assets/images/teams`): no S3 bucket configured | Section 10: the bucket and its property; the pictures uploaded since go to S3 |
| Cost suddenly high | MySQL still 8.0 (Extended Support), load balancer, NAT gateway | Step 4 (`describe-db-instances`), step 5 |

---

## 8. Release 1.2: the MCP server
Version 1.2 adds the MCP server: AI assistants (Claude Code, Cursor, claude.ai…) read the teams' data with the user's permissions (`mcp.md`, and the public page `/views/guest/documentation/MCP-StepByStep`). Same instance, same database, same CloudFront distribution; three things change: the database schema, two secrets, one CloudFront behavior.

### 8.1 Before the deploy
A manual snapshot: the deploy upgrades the database from version **14 to 18** (`.ebextensions/24_update_database.sh` applies `scripts/database/upgrades/upgrade-00015.sql` to `upgrade-00018.sql`: the personal access tokens, the MCP access log, OAuth).
```bash
aws rds create-db-snapshot --db-instance-identifier smileagile-db --db-snapshot-identifier smileagile-before-1-2
aws rds wait db-snapshot-available --db-snapshot-identifier smileagile-before-1-2
```

### 8.2 The OAuth secrets
For the web connectors (claude.ai, ChatGPT…), the app is an OAuth server: it needs an RSA key to sign the access tokens, and a key to encrypt the codes and refresh tokens (`OAuth\Keys`). Without them, OAuth fails and the personal access tokens keep working.

Generate them, the private key **base64-encoded on one line**:
```bash
openssl genrsa 2048 2>/dev/null | base64 | tr -d '\n' > ~/smileagile-oauth-private-key.txt
openssl rand -base64 32 > ~/smileagile-oauth-encryption-key.txt
```
Why base64: Elastic Beanstalk hands the environment to php-fpm through systemd (`EnvironmentFile=/opt/elasticbeanstalk/deployment/env`), which treats `\` as an escape. A PEM stored with `\n` for its line breaks reaches PHP with plain `n` instead, and every `/oauth/authorize` fails with `500 Invalid key supplied` (what happened at the 1.2 release, #964). A base64 value has no backslash nor line break: it goes through unchanged (checked with `systemd-run --property EnvironmentFile=…`). A PEM stored with `\\n` (systemd turns it into `\n`, which the app turns into line breaks) keeps working too.
Set them (a leading space keeps the command out of the zsh history), then delete the files once they're in your password manager:
```bash
 eb setenv OAUTH_PRIVATE_KEY="$(cat ~/smileagile-oauth-private-key.txt)" OAUTH_ENCRYPTION_KEY="$(cat ~/smileagile-oauth-encryption-key.txt)"
```
- Elastic Beanstalk limits **all the environment properties together to 4,096 bytes**: the base64 private key takes about 2,300, the other secrets about 600.
- Changing a key logs every web connector out (its tokens can't be checked anymore): the users connect again from their AI assistant. The personal access tokens are not affected.

### 8.3 CloudFront: a behavior for `/mcp`
The default behavior (step 3.1) already fits `/oauth/*` and `/.well-known/*`: no cache, `Host`, cookies and query strings forwarded. But **CloudFront removes the `Authorization` header of `GET` and `HEAD` requests unless it's part of the cache key** (it keeps it for `POST` and `DELETE`). The MCP clients mostly `POST`, but a `GET /mcp` (a client opening a stream) would arrive without its token and get a `401`, which a client may take for a rejected token, instead of the `405` it understands. So `/mcp` gets its own behavior, with a cache policy that has `Authorization` in its cache key.

The distribution's CloudFront plan doesn't allow custom cache policies: use the AWS **managed** policy **`Amplify`** (`Managed-Amplify`). Its cache key has `Authorization`, `Host`, all the cookies and all the query strings (check it: CloudFront → Policies → Cache → Managed → Amplify).

**Behavior** (distribution → Behaviors → Create): path pattern `/mcp`, origin: the Elastic Beanstalk instance, viewer protocol: Redirect HTTP to HTTPS, allowed methods: **GET, HEAD, OPTIONS, PUT, POST, PATCH, DELETE**, cache policy: **`Amplify`**, origin request policy: **AllViewerAndCloudFrontHeaders-2022-06** (as the default behavior).

Why caching is not a concern: `Amplify` keeps a response 2 seconds by default, but CloudFront only caches `GET` and `HEAD`, never the MCP `POST` requests; the only cached answer is the `405` of a `GET /mcp`, for 2 seconds, and per token (it's in the cache key): two users never share a response.

With a plan that allows custom cache policies, a tighter equivalent: a cache policy with TTL minimum **0**, maximum **1**, default **0**, and only `Authorization` in the cache key (no query strings nor cookies).

### 8.4 Deploy
As step 2.7, with the 1.2 zip (`make build`). The deploy runs `composer install` (new: `mcp/sdk`, `league/oauth2-server`, `league/html-to-markdown`) and the database upgrade.

### 8.5 Check
| Check | Expected |
|---|---|
| `curl -s https://www.smileagile.io/health` | `"version":"1.2.0"`, database version `18` |
| `curl -s https://www.smileagile.io/.well-known/oauth-protected-resource/mcp` | `"resource":"https://www.smileagile.io/mcp"` (`https`: `X-Forwarded-Proto` is right) |
| `curl -si -X POST https://www.smileagile.io/mcp` | `401`, `WWW-Authenticate: Bearer resource_metadata="https://www.smileagile.io/.well-known/oauth-protected-resource/mcp"` |
| `curl -si https://www.smileagile.io/mcp -H "Authorization: Bearer sa_<a token>"` | `405` (the server opens no stream), **not** `401`: the `GET` keeps its token (step 8.3) |
| Claude Code with a personal access token (`mcp.md`, Testing) | `List my SmileAgile teams` answers |
| claude.ai → Settings → Connectors → Add custom connector, `https://www.smileagile.io/mcp` | Login, consent page, then the tools; the access listed in My Profile as "Connected (OAuth)" |
| `GET /api/mcp/access-logs` as an ADMIN (`mcp.md`) | The reads of comments and the changes made by the AI assistants |

Then watch the instance for a few days (CloudWatch, `CPUUtilization` and, with the CloudWatch agent, memory): an MCP request is a short PHP request, the `t4g.micro` should be enough.

### 8.6 Rollback
Deploy the previous version (step 6). The database can stay on version 18: the new tables are ignored by 1.1, and the new `api_token` column is nullable. Restore the snapshot of step 8.1 only if the upgrade itself failed.

### 8.7 The WAF: the redirect to a local AI assistant
The desktop AI assistants (Claude Code, Antigravity's `agy`) get the OAuth code on the user's machine: `redirect_uri=http://localhost:<port>/callback` or `http://127.0.0.1:<port>/callback`. The web ACL's **Core rule set** (`AWS-AWSManagedRulesCommonRuleSet`, step 10.2, 3) blocks such a URL in any query value: **`EC2MetaDataSSRF_QUERYARGUMENTS`** (the cloud metadata address, and with it `localhost` and the IP addresses). A `403` from CloudFront, before the instance: the assistant can't sign in.

In the web ACL → the rule group → its rules: `EC2MetaDataSSRF_QUERYARGUMENTS` → override to **Count** (it then only labels the requests). An exception for `/oauth/authorize` only isn't possible: the free plan's rules can't inspect the URI path.

Why it's safe: the app fetches a URL taken from a request in one place only, a client's metadata document (`OAuth\ClientMetadata`, `mcp.md`): https only, every address its host resolves to public (loopback, private, link-local such as `169.254.169.254` refused), pinned for the connection. The rule's siblings (`EC2MetaDataSSRF_BODY`, `_COOKIE`, `_URIPATH`) stay on Block.

| Check | Expected |
|---|---|
| `curl -s -o /dev/null -w '%{http_code}' 'https://www.smileagile.io/?x=http%3A%2F%2Flocalhost'` | `200`, not `403` |
| Claude Code: `/mcp` → smileagile → Re-authenticate | The consent page, then "Connected" |

## 9. Social login: Google
Users sign up and sign in with their Google account (OpenID Connect, `SocialLogin\*`), besides email and password. The button appears on the sign in and sign up pages once the Google client is configured; without it, nothing changes. Apple and Microsoft follow the same pattern.

What the app does: authorization code with PKCE, `state` and `nonce` (a short-lived signed cookie, `social_login`), the ID token checked against Google's keys, then our own login cookie. It keeps no Google token. A user is identified by Google's `sub` (`user_identity` table, database version 20), never by the email; an existing account is linked only when Google asserts the email is verified, and the user gets an email about it. A new account waits for an admin's activation, as with a password.

### 9.1 The Google client (once, Google Cloud console)
1. **Project**: [console.cloud.google.com](https://console.cloud.google.com) → a project for SmileAgile.
2. **Google Auth Platform** → Branding (the consent screen): app name `SmileAgile`, support email, logo, home page `https://www.smileagile.io`, privacy policy `https://www.smileagile.io/views/guest/privacy`, terms of service `https://www.smileagile.io/views/guest/terms`, authorized domain `smileagile.io`. Audience: **External**, then **Publish** the app (in "Testing", only the listed test users can sign in). Data access: the scopes `openid`, `email`, `profile` only: they're not sensitive, so no Google verification is needed beyond the branding.
3. **Clients** → Create client → **Web application**:
   - Authorized redirect URIs: `https://www.smileagile.io/views/users/auth/google/callback` (exactly; add `http://localhost:8080/views/users/auth/google/callback` on a separate dev client to try it locally)
   - No JavaScript origins needed: the browser never calls Google's APIs
4. Copy the **client ID** and the **client secret** (the secret is shown once: keep it in your password manager). The secret doesn't expire, but rotate it if it leaks (Clients → the client → Add secret, deploy, then delete the old one).

### 9.2 The environment properties
```bash
eb setenv GOOGLE_CLIENT_ID="<client ID>.apps.googleusercontent.com" GOOGLE_CLIENT_SECRET="<client secret>"
```
The values are plain strings (no `\n`), nothing to encode. Locally: the same two variables in the web container's environment, with the dev client.

### 9.3 CloudFront
Nothing to change: the default behavior (step 3.1) already fits `/views/users/auth/*`. No cache, cookies (`social_login`, `token`) and query strings (`code`, `state`) forwarded.

### 9.4 Before the deploy
An RDS snapshot (the database upgrade 20 adds a table), as the deploy user (step 0.1b, 3: named `smileagile-before-*`):
```bash
aws rds create-db-snapshot --db-instance-identifier smileagile-db --db-snapshot-identifier smileagile-before-1-3
aws rds wait db-snapshot-available --db-snapshot-identifier smileagile-before-1-3
```

### 9.5 Check
| Check | Expected |
|---|---|
| `curl -s https://www.smileagile.io/health` | database version `20` |
| `/views/users/auth` | A "Continue with Google" button |
| `curl -si https://www.smileagile.io/views/users/auth/google` | `302` to `accounts.google.com`, with `code_challenge_method=S256`, and a `Set-Cookie: social_login=…; secure; httponly; samesite=lax` |
| Continue with Google, a new Google account | The account workflow page ("waiting for the administrator"); the user in `/views/users`, inactive, its email validated |
| Activate it, Continue with Google again | Signed in, on My teams |
| My Profile → Connected accounts | Google connected; Disconnect refused if it's the only way to sign in |
| `curl -si https://www.smileagile.io/dev/oidc/jwks` | `404`: the fake provider only exists in DEV |

### 9.6 Rollback
Deploy the previous version (step 6). The database can stay on version 20: the previous version ignores `user_identity`. The users who signed up with Google have no password: they use *Forgotten password* to set one.

### 9.7 Troubleshooting
| Symptom | Cause | Fix |
|---|---|---|
| No Google button; a `404` on `/views/users/auth/google`, and in `logs/app-<date>.log`: `Social login: google sign in refused, not configured: GOOGLE_CLIENT_ID… empty` | `GOOGLE_CLIENT_ID` or `GOOGLE_CLIENT_SECRET` missing or blank | Step 9.2 |
| Google: `Error 400: redirect_uri_mismatch` | The redirect URI isn't registered exactly (`https`, `www`, no trailing slash) | Step 9.1, 3 |
| Google: "access blocked", or only some users can sign in | The app is still in "Testing" | Step 9.1, 2: Publish |
| Back on the sign in page with "The sign in with Google failed" | `logs/app-<date>.log`: `Social login (google, …)` says why: the token endpoint (wrong secret), the ID token (clock, keys), the state (an expired or replayed flow, cookies blocked) | Depends on the log line |
| Signed in, but the next page shows the login | The login cookie is `SameSite=strict`: the callback answers with a page that reloads from the site. Check that page isn't cached (CloudFront: CachingDisabled) | Step 9.3 |

## 10. Team pictures in S3
A team's picture is the vote page's sharing image (`og:image`): what a chat shows when the vote link is pasted. Until now it lived on the instance's disk (`public/assets/images/teams`), lost at every deploy (#364, #383). In production, the new pictures go to a private **S3 bucket**, served by **CloudFront** under `/media/*`; the instance only writes them, with its role (no keys). Without the bucket's property (step 10.4), nothing changes: the pictures stay on the disk, as in dev and UAT. The pictures uploaded before keep their `/assets/images/teams/` address.

**Release 1.5, in this order** (CloudFront's plan allows 5 behaviors: `/media/*` takes the slot freed by the static files, now all under `/assets/`, #1065):
1. Deploy 1.5 (step 10.5). Its CSS, JS and images are under `/assets/…`: until step 2, they go through the default behavior (served, not cached)
2. CloudFront: edit the behavior `/css/*`, its path pattern to **`/assets/*`** (its settings stay: step 3.1, 3); delete `/js/*` and `/images/*`. Check: `curl -sI https://www.smileagile.io/assets/css/<version>/smileagile.min.css` is a `Hit` the second time; `curl -sI https://www.smileagile.io/images/favicon-v2-192.png` a `301` to `/assets/images/…`
3. The bucket, its origin and `/media/*`, the WAF's body size, the role, the property (steps 10.1 to 10.4), then the checks (step 10.6)

What the app does (`Teams\Picture`, `Teams\Pictures\*`): it checks a picture (1200×630 px at least, JPEG or PNG, 5 MB at most; never resized), names it after its content and its size (`media/teams/<hash>-<width>x<height>.jpg`: a new picture, a new address, nothing to invalidate), writes it with `Cache-Control: public, max-age=86400, immutable` (a day: a removed picture leaves CloudFront's cache within a day; a year before 1.15.0), and deletes the previous one. A picture is also deleted when its owner removes it (the team's settings, `DELETE /api/teams/<id>/picture`), with its team, or with its owner's account.

### 10.1 The bucket
In the distribution's region, `us-east-1`; private (the default: Block Public Access on, ACLs disabled), encrypted with S3's keys (the default):
```bash
aws s3api create-bucket --bucket smileagile-media --region us-east-1
aws s3api put-public-access-block --bucket smileagile-media --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=true,RestrictPublicBuckets=true
```
A bucket name is global: if `smileagile-media` is taken, pick another and use it in the next steps.

### 10.2 CloudFront: an S3 origin and a behavior for `/media/*`
1. **Origin** (distribution → Origins → Create origin): the bucket (`smileagile-media.s3.us-east-1.amazonaws.com`), origin access: **Origin access control settings (recommended)** → Create control setting (sign requests). CloudFront then offers the **bucket policy** to copy: apply it (S3 → the bucket → Permissions → Bucket policy). It lets only this distribution read the bucket.
2. **Behavior** (Behaviors → Create behavior): path pattern **`/media/*`**, origin: the bucket, viewer protocol: **Redirect HTTP to HTTPS**, allowed methods: **GET, HEAD**, cache policy: **CachingOptimized** (it honors the objects' `Cache-Control`), origin request policy: **None**, compress: **Yes**.

CloudFront forwards the path as it is: `/media/teams/<hash>-1200x630.jpg` reads the object `media/teams/<hash>-1200x630.jpg`.

3. **The WAF: two body rules on Count.** The flat-rate plan comes with a web ACL (distribution → **Security**), its **Core rule set** (`AWS-AWSManagedRulesCommonRuleSet`). Two of its rules block the uploads (`POST /api/teams/<id>/picture`, a few hundred KB to 5 MB), a `403` from CloudFront before reaching the instance:
   - **`SizeRestrictions_BODY`**: any request body over 8 KB
   - **`CrossSiteScripting_BODY`**: an image's binary content, some bytes taken for an HTML or a script fragment (depending on the image: one may pass, the next not)

   In the web ACL → the rule group → its rules: both → override to **Count** (they then only label the requests). Another rule blocking an upload: the same (step 10.8).

   Why not an exception for the upload's address only: the free plan's rules can't inspect the URI path. Why it's safe:
   - the size: the app caps the bodies itself (PHP: 8 MB a request, 6 MB a file, `.ebextensions/03_php-uploads.config`; a picture: a signed-in owner's JPEG or PNG, 5 MB at most), the usual setup of a PHP application
   - the cross-site scripting: what the users send is shown as text, never as HTML (Twig's escaping in the pages, `textContent` in the scripts: the voters' comments included)
   - the Core rule set's other rules keep inspecting the bodies, and the plan's DDoS protection stays

   If the uploads grow (more traffic, larger files), the clean way is an upload straight to S3 (a presigned request from the browser): the large bodies never reach CloudFront nor the instance.

### 10.3 The instance's role
The instance writes and deletes the pictures with its role (`aws-elasticbeanstalk-ec2-role` by default: Configuration → Service access → EC2 instance profile). An inline policy, the pictures' prefix only:
```bash
aws iam put-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-name smileagile-team-pictures --policy-document '{
  "Version": "2012-10-17",
  "Statement": [{
    "Effect": "Allow",
    "Action": ["s3:PutObject", "s3:DeleteObject"],
    "Resource": "arn:aws:s3:::smileagile-media/media/teams/*"
  }]
}'
```
No `s3:GetObject`: CloudFront reads, the instance never does.

### 10.4 The environment properties
```bash
eb setenv TEAM_PICTURES_BUCKET=smileagile-media TEAM_PICTURES_REGION=us-east-1
```
Only in production (`Core\Env::isProd()`): dev and UAT keep the local folder whatever the properties.

### 10.5 Deploy
As step 2.7, first (see the order above). The deploy installs the AWS SDK for PHP (now a dependency) and raises PHP's upload limits (`.ebextensions/03_php-uploads.config`: 6 MB per file).

### 10.6 Check
| Check | Expected |
|---|---|
| A team's settings → a 1200×630 JPEG → Submit | Saved; the preview's address starts with `/media/teams/` |
| `curl -sI https://www.smileagile.io/media/teams/<hash>-<size>.jpg` | `200`, `content-type: image/jpeg`, `cache-control: public, max-age=86400, immutable`; a second time `x-cache: Hit from cloudfront` |
| `curl -sI https://smileagile-media.s3.us-east-1.amazonaws.com/media/teams/<hash>-<size>.jpg` | `403`: the bucket stays private |
| The vote link pasted in a chat (or [opengraph.to](https://www.opengraph.to)) | The team's picture, its size in `og:image:width` and `og:image:height` |
| Another picture for the same team | A new `/media/teams/` address; the previous object gone (`aws s3 ls s3://smileagile-media/media/teams/`) |
| A 1000×500 picture | Refused before the upload; the API answers `422` |
| A 1600×900 picture | Saved, with the warning that the chats may crop it |
| A deploy, then the vote page | The picture is still there |
| The settings → **Remove the picture** → confirmed | The preview gone; the object gone from the bucket; the vote link's `og:image` back to SmileAgile's; its address still answered by CloudFront's cache a day at most |

### 10.7 Rollback
Deploy the previous version (step 6): the teams with an S3 picture fall back to the site's sharing image (the previous version looks for them on the disk). The bucket can stay; nothing else depends on it.

### 10.8 Troubleshooting
| Symptom | Cause | Fix |
|---|---|---|
| The upload fails: `403`, `server: CloudFront`, `x-cache: Error from cloudfront` | The WAF blocked the body: web ACL → **Sampled requests**, `POST /api/teams/<id>/picture`, action `BLOCK`, rule `SizeRestrictions_BODY` | Step 10.2, 3: the rule on Count |
| The same, the rule `CrossSiteScripting_BODY` | An image's binary content taken for an HTML or a script fragment | The same: that rule on Count |
| The same, another rule (f.e. `GenericLFI_BODY`, `GenericRFI_BODY`) | The same kind of false positive on an image's bytes | That rule on Count |
| The upload fails: `500`, `logs/app-<date>.log`: `AccessDenied` on `PutObject` | The instance's role can't write the bucket | Step 10.3 (the bucket's name, the `media/teams/*` prefix) |
| The picture's address `/media/teams/…` answers `403` | The bucket's policy doesn't let CloudFront read (Origin Access Control) | Step 10.2, 1: apply the policy CloudFront offers |
| The picture saved locally in production (its address `/assets/images/teams/…`) | `TEAM_PICTURES_BUCKET` not set | Step 10.4 |
| A removed or replaced picture's address still answers | CloudFront's cache: a day; a year for the pictures uploaded before 1.15.0 | Wait, or by hand: `aws cloudfront create-invalidation --distribution-id <id> --paths "/media/teams/<name>"` (1,000 paths a month free) |

## 11. The smileagile.io mailboxes: receiving (SES), sending as contact@ and support@
The app sends from `no-reply@smileagile.io` (SES, step 2.8) but nothing receives at the domain: the contact and support addresses are personal ones. Here, **SES receives** the emails to `contact@`, `support@` and `security@smileagile.io` (the people's), `dmarc@`, `postmaster@` and `abuse@` (the technical ones, never shown), stores each one in a private **S3 bucket**, and a **Lambda forwards** it to the service's Gmail mailbox, `smileagile.io@gmail.com`. Gmail then **sends as** `contact@` and `support@smileagile.io`, new emails and answers, through the SES SMTP endpoint (step 11.5). Everything stays in AWS, in `us-east-1` (one of the regions where SES receives), for a few cents a month (#1069).

```
Sender ──MX──> SES (inbound-smtp.us-east-1) ──> S3 smileagile-mail/inbound/<id>   (kept 30 days)
                    rule set smileagile-inbound   └──> Lambda smileagile-mail-forward ──SES──> Gmail
Gmail "Send mail as" contact@smileagile.io ──SMTP──> SES (email-smtp.us-east-1) ──> the sender
```

Why the Lambda rewrites the email: SES only sends from a verified identity (`smileagile.io`), so the forwarded email comes **from** `"<sender> via SmileAgile" <forwarder@smileagile.io>`, with a **`Reply-To`** to the sender: Gmail's Reply answers the sender. Its DKIM signature is removed (the rewrite breaks it); SES signs the forwarded email with the domain's own (Easy DKIM).

**Order matters**: SES checks, when the rule is created, that it can write the bucket and invoke the Lambda. So: the bucket (11.1), the Lambda (11.2), the rule set (11.3), and **last** the MX record (11.4), the one that sends the emails to SES. An administrator user (step 0.1b: the deploy user can't create IAM roles nor SES rules).

The commands below use the account's ID and the mailbox the emails land in: set them once, in the shell that runs them (a new terminal: again). Written `${ACCOUNT_ID}`, with braces: in zsh, `$ACCOUNT_ID:role` would read `:r` as a modifier and break the ARN.
```bash
ACCOUNT_ID=$(aws sts get-caller-identity --query Account --output text)
FORWARD_TO=smileagile.io@gmail.com
echo "${ACCOUNT_ID} ${FORWARD_TO}"
```

### 11.1 The bucket
Private (the default), the emails kept 30 days, SES allowed to write under `inbound/`, from this account's rule set only:
```bash
aws s3api create-bucket --bucket smileagile-mail --region us-east-1
aws s3api put-public-access-block --bucket smileagile-mail --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=true,RestrictPublicBuckets=true
aws s3api put-bucket-lifecycle-configuration --bucket smileagile-mail --lifecycle-configuration '{
  "Rules": [{"ID": "expire-inbound", "Status": "Enabled", "Filter": {"Prefix": "inbound/"}, "Expiration": {"Days": 30}}]
}'
aws s3api put-bucket-policy --bucket smileagile-mail --policy "$(cat <<EOF
{
  "Version": "2012-10-17",
  "Statement": [{
    "Sid": "AllowSESPuts",
    "Effect": "Allow",
    "Principal": {"Service": "ses.amazonaws.com"},
    "Action": "s3:PutObject",
    "Resource": "arn:aws:s3:::smileagile-mail/inbound/*",
    "Condition": {
      "StringEquals": {"AWS:SourceAccount": "${ACCOUNT_ID}"},
      "StringLike": {"AWS:SourceArn": "arn:aws:ses:us-east-1:${ACCOUNT_ID}:receipt-rule-set/smileagile-inbound:receipt-rule/*"}
    }
  }]
}
EOF
)"
```
A bucket name is global: if `smileagile-mail` is taken, pick another and use it in the next steps.

### 11.2 The Lambda that forwards
**Its role**: its logs, read the stored emails, send from the domain (`ses:SendRawEmail` too: SES v2's `SendEmail` with a raw message checks it):
```bash
aws iam create-role --role-name smileagile-mail-forward --assume-role-policy-document '{
  "Version": "2012-10-17",
  "Statement": [{"Effect": "Allow", "Principal": {"Service": "lambda.amazonaws.com"}, "Action": "sts:AssumeRole"}]
}'
aws iam attach-role-policy --role-name smileagile-mail-forward --policy-arn arn:aws:iam::aws:policy/service-role/AWSLambdaBasicExecutionRole
aws iam put-role-policy --role-name smileagile-mail-forward --policy-name smileagile-mail-forward --policy-document "$(cat <<EOF
{
  "Version": "2012-10-17",
  "Statement": [
    {"Effect": "Allow", "Action": "s3:GetObject", "Resource": "arn:aws:s3:::smileagile-mail/inbound/*"},
    {"Effect": "Allow", "Action": ["ses:SendEmail", "ses:SendRawEmail"], "Resource": "arn:aws:ses:us-east-1:${ACCOUNT_ID}:identity/smileagile.io"}
  ]
}
EOF
)"
```

**Its code**: [`scripts/aws/mail-forward/forward.py`](scripts/aws/mail-forward/forward.py) (Python, no dependency: `boto3` comes with the runtime). It drops what SES found to be a virus or spam (forwarding spam would hurt the domain's sending reputation), and forwards the rest: from `FORWARD_FROM`, the sender as `Reply-To`, the sender's DKIM signatures removed. Its tests run without AWS (boto3 stubbed), before each deploy of the function:
```bash
python3 -m unittest discover -s scripts/aws/mail-forward
```

**Create it**, from the repository's root (`${FORWARD_TO}`: the mailbox, set above):
```bash
zip -j /tmp/forward.zip scripts/aws/mail-forward/forward.py
aws lambda create-function --function-name smileagile-mail-forward --region us-east-1 \
  --runtime python3.13 --architectures arm64 --handler forward.handler --timeout 30 --memory-size 256 \
  --role "arn:aws:iam::${ACCOUNT_ID}:role/smileagile-mail-forward" --zip-file fileb:///tmp/forward.zip \
  --environment "Variables={BUCKET=smileagile-mail,PREFIX=inbound/,FORWARD_FROM=forwarder@smileagile.io,FORWARD_TO=${FORWARD_TO}}"
aws lambda add-permission --function-name smileagile-mail-forward --region us-east-1 \
  --statement-id ses-invoke --action lambda:InvokeFunction --principal ses.amazonaws.com \
  --source-account "${ACCOUNT_ID}" --source-arn "arn:aws:ses:us-east-1:${ACCOUNT_ID}:receipt-rule-set/smileagile-inbound:receipt-rule/forward"
```
A code change: its tests, then
```bash
zip -j /tmp/forward.zip scripts/aws/mail-forward/forward.py
aws lambda update-function-code --function-name smileagile-mail-forward --zip-file fileb:///tmp/forward.zip --region us-east-1
```
`zip -j`: the file at the zip's root, as the handler `forward.handler` expects.

### 11.3 The rule set
One rule, `forward`: the listed addresses only (no catch-all: less spam), scanned for spam and viruses, stored then forwarded:

| Address | Shown | For |
|---|---|---|
| `contact@` | The contact page, the terms, the privacy policy, the emails' footer (#1081) | The feedback, the sponsors, the data rights' requests |
| `support@` | "Report an issue": the footer, the FAQ (#1081) | The users' questions, the bug reports; the answers to the app's emails (#1081: their `Reply-To`) |
| `security@` | `/.well-known/security.txt`, the privacy policy's Security section (#1132) | The vulnerability reports (RFC 2142's name for them): an answer within two weeks, as the policy says |
| `dmarc@` | Never | The DMARC reports (step 11.4) |
| `postmaster@` | Never | A domain receiving emails must accept it (RFC 5321): the mail servers' notices about delivery problems |
| `abuse@` | Never | The providers' complaints about the domain's emails (RFC 2142): one seen early protects SES's reputation, the app's emails with it |

**`no-reply@` is left out on purpose**: it only sends (the app's emails). A user answering one gets a bounce (`550`) until #1081 gives the app's emails a `Reply-To: support@smileagile.io`; after it, the answers reach `support@`. No `webmaster@`: #1081 points the webmaster setting to `contact@`.

**First setup only**: the rule set and its rule exist since #1069, the commands below then fail (`AlreadyExists`); to add an address, see "Another address later" below. They need `${ACCOUNT_ID}` (set at the start of step 11, in the same shell): without it, the Lambda's ARN has no account (`InvalidLambdaFunction`).

A region has **one active rule set**: check there's none first (`aws ses describe-active-receipt-rule-set --region us-east-1`), else add the rule to it.
```bash
aws ses create-receipt-rule-set --rule-set-name smileagile-inbound --region us-east-1
aws ses create-receipt-rule --rule-set-name smileagile-inbound --region us-east-1 --rule "$(cat <<EOF
{
  "Name": "forward",
  "Enabled": true,
  "TlsPolicy": "Optional",
  "ScanEnabled": true,
  "Recipients": ["contact@smileagile.io", "support@smileagile.io", "security@smileagile.io", "dmarc@smileagile.io", "postmaster@smileagile.io", "abuse@smileagile.io"],
  "Actions": [
    {"S3Action": {"BucketName": "smileagile-mail", "ObjectKeyPrefix": "inbound/"}},
    {"LambdaAction": {"FunctionArn": "arn:aws:lambda:us-east-1:${ACCOUNT_ID}:function:smileagile-mail-forward", "InvocationType": "Event"}}
  ]
}
EOF
)"
aws ses set-active-receipt-rule-set --rule-set-name smileagile-inbound --region us-east-1
```
Another address later (f.e. `security@`, added after the rule): `update-receipt-rule` takes the whole rule, so read it, add the address to `Recipients`, then write it back. The bucket, the Lambda and its permission stay as they are: the Lambda forwards every recipient alike.
```bash
aws ses describe-receipt-rule --rule-set-name smileagile-inbound --rule-name forward --region us-east-1 --query Rule > /tmp/rule.json
python3 -c 'import json,sys; r=json.load(open(sys.argv[1])); r["Recipients"]=sorted(set(r["Recipients"]+[sys.argv[2]])); print(json.dumps(r))' /tmp/rule.json security@smileagile.io > /tmp/rule-new.json
aws ses update-receipt-rule --rule-set-name smileagile-inbound --rule file:///tmp/rule-new.json --region us-east-1
aws ses describe-receipt-rule --rule-set-name smileagile-inbound --rule-name forward --region us-east-1 --query Rule.Recipients
```
An email to an address not listed is refused by SES (`550`), not stored.

### 11.4 The DNS records (Route 53)
Hosted zone `smileagile.io`:

| Name | Type | Value | Why | State (2026-10-19) |
|---|---|---|---|---|
| `smileagile.io` | `MX` | `10 inbound-smtp.us-east-1.amazonaws.com` | The domain's emails go to SES | In |
| `smileagile.io` | `TXT` | `"v=spf1 include:amazonses.com ~all"` | SPF of the domain: only SES sends as `@smileagile.io` | To add, **in the existing record** (below) |
| `_dmarc.smileagile.io` | `TXT` | `"v=DMARC1; p=none; rua=mailto:dmarc@smileagile.io"` | DMARC: observe first (`p=none`), the daily reports to `dmarc@` | In |
| `no-reply.smileagile.io` | `TXT` | `"v=spf1 include:amazonses.com ~all"` | SPF of the MAIL FROM domain (step 2.8) | In |

**The MX before the rule set**: until the rule set of step 11.3 is active, SES refuses the domain's emails (the senders get a bounce): nothing lost compared to before, but finish 11.1 to 11.3 before announcing the addresses.

**The domain's `TXT` record already exists** (Google's site verification, `google-site-verification=…`). Route 53 keeps every `TXT` value of a name in **one record**, one value per line: edit that record (not Create record, which refuses a second `TXT` on the name), add a line `"v=spf1 include:amazonses.com ~all"`, keep the Google line. **One SPF value per name**: if a line `v=spf1…` exists already, merge them into one (f.e. `"v=spf1 include:amazonses.com include:_spf.google.com ~all"`), never two `v=spf1` lines (SPF then fails).

Already there, nothing to do: the three Easy DKIM `CNAME` (`<token>._domainkey.smileagile.io`) and the MAIL FROM `MX` (`no-reply.smileagile.io`, step 2.8).

**Check** (from the Mac; any resolver):
```bash
dig +short MX smileagile.io
dig +short TXT smileagile.io
dig +short TXT _dmarc.smileagile.io
dig +short TXT no-reply.smileagile.io
```
`TXT smileagile.io`: both lines, the Google one and the SPF one.

Why it passes DMARC: the emails sent through SES (the app's, the forwarded ones, Gmail's from `contact@` and `support@`) are signed by DKIM with `d=smileagile.io` and leave from the MAIL FROM `no-reply.smileagile.io`: both aligned with `smileagile.io`. Once the reports show only SES sending as the domain for a few weeks, tighten to `p=quarantine`.

### 11.5 Sending as contact@ and support@smileagile.io (Gmail)
Gmail (the mailbox `smileagile.io@gmail.com`, where the emails land: step 11.2) sends as the domain's addresses through **SES's SMTP endpoint**, not its own servers: the emails are then signed by DKIM for `smileagile.io` and pass DMARC (step 11.4). Nothing to verify in SES per address: the identity is the whole domain `smileagile.io` (step 2.8), any `@smileagile.io` address can send.

| Address | For (step 11.3) |
|---|---|
| `contact@smileagile.io` | The feedback, the sponsors, the data rights' requests |
| `support@smileagile.io` | The users' questions, the bug reports, the answers to the app's emails |
| `security@smileagile.io` | Optional: the answers to the vulnerability reports (else from `contact@`) |

`dmarc@`, `postmaster@` and `abuse@` only receive: no *Send mail as* for them.

**Once:**
1. **SMTP credentials for Gmail**, apart from the app's: SES console → SMTP settings → **Create SMTP credentials** (an IAM user, f.e. `ses-smtp-gmail`, allowed to send only). Keep its SMTP user name and password: revocable without touching the app.
2. Gmail → Settings → **Accounts and Import** → **When replying to a message**: *Reply from the same address the message was sent to*: an email to `support@` is answered from `support@`.

**Per address** (`contact@`, then `support@`):
1. Gmail → Settings → Accounts and Import → **Send mail as** → *Add another email address*:
   - Name: `SmileAgile` (or `SmileAgile Support`); email address: `contact@smileagile.io`; **Treat as an alias**: checked
   - SMTP server: `email-smtp.us-east-1.amazonaws.com`, port **587**, user name and password: the credentials of *Once*, 1; **Secured connection using TLS**
2. Gmail sends a confirmation code to the address: the email comes back forwarded (steps 11.2, 11.3). Enter the code, or click its link.

**Then:**
- **A new email**: Compose → click **From** → `SmileAgile <support@smileagile.io>`
- **An answer**: Reply: from the address the email was sent to (*Once*, 2)
- **By default** (optional): Send mail as → *make default* next to `contact@smileagile.io`: every new email from it, unless changed in From
- **Another email client** (Apple Mail, Outlook, a phone): the same outgoing server (`email-smtp.us-east-1.amazonaws.com`, 587, STARTTLS, the SMTP credentials); the incoming emails stay in Gmail

SES is out of the sandbox (step 2.8): the emails reach any address. Its sending quota covers the app and these emails together.

### 11.6 Check
| Check | Expected |
|---|---|
| `dig +short MX smileagile.io @8.8.8.8` | `10 inbound-smtp.us-east-1.amazonaws.com.` |
| `aws ses describe-active-receipt-rule-set --region us-east-1 --query "Metadata.Name"` | `smileagile-inbound` |
| An email from a personal address (not `smileagile.io@gmail.com`) to `contact@smileagile.io` | In Gmail within a minute, from `"<sender> via SmileAgile" <forwarder@smileagile.io>`; Reply goes to the sender |
| `aws s3 ls s3://smileagile-mail/inbound/` | One object per email received |
| `aws logs tail /aws/lambda/smileagile-mail-forward --since 1h --region us-east-1` | `<id>: forwarded, from <sender> to contact@smileagile.io` |
| The forwarded email → Show original (Gmail) | `SPF: PASS`, `DKIM: PASS` with domain `smileagile.io`, `DMARC: PASS` |
| A new email from Gmail, From `support@smileagile.io`, to a personal address; then Show original | From `SmileAgile <support@smileagile.io>`; `SPF: PASS`, `DKIM: PASS` with domain `smileagile.io`, `DMARC: PASS` |
| An answer to an email sent to `contact@` | From `contact@smileagile.io` (not the Gmail address), the same three `PASS` |
| An email to `postmaster@smileagile.io`, then one to `abuse@smileagile.io` | Both in Gmail, forwarded |
| An email to `security@smileagile.io` | In Gmail, forwarded; the Lambda's log: `forwarded, from <sender> to security@smileagile.io` |
| An email to `nobody@smileagile.io` | Refused: the sender gets a bounce (`550`); nothing in the bucket |
| An email from `contact@`, then one from `support@`, to [mail-tester.com](https://www.mail-tester.com)'s address | 9/10 or more |
| The next day: an email from Google or Microsoft to `dmarc@` | The DMARC reports (a zip or gzip of XML): only SES's addresses, all `pass` |

**Replay a stored email** (f.e. the forward failed: SES invokes the Lambda once, Lambda retries twice, then gives up; the email stays in the bucket 30 days). The Lambda, invoked by hand with the email's ID (its object's name under `inbound/`), forwards it again; SES's verdicts given as `PASS`: replay only emails seen in the list.
```bash
aws s3 ls s3://smileagile-mail/inbound/
```
```bash
for id in <id> <id>; do
  aws lambda invoke --function-name smileagile-mail-forward --region us-east-1 --cli-binary-format raw-in-base64-out \
    --payload "{\"Records\": [{\"ses\": {\"mail\": {\"messageId\": \"${id}\"}, \"receipt\": {\"recipients\": [\"replayed\"], \"spamVerdict\": {\"status\": \"PASS\"}, \"virusVerdict\": {\"status\": \"PASS\"}}}}]}" /tmp/replay.json
done
```
Each: `"StatusCode": 200`, and no `FunctionError`; then in Gmail. Not `AMAZON_SES_SETUP_NOTIFICATION`: the object SES wrote when the rule was created, not an email to forward.

**Then, the app** (#1081, once these checks pass, not before: its links would lead to addresses that bounce): the pages and the emails show `contact@` and `support@smileagile.io` instead of the personal address, and the app's emails carry `Reply-To: support@smileagile.io`. Check after its deploy: "Contact me" and "Report an issue" open an email to the new addresses; an answer to an app's email lands in Gmail, sent to `support@`.

### 11.7 Costs, and what to watch
| What | Price (`us-east-1`) | At ~100 emails a month |
|---|---|---|
| SES receiving | $0.10 per 1,000 emails, plus $0.09 per 1,000 chunks of 256 KB | < $0.05 |
| SES sending (the forwards, the emails from `contact@` and `support@`) | $0.10 per 1,000 emails | < $0.05 |
| S3 (30 days kept), Lambda (free tier: 1 million requests a month) | cents | ~$0 |

What to watch: **SES's bounce and complaint rates** (SES console → Reputation metrics, or `aws sesv2 get-account --region us-east-1 --query Details`): the forwards count as the domain's sending. A spam forwarded and marked as spam in Gmail is a complaint: keep the Lambda dropping SES's `spamVerdict` `FAIL`, and mark nothing forwarded as spam in Gmail (delete it instead). Above 0.1 % complaints or 5 % bounces, SES reviews the account, and the app's emails are at stake.

### 11.8 Rollback
Delete the `MX` record of `smileagile.io`: the senders get a bounce again, nothing else changes (the app keeps sending). To remove everything: `aws ses set-active-receipt-rule-set --region us-east-1` (no name: none active), `delete-receipt-rule-set`, `aws lambda delete-function`, the role, the bucket (emptied first). Keep the SPF and DMARC records: they protect the domain even without receiving.

### 11.9 Troubleshooting
| Symptom | Cause | Fix |
|---|---|---|
| `create-receipt-rule`: `Could not write to bucket` | The bucket's policy (11.1): its account, its rule set's name | Step 11.1, then the rule again |
| `create-receipt-rule`: `Could not invoke Lambda function` | The Lambda's permission for SES (11.2: `add-permission`) | Step 11.2, then the rule again |
| The sender gets `550 Mail rejected` for a listed address | The rule set isn't active, or the address isn't in `Recipients` | `set-active-receipt-rule-set`; step 11.3 |
| A user answering an app's email gets a bounce (`550`) | The answer goes to `no-reply@`, which only sends | Expected until #1081 (the `Reply-To` to `support@`); after it: the app's emails without the header, check the deployed version |
| In the bucket, not in Gmail; the Lambda's log: `MessageRejected: Email address is not verified` | `FORWARD_FROM` isn't under the `smileagile.io` identity, or the identity is `FAILED` | `FORWARD_FROM=forwarder@smileagile.io`; step 2.8, *Emails* |
| The same, `AccessDeniedException` … `not authorized to perform 'ses:SendRawEmail'` | The role allows `ses:SendEmail` only: a raw message needs `ses:SendRawEmail` | Step 11.2: the role's policy again (`put-role-policy` replaces it), then replay the stored emails (step 11.6) |
| The same, `AccessDenied` on `GetObject` or `SendEmail` | The Lambda's role (11.2) | Its inline policy: the bucket's name, the `inbound/` prefix, the identity's ARN |
| The same, nothing in the Lambda's log | SES didn't invoke it: the rule's `LambdaAction`, or the Lambda's permission | Step 11.3, step 11.2 |
| Show original: `SPF: PERMERROR` (or `spf=permerror` at a recipient) | Two `v=spf1` values on `smileagile.io` (f.e. one added by Create record, one in the existing `TXT`) | Step 11.4: one `TXT` record, one `v=spf1` line, merged |
| The forwarded email in Gmail's spam | Gmail learning the new sender | Not spam, once: Gmail learns; or a filter on `forwarder@smileagile.io`, *Never send it to Spam* |
| Gmail's *Send mail as*: `Authentication failed` (`535`) | Not SES SMTP credentials (an AWS access key is not one), or the wrong region's endpoint | Step 11.5, *Once*, 1: new SMTP credentials, `email-smtp.us-east-1.amazonaws.com` |
| An email from `contact@` or `support@`: `dmarc=fail` at the recipient, or *via gmail.com* next to the sender | Sent from Gmail's own servers (the alias without its SMTP server), not through SES | Step 11.5, *Per address*: edit the address's info, the SES SMTP server |
| Compose: `support@` missing in From | Not added, or its confirmation not done | Step 11.5, *Per address* |
| An answer leaves from the Gmail address | *When replying to a message* left on the default address | Step 11.5, *Once*, 2 |

## 12. The instance reachable only through CloudFront
CloudFront talks to the instance over plain HTTP (step 3.1), and the app trusts the headers CloudFront sets: `Host` (`Core\Middleware\Redirect`), `X-Forwarded-Proto` (`.platform/httpd/conf.d/cloudfront.conf`), `X-Forwarded-For` (the last hop: the client's address, for the OAuth registration limit, `mcp.md`). A request made straight to the instance chooses them all. Two locks (#1162):
- **The security group:** port 80 open to CloudFront only (the AWS-managed prefix list `com.amazonaws.global.cloudfront.origin-facing`), set by `.ebextensions/10_security-group.config`, so an environment update doesn't undo it.
- **A secret header:** CloudFront sends `X-Origin-Verify: <secret>` to the instance, the app refuses a request without it (`403`, `Core\Middleware\OriginVerify`, the first middleware), in production. It holds if the security group is ever opened. The requests from the instance itself (the loopback) are let through: the deploy scripts. Without the secret (`ORIGIN_VERIFY_SECRET` missing or shorter than 32 characters), the site is in **maintenance**: the pages are read, every change gets a `503`, `/health` says `"maintenance_reason":"origin_secret_missing"`; it comes back alone once the variable is set (the maintenance setting is untouched).

The order matters: the header in CloudFront and the variable **before** the deploy, or the site goes into maintenance until they're set.

### 12.1 Before: the direct request answers
The environment's address (CloudFront's origin, also in `Env::getRelaxedHosts()`):
```bash
ORIGIN=Smileagile-prod-env.eba-afu9wgkr.us-east-1.elasticbeanstalk.com
```
Without the forged headers, the app redirects to CloudFront (`301`):
```bash
curl -s -o /dev/null -w '%{http_code}\n' --max-time 10 http://$ORIGIN/health
```
With them, it answers (`200`): the request skipped CloudFront, and the app took its `Host` and `X-Forwarded-Proto`; its `X-Forwarded-For` would be taken too:
```bash
curl -s -o /dev/null -w '%{http_code}\n' --max-time 10 -H 'Host: www.smileagile.io' -H 'X-Forwarded-Proto: https' -H 'X-Forwarded-For: 160.79.104.1' http://$ORIGIN/health
```
Keep the instance's security group's inbound rules, to compare after the deploy:
```bash
SG=$(aws ec2 describe-security-groups --filters "Name=group-name,Values=*AWSEBSecurityGroup*" --query "SecurityGroups[0].GroupId" --output text)
aws ec2 describe-security-groups --group-ids $SG --query "SecurityGroups[0].IpPermissions" --output json > ~/smileagile-sg-before.json
```
`.ebextensions/10_security-group.config` sets the group's inbound list: a rule there that isn't in the config file may be removed at the deploy. Add the ones to keep to the file first, and compare after (12.5).

**SSH (port 22) stays out of the config file**: in it, the port would be open for good. A shell on the instance:
Session Manager, without any port (step 2.8); or `eb ssh`, which opens port 22 for its session only and closes it after
(`--keep_open` to keep it). The rule Elastic Beanstalk adds for the environment's key pair (`0.0.0.0/0`) may still be
there after the deploy: it's managed by Elastic Beanstalk, not by the config file.

The prefix list's ID, as in the config file (`pl-3b927c52`); if not, fix the file:
```bash
aws ec2 describe-managed-prefix-lists --filters Name=prefix-list-name,Values=com.amazonaws.global.cloudfront.origin-facing --query "PrefixLists[0].PrefixListId" --output text
```
A prefix list counts as its maximum number of entries against the group's rules quota (60 inbound by default): with the CloudFront list (about 55), few other rules fit.

### 12.2 The secret
Generate it, into your password manager; never in the repository, an issue, a chat or a log:
```bash
openssl rand -hex 32 > ~/smileagile-origin-secret.txt
```

### 12.3 CloudFront: the header
Distribution → **Origins** → the Elastic Beanstalk origin → Edit → **Add custom header**: name `X-Origin-Verify`, value: the secret. Save, wait for the deployment (*Last modified* no longer *Deploying*). Set on the origin, it goes with every behavior using it (the default one, `/mcp`); `/media/*` uses the S3 bucket, not concerned. The running version ignores it.

### 12.4 The variable, then the deploy
```bash
 eb setenv ORIGIN_VERIFY_SECRET="$(cat ~/smileagile-origin-secret.txt)"
```
Then deploy the version (step 2.7): the app checks the header, the deploy applies the security group. Delete `~/smileagile-origin-secret.txt` once it's in your password manager.

### 12.5 Check
| Check | Expected |
|---|---|
| `curl -s https://www.smileagile.io/health` | `"is_under_maintenance":false`, `"maintenance_reason":null` |
| Log in, vote, the MCP connector (claude.ai or Claude Code) | Work: CloudFront sends the header |
| *The direct request* (12.1, with the forged headers) | `000` after 10 seconds: the port is closed |
| `aws ec2 describe-security-groups --group-ids $SG --query "SecurityGroups[0].IpPermissions"` | Port 80 from the prefix list only; compared to `~/smileagile-sg-before.json`, port 22 gone or Elastic Beanstalk's key pair rule (12.1) |
| The secret alone, the port opened for a minute to your address (EC2 console, then remove the rule): *the direct request* | `403` `Forbidden`: the app refuses it without the header |
| An environment update (f.e. `eb setenv` of another variable), then the security group again | The same rules: Elastic Beanstalk applies the config file at each update |

### 12.6 Rotate the secret
1. A new secret (12.2); the current one becomes the previous one:
   ```bash
    eb setenv ORIGIN_VERIFY_SECRET="$(cat ~/smileagile-origin-secret.txt)" ORIGIN_VERIFY_SECRET_PREVIOUS="<the current secret>"
   ```
   The app accepts both.
2. CloudFront: the header's value replaced by the new secret (12.3), wait for the deployment.
3. The previous one removed:
   ```bash
   eb setenv ORIGIN_VERIFY_SECRET_PREVIOUS=
   ```

### 12.7 Rollback
Deploy the previous version (step 6): without the config file, the security group goes back to Elastic Beanstalk's default rules (port 80 open to all), and the app no longer checks the header. CloudFront's header can stay: ignored.

### 12.8 Troubleshooting
| Symptom | Cause | Fix |
|---|---|---|
| Every page `403` `Forbidden` (text, not the site's page) | CloudFront's header missing or different from `ORIGIN_VERIFY_SECRET` | 12.3: the header's name and value; or 12.6 to change both |
| The site in maintenance, `/health`: `"maintenance_reason":"origin_secret_missing"` | `ORIGIN_VERIFY_SECRET` not set, or shorter than 32 characters | 12.4 |
| CloudFront `504` (*the origin didn't respond*) | The security group refuses CloudFront: a wrong prefix list | 12.1: the prefix list's ID in `.ebextensions/10_security-group.config` |
| The deploy fails on the security group (`The maximum number of rules per security group has been reached`) | The prefix list's weight and the other rules over the quota | Fewer rules in the config file, or a higher quota (Service Quotas, *Inbound or outbound rules per security group*) |
| `eb ssh` times out after the deploy | Port 22 closed, and `eb ssh` didn't open it (an older EB CLI, or its rule refused by the rules quota) | Session Manager instead (step 2.8); or `eb ssh` with an up-to-date EB CLI. Not a rule in the config file (12.1) |

