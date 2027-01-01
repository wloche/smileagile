# SmileAgile on AWS: release, setup, recovery

www.smileagile.io runs on AWS, in `us-east-1`. This guide has three parts:
- **[A. A release](#part-a-a-release)**: ship a version, check it, roll it back
- **[B. The production's setup](#part-b-the-productions-setup)**: how each piece is configured, to change it or set it up again (steps 0 to 12)
- **[C. Disaster recovery](#part-c-disaster-recovery)**: the database restored from a backup, the environment rebuilt

SmileAgile isn't a critical service, so every choice below favours **lowest cost** over high availability.

> - Prices are approximate, for `us-east-1`, and change over time: check the AWS pricing pages before deciding.
> - Commands run on your Mac unless stated otherwise. Replace `<…>` placeholders with your values.
> - `${EB_ENV}` and `${EB_APP}` are the Elastic Beanstalk environment and its application. Set them once in the shell that runs the commands, signed in (step 0.1); a new terminal: again.

```bash
EB_ENV=Smileagile-prod-env
EB_APP=$(aws elasticbeanstalk describe-environments --environment-names "${EB_ENV}" --no-include-deleted --query "Environments[0].ApplicationName" --output text)
echo "${EB_APP} ${EB_ENV}"
```
Another environment's name: `aws elasticbeanstalk describe-environments --query "Environments[].[ApplicationName,EnvironmentName,EnvironmentId]" --output table`.

## Target architecture (cheapest reasonable setup)

```
Visitors ──HTTPS──> CloudFront + WAF ──HTTP, a secret header──> Elastic Beanstalk, single instance
   (certificate: ACM, free)   │                                  t4g.micro (Graviton), PHP 8.4, Amazon Linux 2023
                              │                                             │
                              └─ /media/* ──> S3 (the teams' pictures)      ├──> RDS MySQL 8.4, db.t4g.micro, Single-AZ
                                                                            └──> SES (the app's emails)
```

| Resource | Setting | Approx. cost / month |
|---|---|---|
| EC2 (Elastic Beanstalk) | 1 × `t4g.micro`, **single instance, no load balancer** | ~$6 |
| Public IPv4 address | 1 (AWS charges every public IPv4) | ~$3.65 |
| RDS MySQL | `db.t4g.micro`, **Single-AZ**, gp3 20 GiB | ~$12 + ~$2.30 |
| RDS backups | 1-day retention, up to the DB size | free |
| CloudFront, its WAF, the ACM certificate | CloudFront's free plan | free at this traffic |
| Route 53 | 1 hosted zone | $0.50 |
| S3, SES, Lambda | The pictures, the emails sent and received | cents |
| **Total** | | **~$25** |

Traps that cost far more than the service itself (step 5):

| Trap | Extra cost / month |
|---|---|
| **A database restored without disabling RDS Extended Support** (C.1), once its MySQL version is past the standard support: billed per vCPU-hour (2 vCPUs for a `db.t4g.micro`) | **~$146** |
| Application Load Balancer (+ its 2 public IPv4 addresses) | ~$16 + ~$7 |
| Multi-AZ database | doubles the RDS price |
| NAT Gateway left in the VPC | ~$33 |
| A DB instance kept "stopped" (still billed for storage, restarts by itself after 7 days) | ~$15+ |

---

# Part A. A release

The release commit goes on `main`, then the version is tagged, built and deployed: no release branch. Signed in as the deploy user (step 0.1): `aws login`.

### A.1 The release commit
On `main`, up to date:
1. **The version**, `Core\Env::VERSION_*` (`src/classes/Core/Env.php`), if it isn't the one to release yet. `DEPLOYED_ENV = self::_PROD` in the commit: a local `_DEV` is never committed (the build refuses it)
2. **`CHANGELOG.md`**: the section's date, its milestones and its highlights, then its links:
   ```bash
   php scripts/source/changelog-links.php
   ```
3. **Antigravity's plugin**, if a skill, `plugins/antigravity` or the version changed since it was built: `./scripts/source/antigravity-plugin.sh dist/antigravity`

Commit, push, and wait for the CI to pass.

### A.2 A snapshot, if the release upgrades the database
```bash
./scripts/source/release-check.sh before
```
It compares production (its public pages, nothing written) with the local version and its last database upgrade. `no snapshot needed`: nothing to do. `SNAPSHOT NEEDED`: the deploy upgrades the database (A.5), so take a snapshot first, with the two commands it prints. Its name starts with `smileagile-before-`: the only one the deploy user may create (step 0.1b, 3). The zip is `TO DO` until the build (A.4).
```bash
aws rds create-db-snapshot --db-instance-identifier smileagile-db --db-snapshot-identifier smileagile-before-<X-Y-Z>
```
```bash
aws rds wait db-snapshot-available --db-snapshot-identifier smileagile-before-<X-Y-Z>
```

### A.3 The tag
```bash
./scripts/source/release-tag.sh
```
It tags the local `HEAD` `v<version>` (from `Env.php`) and pushes the tag: check that `HEAD` is the release commit. A `WARNING` (the CHANGELOG's links or Antigravity's plugin out of date, A.1) doesn't stop it: the tag is pushed all the same.

**A tag to move** (a fix found once it's pushed):
- **Not deployed yet:** the fix committed on `main` and pushed, the CI passed, then `release-tag.sh` again. It moves the local tag, but its push is refused: GitHub still has the former one. Replace it, this tag only, then build again (A.4):
  ```bash
  git push --force origin v<version>
  ```
  Without it, the build (from the local tag) isn't the code GitHub shows for the version. Another clone keeps the former tag until `git fetch --tags --force`.
- **Deployed:** the tag stays, it says what ran in production. A new patch version instead (A.1).

### A.4 The build
```bash
make build
```
It builds the last tag, from the local repository (no GitHub token), into `~/happy_zips/smileagile-<version>-prod.zip`, writes the zip's path in `.elasticbeanstalk/config.yml` (`deploy.artifact`, what the EB CLI deploys), and prints the deploy command. Another tag: `make build -- -t v<version>`.

The build checks its zip (`scripts/source/release-zip-check.sh`): the version is the tag's, the production mode, the files the server needs. A refused zip stops it, with the reasons: it's kept aside as `….unchecked.zip`, `config.yml` and a former zip of the version are left as they were.

To test the version as deployed before the production: the UAT stack, [installation.md](installation.md), "Testing the app".

### A.5 The deploy
A new environment variable or an AWS resource the version needs is set **before** (step 2.6, or its section in part B).

Once built, the check again, now with the zip `eb deploy` sends:
```bash
./scripts/source/release-check.sh before
```
Expected: `Ready to deploy <version>`. Then:
```bash
eb deploy --label smileagile-v<version>-prod --staged --message "v<version>: <summary>"
```
```bash
eb events -f
```
On the instance:
- The platform runs `composer install` with the committed `composer.lock`: the exact tested versions. `composer_options: --no-dev --optimize-autoloader` (`.ebextensions/02_php-settings.config`): without `--no-dev`, Composer also checks the lock's `platform-dev` section and fails on `ext-xdebug`. A warning that the lock file "is not up to date" is expected: the release removes `require-dev` from `composer.json`.
- `.ebextensions/24_update_database.sh` applies the pending `scripts/database/upgrades`, in order, once each. An upgrade that fails fails the deploy: the new version never runs on an old schema.
- The app's logs (`logs/app-<date>.log`) are erased.

If the deployment fails, download the logs and read `eb-engine.log` (step 7):
```bash
eb logs --all
```

### A.6 Check
```bash
./scripts/source/release-check.sh after
```
Expected: `<version> is deployed`. It checks the version, the database and its last upgrade, the maintenance, the redirects, the home page and its CSS and JS, `/mcp` and the API's description. Run it on the release commit: the version expected is the local one. Then sign in, open a team's morale chart and a vote page; the whole list, after a larger change: step 6.

### A.7 Rollback
The versions already deployed, the latest first:
```bash
aws elasticbeanstalk describe-application-versions --application-name "${EB_APP}" --query "ApplicationVersions[].[VersionLabel,DateCreated]" --output table
```
```bash
eb deploy --version smileagile-v<previous>-prod
```
**The database isn't rolled back.** The upgrades mostly add tables and columns, which the previous version ignores: leave them, and read the upgrade's SQL to be sure. Restore the snapshot of A.2 (part C) only if the upgrade itself broke the data: everything written since is lost.

---

# Part B. The production's setup

## 0. Access, budget, secrets

### 0.1 Tools and sign-in
| Tool | Install, update |
|---|---|
| AWS CLI v2 (2.32 or later: `aws login`) | [The AWS CLI's install page](https://docs.aws.amazon.com/cli/latest/userguide/getting-started-install.html) |
| EB CLI | [Its install page](https://docs.aws.amazon.com/elasticbeanstalk/latest/dg/eb-cli3-install.html); update: `pip install --upgrade awsebcli`, in its virtual environment |
| Session Manager plugin (a terminal on the instance, step 2.8) | `brew install --cask session-manager-plugin` |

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
   It must end with `user/smileagile-deployer`, not `:root`. Then `eb status`.
3. **Allow the snapshot before a deploy** (a release upgrading the database starts with one, A.2). The managed policies don't allow it (`AccessDenied ... rds:CreateDBSnapshot`). An inline policy, as narrow as possible: create a snapshot of `smileagile-db` only, named `smileagile-before-*` only, and watch it. Save it as `snapshot-policy.json`:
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
   Check it: `eb deploy` as the deploy user. Never deploy with the root user's credentials instead (5, below).
5. **Lock the root user**: MFA on, no access keys, and use it only for what the deploy user can't do.

**Why a managed policy, not a narrower one.** A first policy allowed only the Elastic Beanstalk calls on this application and the release bucket (`SmileagileDeploy`, #910). It wasn't enough: `eb setenv` and `eb deploy` change the environment, and Elastic Beanstalk applies the change through the environment's CloudFormation stack, then EC2 and Auto Scaling, **with the caller's permissions**. The first missing action was `cloudformation:GetTemplate` on `awseb-<environment-id>-stack`, and more would follow (`UpdateStack`, the EC2 and Auto Scaling calls). `AdministratorAccess-AWSElasticBeanstalk` is maintained by AWS for exactly these commands.

What this user can do: deploy and configure Elastic Beanstalk environments, and the services they drive (CloudFormation, EC2, Auto Scaling, its S3 bucket, CloudWatch…); create the snapshot of `smileagile-db` before a deploy (step 3); upload a large release in parts (step 4). It's broader than "this application only": keep it for deploying. What it can't do: IAM users and policies, billing, account settings, CloudFront, Route 53, deleting or restoring a snapshot. Use an administrator user for those (f.e. the CloudFront behavior of step 8.3).

The EB CLI error `LoginError ... refreshing a login session profile` is not a permission error: the session expired, run `aws login` again.

### 0.2 Budget alert (free)
Create a $30 monthly budget with an email alert at 80%:
```bash
aws budgets create-budget --account-id "$(aws sts get-caller-identity --query Account --output text)" --budget '{"BudgetName":"smileagile-monthly","BudgetLimit":{"Amount":"30","Unit":"USD"},"TimeUnit":"MONTHLY","BudgetType":"COST"}' --notifications-with-subscribers '[{"Notification":{"NotificationType":"ACTUAL","ComparisonOperator":"GREATER_THAN","Threshold":80,"ThresholdType":"PERCENTAGE"},"Subscribers":[{"SubscriptionType":"EMAIL","Address":"<your-email>"}]}]'
```
Console: Billing and Cost Management → **Budgets**.

Also enable Billing and Cost Management → **Cost Anomaly Detection** (free, console): it emails you when a service suddenly costs more, f.e. RDS Extended Support (#873).

### 0.3 The secrets
The app reads these environment variables (`src/classes/Core/Env.php`), set as the environment's properties (step 2.6) and kept in your password manager:

| Variable | Value | Warning |
|---|---|---|
| `RDS_HOSTNAME`, `RDS_PORT` | The database's endpoint, `3306` | |
| `RDS_USERNAME`, `RDS_PASSWORD` | The app's MySQL user | The database's name is in the code: `team_happiness` |
| `JWT_SECRET` | At least **32 characters** | `lcobucci/jwt` rejects a shorter key: nobody could sign in. Changed: everybody signs in again |
| `PWD_PEPPER` | Set once, **never changed** | Another value makes **every existing password invalid**: the users reset theirs |
| `SMTP_USERNAME`, `SMTP_PASSWORD` | The **Amazon SES SMTP credentials** (not an AWS access key) | Missing or wrong: no email (sign-up, password reset); see step 4 |
| `ORIGIN_VERIFY_SECRET` | At least **32 characters**, the value of CloudFront's `X-Origin-Verify` header (step 12) | Missing: the site in maintenance (read only); different from CloudFront's: every request refused (`403`) |
| `ORIGIN_VERIFY_SECRET_PREVIOUS` | Only while rotating it (step 12.6) | |
| `OAUTH_PRIVATE_KEY`, `OAUTH_ENCRYPTION_KEY` | The AI assistants' connections (step 8.2) | Missing: OAuth fails, the personal access tokens keep working |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | The Google sign-in (step 9) | Missing: no Google button |
| `TEAM_PICTURES_BUCKET`, `TEAM_PICTURES_REGION` | The teams' pictures (step 10) | Missing: the pictures on the instance's disk, lost at each deploy |

`SMTP_HOST` isn't one of them: the dev, CI and UAT stacks' mail catcher (Mailpit), ignored in production.

To read the current ones (the secrets are shown):
```bash
aws elasticbeanstalk describe-configuration-settings --application-name "${EB_APP}" --environment-name "${EB_ENV}" --query "ConfigurationSettings[0].OptionSettings[?Namespace=='aws:elasticbeanstalk:application:environment'].[OptionName,Value]" --output table
```

---

## 1. The database

### 1.1 The instance
`smileagile-db`, a standalone RDS instance: not coupled to Elastic Beanstalk, so the environment can be rebuilt or terminated without losing data (a database created by Elastic Beanstalk is **deleted with its environment**).

| Setting | Value | Why |
|---|---|---|
| Engine | MySQL 8.4, minor versions upgraded automatically | |
| Class | **`db.t4g.micro`** (Graviton) | Cheapest class that runs MySQL well |
| Multi-AZ | No | It doubles the cost |
| Storage | gp3, 20 GiB | Same price as gp2, better baseline; 20 GiB is the minimum |
| Public access | No | Only the app connects |
| Deletion protection | On | |
| Performance Insights, Enhanced Monitoring, log exports | Off | Billed |
| Tag | `project=smileagile` | Filter costs by project in Cost Explorer (Billing → Cost allocation tags) |

```bash
aws rds describe-db-instances --db-instance-identifier smileagile-db --query "DBInstances[0].[DBInstanceStatus,EngineVersion,EngineLifecycleSupport,DBInstanceClass,MultiAZ,BackupRetentionPeriod,Endpoint.Address]" --output table
```

### 1.2 A major version's upgrade
Before AWS ends a version's standard support: test the app on the new one in dev (`docker-compose-dev.yml`'s image, the test suite), then the snapshot of A.2, then:
```bash
aws rds describe-db-engine-versions --engine mysql --engine-version <current version> --query "DBEngineVersions[0].ValidUpgradeTarget[?IsMajorVersionUpgrade].EngineVersion" --output text
```
```bash
aws rds modify-db-instance --db-instance-identifier smileagile-db --engine-version <new version> --allow-major-version-upgrade --db-parameter-group-name default.mysql<major.minor> --apply-immediately
```
About 10 minutes of downtime, and no way back in place: only the snapshot. If the upgrade's checks fail, the reason is in the console: RDS → `smileagile-db` → Logs & events → `PrePatchCompatibility.log`.

### 1.3 Its security group
`smileagile-db`, in the environment's VPC: MySQL (3306) from the instance's security group only (`awseb-<environment-id>-stack-AWSEBSecurityGroup-…`), no rule open to `0.0.0.0/0`. A new environment has a new group, to allow too:
```bash
aws ec2 authorize-security-group-ingress --group-id <smileagile-db-sg-id> --protocol tcp --port 3306 --source-group <instance-sg-id>
```

### 1.4 The backups
1-day retention: the automated backups up to the DB size are free, with a point-in-time restore over that day.
```bash
aws rds modify-db-instance --db-instance-identifier smileagile-db --backup-retention-period 1 --apply-immediately
```
A **manual snapshot** before every risky change (A.2). They're billed per GB-month: keep one or two, and delete the others as the account owner (the deploy user can't, step 0.1b):
```bash
aws rds describe-db-snapshots --snapshot-type manual --query "DBSnapshots[].[DBSnapshotIdentifier,SnapshotCreateTime,AllocatedStorage]" --output table
```
```bash
aws rds delete-db-snapshot --db-snapshot-identifier <id>
```

---

## 2. The Elastic Beanstalk environment

### 2.1 The EB CLI
In the project's folder, once: region `us-east-1`, the SmileAgile application, no CodeCommit, then its environment. It writes `.elasticbeanstalk/config.yml` (not committed), which `make build` completes.
```bash
eb init
```
```bash
eb use "${EB_ENV}"
```

### 2.2 The platform
*PHP 8.4 running on 64bit Amazon Linux 2023*; its minor versions come with the managed updates (step 2.5). The versions available:
```bash
aws elasticbeanstalk list-platform-versions --filters '[{"Type":"PlatformBranchName","Operator":"=","Values":["PHP 8.4 running on 64bit Amazon Linux 2023"]},{"Type":"PlatformStatus","Operator":"=","Values":["Ready"]}]' --query "PlatformSummaryList[].[PlatformVersion,PlatformArn]" --output table
```
**Another PHP version**, on the same Amazon Linux: the current configuration saved first, to go back (`eb config "${EB_ENV}" --cfg before-platform`), then the update in place:
```bash
eb config save "${EB_ENV}" --cfg before-platform
```
```bash
aws elasticbeanstalk update-environment --environment-name "${EB_ENV}" --platform-arn <platform-arn>
```
**Another Amazon Linux version**: not in place, a new environment next to the current one (C.3).

### 2.3 Capacity
**A single instance, Graviton `t4g.micro`**: no load balancer (~$23/month with its IP addresses), HTTPS on CloudFront (step 3). `t4g.nano` (512 MiB) is cheaper but too tight for Apache + PHP + Composer.
```bash
aws elasticbeanstalk update-environment --environment-name "${EB_ENV}" --option-settings Namespace=aws:elasticbeanstalk:environment,OptionName=EnvironmentType,Value=SingleInstance Namespace=aws:ec2:instances,OptionName=InstanceTypes,Value=t4g.micro Namespace=aws:ec2:instances,OptionName=SupportedArchitectures,Value=arm64
```
```bash
aws elasticbeanstalk wait environment-updated --environment-names "${EB_ENV}"
```

### 2.4 Monitoring and logs
**Monitoring:** basic health (enhanced health's CloudWatch custom metrics are billed), no log streaming to CloudWatch.
```bash
aws elasticbeanstalk update-environment --environment-name "${EB_ENV}" --option-settings Namespace=aws:elasticbeanstalk:healthreporting:system,OptionName=SystemType,Value=basic Namespace=aws:elasticbeanstalk:cloudwatch:logs,OptionName=StreamLogs,Value=false
```

**Logs, kept 30 days** (the privacy policy's period): Apache's rotated daily into `/var/log/httpd/rotated`, 30 kept (`.platform/hooks/postdeploy/10_logrotate.sh` replaces the platform's rule, rotated past 10 MB: months with little traffic); the app's, a file a day, `logs/app-<date>.log`, 30 kept (`Core\Logger::DAYS`), and erased at each deployment. Enhanced health's request log (`/var/log/httpd/healthd/`, a file an hour, the visitors' IPs) is cleaned hourly by the platform: about 2 hours kept. No copy elsewhere: no streaming to CloudWatch, no publication to S3 (`LogPublicationControl`), no CloudFront logging (`DistributionConfig.Logging`). The MCP access log (the database) is kept a year (`McpServer\AccessLog\Mapper::RETENTION_DAYS`). To check them:
```bash
aws elasticbeanstalk describe-configuration-settings --application-name "${EB_APP}" --environment-name "${EB_ENV}" --query "ConfigurationSettings[0].OptionSettings[?OptionName=='LogPublicationControl' || OptionName=='StreamLogs']"
```
On the instance: the rule, the files and the oldest line.
```bash
cat /etc/logrotate.elasticbeanstalk.hourly/*httpd*; ls -la /var/log/httpd/ /var/log/httpd/rotated/ /var/app/current/logs/; head -1 /var/log/httpd/access_log
```

### 2.5 Managed platform updates
Free weekly security updates of the platform (minor and patch versions):
```bash
aws elasticbeanstalk update-environment --environment-name "${EB_ENV}" --option-settings Namespace=aws:elasticbeanstalk:managedactions,OptionName=ManagedActionsEnabled,Value=true Namespace=aws:elasticbeanstalk:managedactions,OptionName=PreferredStartTime,Value=Sun:08:00 Namespace=aws:elasticbeanstalk:managedactions:platformupdate,OptionName=UpdateLevel,Value=minor
```
Managed updates need enhanced health: if the command is refused with basic health, keep enhanced health and only turn off its CloudWatch custom metrics (Configuration → Monitoring).

### 2.6 The environment's properties
The secrets of step 0.3 and the settings of steps 8 to 12. Setting one restarts the app; the others are kept. Start the command with a space so zsh doesn't save it in the history (with `setopt HIST_IGNORE_SPACE`):
```bash
 eb setenv <NAME>=<value> <NAME>=<value>
```
Elastic Beanstalk limits **all the properties together to 4,096 bytes**. Console: Configuration → **Updates, monitoring, and logging** → Environment properties.

### 2.7 What the zip configures
| File | What |
|---|---|
| `.ebextensions/01_logging.config` | The app's log in `eb logs` |
| `.ebextensions/02_php-settings.config` | `document_root: /public`, `memory_limit`, `display_errors: Off`, Composer's options; `zend.exception_ignore_args = On`, in `/etc/php.d/` (the `phpini` namespace doesn't take it) |
| `.ebextensions/03_php-uploads.config` | PHP's upload limits (step 10) |
| `.ebextensions/10_security-group.config` | The instance's port 80, open to CloudFront only (step 12) |
| `.ebextensions/20_database.config`, `24_update_database.sh` | The MySQL client (`mariadb1011`), the database's upgrades (A.5) |
| `.platform/httpd/conf.d/cloudfront.conf` | `CloudFront-Forwarded-Proto` turned into `X-Forwarded-Proto` (step 3.1) |
| `.platform/hooks/postdeploy/10_logrotate.sh` (and `confighooks`) | Apache's logs, kept 30 days (step 2.4) |

### 2.8 The instance: a terminal, the database, the checks
**A terminal on the instance, with Session Manager** (no SSH key, no port open). Once:
- on the Mac, the Session Manager plugin (step 0.1)
- the instance role, the Session Manager policy:
  ```bash
  aws iam attach-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-arn arn:aws:iam::aws:policy/AmazonSSMManagedInstanceCore
  ```

Then, signed in (`aws login`), the running instance's ID (it changes when the environment replaces its instance; also in `eb health`, or the folder name of `eb logs --all`):
```bash
aws ec2 describe-instances --filters "Name=tag:elasticbeanstalk:environment-name,Values=${EB_ENV}" "Name=instance-state-name,Values=running" --query "Reservations[].Instances[].InstanceId" --output text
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
Without `-e`, an interactive `mysql>` prompt; `\G` ends a query with one column per line (f.e. a client's redirect URIs: `SELECT client_id, name, redirect_uris, created_ip, created_on FROM oauth_client ORDER BY created_on DESC LIMIT 3\G`). The production data: read before changing anything, and a snapshot first for a change (A.2).

The site in maintenance (read only: the pages are shown, every change is refused with a `503`), `1`, or out of it, `0`:
```sql
UPDATE setting SET value = 1, updated_on = NOW() WHERE domain = 'env' AND `key` = 'is_under_maintenance';
```
This client doesn't check the server's certificate. To check it (a newer client does by default, and fails with `ERROR 2026 (HY000)` without it): AWS's CA bundle, `https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem`, given with `--ssl-ca=<file> --ssl-verify-server-cert`.

**The checks, on the instance:**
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
| `php -v` | PHP 8.4.x | Wrong platform: step 2.2 |
| `php -m` | `gettext`, `gd`, `pdo_mysql`, `mbstring` | Composer fails with `requires ext-…`: install the missing PHP extension with a `.ebextensions` file |
| `locale -a` | the 7 locales + `en_US` | Those languages' vote pages stay in English: a new instance image without them. Add its package, `glibc-langpack-<language>`, under `packages: yum:` in an `.ebextensions` file. From the Mac: `curl -s "https://www.smileagile.io/views/users/auth?lang=hi" \| grep -o "<html[^>]*>"` says `hi-IN` when the locale is there |
| `zend.exception_ignore_args` | `On`: the stack traces without the calls' arguments. Set by `.ebextensions/02_php-settings.config` (`/etc/php.d/zz-smileagile.ini`): the app's secrets are marked `#[\SensitiveParameter]`, but not every library's (f.e. `lcobucci/jwt`'s parser shows the login cookie) | `ls /etc/php.d/zz-smileagile.ini`: missing, the deploy didn't apply `.ebextensions`; present, PHP-FPM not restarted since (`sudo systemctl restart php-fpm`) |
| `/health` | The deployed version, `"Database is connected"` | Check `RDS_*` and the security group (step 1.3) |
| `composer --version` | Composer 2, Elastic Beanstalk's: it installs `vendor/` at each deploy (`composer_options` in `.ebextensions/02_php-settings.config`: `--no-dev --optimize-autoloader`), not our images' (pinned there) | An old one: a newer platform version (step 2.2); `composer diagnose` audits its own dependencies |
| Emails | A "Forgotten password" email arrives | Step 4 |

---

## 3. HTTPS and DNS

HTTPS is **required**: in production, the `token` cookie is `Secure`, so logging in only works over HTTPS.

### 3.1 CloudFront and its certificate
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

   Why it is safe: nothing is dynamic under this path; the release puts the CSS and JS in a folder per version (`/assets/css/<version>/...`, `/assets/js/<version>/...`), so a new release means new URLs and there is nothing to invalidate; the team pictures kept on the disk (`/assets/images/teams/`, before S3) have unique file names. The favicons carry a version in their name (`/assets/images/favicon-v2-*.png`, `favicon-v2.svg`): new icons, a new version (`v3`) and its references (`layout.html`, `manifest.json`, `assets/images/browserconfig.xml`, `McpServer\Controller`), nothing to invalidate. The other images keep their name: after replacing one, invalidate its path (`aws cloudfront create-invalidation --distribution-id <id> --paths "/assets/images/<file>"`), or browsers and CloudFront keep the old one for up to a week.

   The images' former addresses (`/images/…`, before 1.5) answer a `301` to `/assets/images/…` (`public/.htaccess`): the sharing images cached by the social platforms, the emails already sent. They go through the default behavior: not cached, a redirect each time, cheap at this traffic.

   Check it (the first request is a `Miss`, the next ones are a `Hit` with a growing `age`):
   ```bash
   curl -sI https://www.smileagile.io/assets/css/<version>/smileagile.min.css | grep -i -E "x-cache|^age:"
   ```
   The pages must never be a `Hit`: `curl -sI https://www.smileagile.io/health | grep -i x-cache`. `manifest.json`, `favicon.ico` and `robots.txt` are in the web root, not cached (tiny).
4. **Route 53** → hosted zone `smileagile.io`:
   - `www` → A and AAAA records, **Alias** to the CloudFront distribution
   - `smileagile.io` (apex) → the same aliases (the app redirects to `https://www.smileagile.io`, whatever the page: `Core\Middleware\Redirect`, before the sign-in check). CloudFront's viewer protocol policy changes the scheme only, never the host

The distribution is on CloudFront's **free plan**: its web ACL (the WAF, steps 8.4 and 10.2) is included, 5 behaviors at most, managed cache policies only.

The instance only answers CloudFront: its port 80 open to CloudFront only, and a secret header CloudFront sends (step 12). Otherwise anybody could call the instance directly, skipping CloudFront (and its HTTPS) and choosing the headers the app trusts.

### 3.2 The alternative: a load balancer
Load-balanced environment with an HTTPS listener (port 443) using the ACM certificate. Simpler, but ~$23/month more for the load balancer and its IPv4 addresses.

---

## 4. Emails: sending (SES)

The app sends its emails through **Amazon SES over SMTP** (`Core\Settings::setMailServer()`): `email-smtp.us-east-1.amazonaws.com`, port 587, STARTTLS, logged in with `SMTP_USERNAME` / `SMTP_PASSWORD`, from `no-reply@smileagile.io`. No `sendmail` on the instance is needed. The emails received at the domain: step 11. SES needs:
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

**SES marked the domain `FAILED`** (it happened, #954): after a DNS error (`DNS_SERVER_ERROR`) while rechecking the DKIM records, SES marks the domain and its MAIL FROM `FAILED`, and **stops checking**, even once the DNS is right again. Every email is then rejected: `554 Message rejected: Email address is not verified … no-reply@smileagile.io` in `/var/log/php-fpm/www-error.log` (the app's own log only says `Message could not be sent`). Check that the records are in DNS, then restart both checks:
```bash
dig +short CNAME <token>._domainkey.smileagile.io
dig +short MX no-reply.smileagile.io
aws ses verify-domain-dkim --domain smileagile.io --region us-east-1
aws ses set-identity-mail-from-domain --identity smileagile.io --mail-from-domain no-reply.smileagile.io --behavior-on-mx-failure UseDefaultValue --region us-east-1
```
The tokens come from the `get-email-identity` command above (`DkimAttributes.Tokens`); the statuses go `PENDING`, then `SUCCESS` within minutes. `UseDefaultValue`: if the MAIL FROM check fails again, SES sends from its own `amazonses.com` domain instead of rejecting every email.

---

## 5. The costs: what to watch

The daily cost by service, around $0.80 in total. Each Cost Explorer API call costs $0.01; the console view is free.
```bash
aws ce get-cost-and-usage --time-period Start=<YYYY-MM-DD>,End=<YYYY-MM-DD> --granularity DAILY --metrics UnblendedCost --group-by Type=DIMENSION,Key=SERVICE --output table
```

**Resources that cost money even when unused.** Each command lists them, delete what isn't needed:

| Resource | List | Cost if left |
|---|---|---|
| Databases: one, `smileagile-db`, Extended Support disabled | `aws rds describe-db-instances --query "DBInstances[].[DBInstanceIdentifier,EngineVersion,EngineLifecycleSupport,DBInstanceClass,MultiAZ]" --output table` | ~$15/month each, even stopped; ~$146 with Extended Support |
| Manual snapshots | Step 1.4 | per GB-month |
| Unassociated Elastic IPs | `aws ec2 describe-addresses --query "Addresses[?AssociationId==null].[PublicIp,AllocationId]" --output table` | ~$3.65/month each |
| NAT gateways | `aws ec2 describe-nat-gateways --filter Name=state,Values=available --query "NatGateways[].[NatGatewayId,VpcId]" --output table` | ~$33/month each |
| Load balancers | `aws elbv2 describe-load-balancers --query "LoadBalancers[].[LoadBalancerName,State.Code,DNSName]" --output table` | ~$16/month + IPs |
| CloudWatch log groups | `aws logs describe-log-groups --log-group-name-prefix /aws/ --query "logGroups[].[logGroupName,retentionInDays,storedBytes]" --output table` | per GB stored |

For the log groups you keep, set a retention:
```bash
aws logs put-retention-policy --log-group-name <log-group> --retention-in-days 7
```

**Old application versions** (zips in S3): Elastic Beanstalk console → Application versions → **Settings** → lifecycle policy: keep the last 5, delete the source bundle from S3.

**If the service stays online for a year or more:** a 1-year **Reserved Instance** for `db.t4g.micro` (no upfront) and a **Compute Savings Plan** for the EC2 instance save about 30%.

**Even cheaper, if you accept more maintenance:** MySQL on the EC2 instance instead of RDS (saves ~$14/month), but you then handle backups, upgrades and disk space yourself, and replacing the instance loses the data unless it's backed up. For a service with user accounts, RDS Single-AZ is the better trade-off.

---

## 6. The checks
After a change of this setup, or a recovery (part C):

| Check | Expected |
|---|---|
| `curl -s https://www.smileagile.io/health` | The deployed version, `"Database is connected"`, the database version, `"is_under_maintenance":false` |
| `curl -sI http://www.smileagile.io` | `301` to `https://www.smileagile.io/` |
| `curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' https://smileagile.io/views/teams` | `301 https://www.smileagile.io/views/teams`: one redirect, never to `http://` |
| Sign in with an existing account | Works: `PWD_PEPPER` and `JWT_SECRET` are right |
| A survey's vote page with `?lang=hi`, `?lang=de`, `?lang=te` | Translated (Hindi, German, Telugu) |
| A team's morale chart | Displayed |
| "Forgot password" | The email arrives (step 4) |
| `eb health` | Ok / green |
| The AI assistants (step 8.5), Google (step 9.4), the pictures (step 10.5) | Their own checks |
| The instance directly (step 12.1, the request with the forged headers) | No answer (`000`): only CloudFront reaches it |

---

## 7. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| `aws`/`eb`: `Unable to locate credentials`, expired token, or `LoginError ... refreshing a login session profile` | The `aws login` session ended | `aws login --region us-east-1` |
| `/oauth/authorize`: `403`, `server: CloudFront`, `x-cache: Error from cloudfront`, with `redirect_uri=http://localhost:<port>/…` (Claude Code, `agy`) | The WAF's `EC2MetaDataSSRF_QUERYARGUMENTS` (web ACL → **Sampled requests**, action `BLOCK`, column "Rule inside rule group") | Step 8.4: the rule on Count |
| `/oauth/authorize`: `500`, `Invalid key supplied` or `OAUTH_PRIVATE_KEY is not a valid RSA private key` in the logs | The private key's line breaks were lost on the way (systemd turns `\n` into `n`), or the value isn't a key | Step 8.2: store it base64-encoded on one line |
| `aws login`: `400 Bad Request` after the sign-in page, while the console session works | The IAM user lacks `SignInLocalDevelopmentAccess` (`signin:AuthorizeOAuth2Access`, `signin:CreateOAuth2Token`) | Step 0.1b: attach the AWS managed policy `SignInLocalDevelopmentAccess` to the user, then `aws login` again |
| `aws rds create-db-snapshot`: `AccessDenied ... is not authorized to perform: rds:CreateDBSnapshot` | The deploy user has no RDS permission, or the snapshot isn't named `smileagile-before-*` | Step 0.1b, 3: the inline policy `SmileagileSnapshotBeforeDeploy`, and a `smileagile-before-<version>` name |
| `eb deploy`: `NotAuthorizedError ... is not authorized to perform: s3:ListBucketMultipartUploads on resource "arn:aws:s3:::elasticbeanstalk-us-east-1-<account-id>"` | The release zip past the EB CLI's multipart threshold (about 8 MB since 1.11.0): its upload in parts, not allowed by the managed policy | Step 0.1b, 4: the inline policy `SmileagileEbMultipartUpload`; not the root user's credentials |
| `aws iam put-user-policy`: `MalformedPolicyDocument: Syntax errors in policy` | The policy's file name given without `file://`: the CLI sends the name as the policy | `--policy-document file://snapshot-policy.json` |
| `eb setenv` / `eb deploy`: `is not authorized to perform: cloudformation:GetTemplate` (or another CloudFormation, EC2, Auto Scaling action) | The deploy user only has a narrow Elastic Beanstalk policy: the changes go through the environment's CloudFormation stack, with the caller's permissions | Step 0.1b: attach `AdministratorAccess-AWSElasticBeanstalk` to the user |
| Deploy fails on `packages: yum:` (`.ebextensions/20_database.config`): no such package | The MySQL client's package has another name on a newer Amazon Linux (`mariadb1011` on 2023) | `dnf search mariadb` on the instance (step 2.8), then its name in the file |
| Composer fails: `requires ext-gettext` (or another `ext-*`) | PHP extension missing on the platform | Install it with a `.ebextensions` file, then redeploy |
| `/health`: HTTP 503, `Database is not connected` / `SQLSTATE[HY000] [2002]` | Wrong `RDS_HOSTNAME`, or security group | Step 2.6 and step 1.3 (source = instance security group) |
| `SQLSTATE[HY000] [1045] Access denied` | Wrong user/password, or a user with an authentication plugin the MySQL version no longer has (`SELECT user, host, plugin FROM mysql.user`) | Step 0.3; `ALTER USER … IDENTIFIED WITH caching_sha2_password BY …` |
| `SQLSTATE[08004] [1040] Too many connections` | `db.t4g.micro` allows few connections | Custom parameter group: raise `max_connections` (for example 150) |
| `aws ssm start-session`: `TargetNotConnected` | Instance role without the Session Manager policy | Step 2.8: `attach-role-policy`, then wait a few minutes |
| Login loops back to the login page | HTTP instead of HTTPS (`Secure` cookie), or `Host` header not forwarded | Step 3.1: HTTPS, origin request policy **AllViewerAndCloudFrontHeaders-2022-06** |
| Redirect loop (`Location` = the URL requested) | The origin doesn't get `X-Forwarded-Proto: https` (`Redirect 'http://…' to 'https://…'` in `logs/app-<date>.log`) | Origin request policy **AllViewerAndCloudFrontHeaders-2022-06** and `.platform/httpd/conf.d/cloudfront.conf` in the zip |
| Redirect loop (to `www.smileagile.io`) | CloudFront sends the origin host name, the app redirects to `www.smileagile.io` | Origin request policy forwarding the `Host` header (AllViewer family) |
| `Insecure use of middleware over HTTP denied by configuration` | Outside production (there, any other host is redirected first), plain HTTP with a host name not in `Env::getRelaxedHosts()` | For a new `*.elasticbeanstalk.com` name, add it to `getRelaxedHosts()` |
| Nobody can log in, "invalid password" | `PWD_PEPPER` changed | Put back its value (step 0.3) |
| A language's vote page stays in English | Its system locale missing | Step 2.8, the checks (`locale -a`) |
| No emails; `554 Message rejected: Email address is not verified` in `/var/log/php-fpm/www-error.log` | The SES identity `smileagile.io` is `FAILED` (f.e. after a DNS error, SES stops checking) | Step 4: restart the DKIM and MAIL FROM checks |
| No emails; `Could not authenticate` (`535`) in the same log | Wrong or missing `SMTP_USERNAME` / `SMTP_PASSWORD` | Step 0.3; new SES SMTP credentials if lost |
| No emails, only to some addresses | They're on the SES suppression list (earlier bounces or complaints) | `aws sesv2 list-suppressed-destinations --region us-east-1`; remove an address with `delete-suppressed-destination` |
| Uploaded team pictures disappear | Stored on the instance (`public/assets/images/teams`): no S3 bucket configured | Step 10: the bucket and its property; the pictures uploaded since go to S3 |
| Cost suddenly high | RDS Extended Support, a load balancer, a NAT gateway | Step 5 |

---

## 8. The MCP server
AI assistants (Claude Code, Cursor, claude.ai…) read the teams' data with the user's permissions (`mcp.md`, and the public page `/views/guest/documentation/MCP-StepByStep`). Same instance, same database, same CloudFront distribution.

### 8.1 What it needs
Two secrets (8.2), a CloudFront behavior (8.3), a WAF rule on Count (8.4). Its tables come with the database's upgrades.

### 8.2 The OAuth secrets
For the web connectors (claude.ai, ChatGPT…), the app is an OAuth server: it needs an RSA key to sign the access tokens, and a key to encrypt the codes and refresh tokens (`OAuth\Keys`). Without them, OAuth fails and the personal access tokens keep working.

Generate them, the private key **base64-encoded on one line**:
```bash
openssl genrsa 2048 2>/dev/null | base64 | tr -d '\n' > ~/smileagile-oauth-private-key.txt
openssl rand -base64 32 > ~/smileagile-oauth-encryption-key.txt
```
Why base64: Elastic Beanstalk hands the environment to php-fpm through systemd (`EnvironmentFile=/opt/elasticbeanstalk/deployment/env`), which treats `\` as an escape. A PEM stored with `\n` for its line breaks reaches PHP with plain `n` instead, and every `/oauth/authorize` fails with `500 Invalid key supplied` (#964). A base64 value has no backslash nor line break: it goes through unchanged (checked with `systemd-run --property EnvironmentFile=…`). A PEM stored with `\\n` (systemd turns it into `\n`, which the app turns into line breaks) keeps working too.
Set them (a leading space keeps the command out of the zsh history), then delete the files once they're in your password manager:
```bash
 eb setenv OAUTH_PRIVATE_KEY="$(cat ~/smileagile-oauth-private-key.txt)" OAUTH_ENCRYPTION_KEY="$(cat ~/smileagile-oauth-encryption-key.txt)"
```
- All the properties together have 4,096 bytes (step 2.6): the base64 private key takes about 2,300, the other secrets about 600.
- Changing a key logs every web connector out (its tokens can't be checked anymore): the users connect again from their AI assistant. The personal access tokens are not affected.

### 8.3 CloudFront: a behavior for `/mcp`
The default behavior (step 3.1) already fits `/oauth/*` and `/.well-known/*`: no cache, `Host`, cookies and query strings forwarded. But **CloudFront removes the `Authorization` header of `GET` and `HEAD` requests unless it's part of the cache key** (it keeps it for `POST` and `DELETE`). The MCP clients mostly `POST`, but a `GET /mcp` (a client opening a stream) would arrive without its token and get a `401`, which a client may take for a rejected token, instead of the `405` it understands. So `/mcp` gets its own behavior, with a cache policy that has `Authorization` in its cache key.

The distribution's CloudFront plan doesn't allow custom cache policies: use the AWS **managed** policy **`Amplify`** (`Managed-Amplify`). Its cache key has `Authorization`, `Host`, all the cookies and all the query strings (check it: CloudFront → Policies → Cache → Managed → Amplify).

**Behavior** (distribution → Behaviors → Create): path pattern `/mcp`, origin: the Elastic Beanstalk instance, viewer protocol: Redirect HTTP to HTTPS, allowed methods: **GET, HEAD, OPTIONS, PUT, POST, PATCH, DELETE**, cache policy: **`Amplify`**, origin request policy: **AllViewerAndCloudFrontHeaders-2022-06** (as the default behavior).

Why caching is not a concern: `Amplify` keeps a response 2 seconds by default, but CloudFront only caches `GET` and `HEAD`, never the MCP `POST` requests; the only cached answer is the `405` of a `GET /mcp`, for 2 seconds, and per token (it's in the cache key): two users never share a response.

With a plan that allows custom cache policies, a tighter equivalent: a cache policy with TTL minimum **0**, maximum **1**, default **0**, and only `Authorization` in the cache key (no query strings nor cookies).

### 8.4 The WAF: the redirect to a local AI assistant
The desktop AI assistants (Claude Code, Antigravity's `agy`) get the OAuth code on the user's machine: `redirect_uri=http://localhost:<port>/callback` or `http://127.0.0.1:<port>/callback`. The web ACL's **Core rule set** (`AWS-AWSManagedRulesCommonRuleSet`, step 10.2, 3) blocks such a URL in any query value: **`EC2MetaDataSSRF_QUERYARGUMENTS`** (the cloud metadata address, and with it `localhost` and the IP addresses). A `403` from CloudFront, before the instance: the assistant can't sign in.

In the web ACL → the rule group → its rules: `EC2MetaDataSSRF_QUERYARGUMENTS` → override to **Count** (it then only labels the requests). An exception for `/oauth/authorize` only isn't possible: the free plan's rules can't inspect the URI path.

Why it's safe: the app fetches a URL taken from a request in one place only, a client's metadata document (`OAuth\ClientMetadata`, `mcp.md`): https only, every address its host resolves to public (loopback, private, link-local such as `169.254.169.254` refused), pinned for the connection. The rule's siblings (`EC2MetaDataSSRF_BODY`, `_COOKIE`, `_URIPATH`) stay on Block.

| Check | Expected |
|---|---|
| `curl -s -o /dev/null -w '%{http_code}' 'https://www.smileagile.io/?x=http%3A%2F%2Flocalhost'` | `200`, not `403` |
| Claude Code: `/mcp` → smileagile → Re-authenticate | The consent page, then "Connected" |

### 8.5 Check
| Check | Expected |
|---|---|
| `curl -s https://www.smileagile.io/.well-known/oauth-protected-resource/mcp` | `"resource":"https://www.smileagile.io/mcp"` (`https`: `X-Forwarded-Proto` is right) |
| `curl -si -X POST https://www.smileagile.io/mcp` | `401`, `WWW-Authenticate: Bearer resource_metadata="https://www.smileagile.io/.well-known/oauth-protected-resource/mcp"` |
| `curl -si https://www.smileagile.io/mcp -H "Authorization: Bearer sa_<a token>"` | `405` (the server opens no stream), **not** `401`: the `GET` keeps its token (step 8.3) |
| Claude Code with a personal access token (`mcp.md`, Testing) | `List my SmileAgile teams` answers |
| claude.ai → Settings → Connectors → Add custom connector, `https://www.smileagile.io/mcp` | Login, consent page, then the tools; the access listed in My Profile as "Connected (OAuth)" |
| `GET /api/mcp/access-logs` as an ADMIN (`mcp.md`) | The reads of comments and the changes made by the AI assistants |

---

## 9. Social login: Google
Users sign up and sign in with their Google account (OpenID Connect, `SocialLogin\*`), besides email and password. The button appears on the sign in and sign up pages once the Google client is configured; without it, there is none. Apple and Microsoft follow the same pattern.

What the app does: authorization code with PKCE, `state` and `nonce` (a short-lived signed cookie, `social_login`), the ID token checked against Google's keys, then our own login cookie. It keeps no Google token. A user is identified by Google's `sub` (`user_identity` table), never by the email; an existing account is linked only when Google asserts the email is verified, and the user gets an email about it. A new account waits for an administrator's activation, as with a password, but a company's Google Workspace account and a sign-up from an AI assistant's connection, active at once (`Users\Activation`).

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

### 9.4 Check
| Check | Expected |
|---|---|
| `/views/users/auth` | A "Continue with Google" button |
| `curl -si https://www.smileagile.io/views/users/auth/google` | `302` to `accounts.google.com`, with `code_challenge_method=S256`, and a `Set-Cookie: social_login=…; secure; httponly; samesite=lax` |
| Continue with Google, a new personal Google account (Gmail) | The account workflow page ("waiting for the administrator"); the user in `/views/users`, inactive, its email validated |
| Activate it, Continue with Google again | Signed in, on My teams |
| My Profile → Connected accounts | Google connected; Disconnect refused if it's the only way to sign in |
| `curl -si https://www.smileagile.io/dev/oidc/jwks` | `404`: the fake provider only exists in DEV |

To turn it off: both properties removed (9.2, empty). The users who signed up with Google have no password: they set one with "Forgot password".

### 9.5 Troubleshooting
| Symptom | Cause | Fix |
|---|---|---|
| No Google button; a `404` on `/views/users/auth/google`, and in `logs/app-<date>.log`: `Social login: google sign in refused, not configured: GOOGLE_CLIENT_ID… empty` | `GOOGLE_CLIENT_ID` or `GOOGLE_CLIENT_SECRET` missing or blank | Step 9.2 |
| Google: `Error 400: redirect_uri_mismatch` | The redirect URI isn't registered exactly (`https`, `www`, no trailing slash) | Step 9.1, 3 |
| Google: "access blocked", or only some users can sign in | The app is still in "Testing" | Step 9.1, 2: Publish |
| Back on the sign in page with "The sign in with Google failed" | `logs/app-<date>.log`: `Social login (google, …)` says why: the token endpoint (wrong secret), the ID token (clock, keys), the state (an expired or replayed flow, cookies blocked) | Depends on the log line |
| Signed in, but the next page shows the login | The login cookie is `SameSite=strict`: the callback answers with a page that reloads from the site. Check that page isn't cached (CloudFront: CachingDisabled) | Step 9.3 |

---

## 10. Team pictures in S3
A team's picture is the vote page's sharing image (`og:image`): what a chat shows when the vote link is pasted. On the instance's disk (`public/assets/images/teams`), it would be lost at every deploy. In production, the pictures go to a private **S3 bucket**, served by **CloudFront** under `/media/*`; the instance only writes them, with its role (no keys). Without the bucket's property (step 10.4), the pictures stay on the disk, as in dev and UAT.

What the app does (`Teams\Picture`, `Teams\Pictures\*`): it checks a picture (1200×630 px at least, JPEG or PNG, 5 MB at most; never resized), names it after its content and its size (`media/teams/<hash>-<width>x<height>.jpg`: a new picture, a new address, nothing to invalidate), writes it with `Cache-Control: public, max-age=86400, immutable` (a day: a removed picture leaves CloudFront's cache within a day), and deletes the previous one. A picture is also deleted when its owner removes it (the team's settings, `DELETE /api/teams/<id>/picture`), with its team, or with its owner's account.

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

   In the web ACL → the rule group → its rules: both → override to **Count** (they then only label the requests). Another rule blocking an upload: the same (step 10.6).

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

### 10.5 Check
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

### 10.6 Troubleshooting
| Symptom | Cause | Fix |
|---|---|---|
| The upload fails: `403`, `server: CloudFront`, `x-cache: Error from cloudfront` | The WAF blocked the body: web ACL → **Sampled requests**, `POST /api/teams/<id>/picture`, action `BLOCK`, rule `SizeRestrictions_BODY` | Step 10.2, 3: the rule on Count |
| The same, the rule `CrossSiteScripting_BODY` | An image's binary content taken for an HTML or a script fragment | The same: that rule on Count |
| The same, another rule (f.e. `GenericLFI_BODY`, `GenericRFI_BODY`) | The same kind of false positive on an image's bytes | That rule on Count |
| The upload fails: `500`, `logs/app-<date>.log`: `AccessDenied` on `PutObject` | The instance's role can't write the bucket | Step 10.3 (the bucket's name, the `media/teams/*` prefix) |
| The picture's address `/media/teams/…` answers `403` | The bucket's policy doesn't let CloudFront read (Origin Access Control) | Step 10.2, 1: apply the policy CloudFront offers |
| The picture saved locally in production (its address `/assets/images/teams/…`) | `TEAM_PICTURES_BUCKET` not set | Step 10.4 |
| A removed or replaced picture's address still answers | CloudFront's cache: a day; a year for the pictures uploaded before 1.15.0 | Wait, or by hand: `aws cloudfront create-invalidation --distribution-id <id> --paths "/media/teams/<name>"` (1,000 paths a month free) |

---

## 11. The smileagile.io mailboxes: receiving (SES), sending as contact@ and support@
The app sends from `no-reply@smileagile.io` (SES, step 4). At the domain, **SES receives** the emails to `contact@`, `support@` and `security@smileagile.io` (the people's), `dmarc@`, `postmaster@` and `abuse@` (the technical ones, never shown), stores each one in a private **S3 bucket**, and a **Lambda forwards** it to the service's Gmail mailbox, `smileagile.io@gmail.com`. Gmail then **sends as** `contact@` and `support@smileagile.io`, new emails and answers, through the SES SMTP endpoint (step 11.5). Everything stays in AWS, in `us-east-1` (one of the regions where SES receives), for a few cents a month.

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
| `contact@` | The contact page, the terms, the privacy policy, the emails' footer | The feedback, the sponsors, the data rights' requests |
| `support@` | "Report an issue": the footer, the FAQ | The users' questions, the bug reports; the answers to the app's emails (their `Reply-To`) |
| `security@` | `/.well-known/security.txt`, the privacy policy's Security section | The vulnerability reports (RFC 2142's name for them): an answer within two weeks, as the policy says |
| `dmarc@` | Never | The DMARC reports (step 11.4) |
| `postmaster@` | Never | A domain receiving emails must accept it (RFC 5321): the mail servers' notices about delivery problems |
| `abuse@` | Never | The providers' complaints about the domain's emails (RFC 2142): one seen early protects SES's reputation, the app's emails with it |

**`no-reply@` is left out on purpose**: it only sends (the app's emails). The answers go to `support@`: the emails' `Reply-To` (`Core\Settings`, `mail.reply_to`). No `webmaster@`: the webmaster setting is `contact@`.

**First setup only**: once the rule set and its rule exist, the commands below fail (`AlreadyExists`); to add an address, see "Another address later" below. They need `${ACCOUNT_ID}` (set at the start of step 11, in the same shell): without it, the Lambda's ARN has no account (`InvalidLambdaFunction`).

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

| Name | Type | Value | Why |
|---|---|---|---|
| `smileagile.io` | `MX` | `10 inbound-smtp.us-east-1.amazonaws.com` | The domain's emails go to SES |
| `smileagile.io` | `TXT` | `"v=spf1 include:amazonses.com ~all"` | SPF of the domain: only SES sends as `@smileagile.io`; **in the same record** as Google's (below) |
| `_dmarc.smileagile.io` | `TXT` | `"v=DMARC1; p=none; rua=mailto:dmarc@smileagile.io"` | DMARC: observe first (`p=none`), the daily reports to `dmarc@` |
| `no-reply.smileagile.io` | `TXT` | `"v=spf1 include:amazonses.com ~all"` | SPF of the MAIL FROM domain (step 4) |

**The MX last**: until the rule set of step 11.3 is active, SES refuses the domain's emails (the senders get a bounce).

**The domain's `TXT` record holds two values**: Google's site verification (`google-site-verification=…`) and the SPF. Route 53 keeps every `TXT` value of a name in **one record**, one value per line: edit that record (not Create record, which refuses a second `TXT` on the name), a line per value. **One SPF value per name**: another sender is merged into the same line (f.e. `"v=spf1 include:amazonses.com include:_spf.google.com ~all"`), never two `v=spf1` lines (SPF then fails).

With the sending (step 4): the three Easy DKIM `CNAME` (`<token>._domainkey.smileagile.io`) and the MAIL FROM `MX` (`no-reply.smileagile.io`).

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
Gmail (the mailbox `smileagile.io@gmail.com`, where the emails land: step 11.2) sends as the domain's addresses through **SES's SMTP endpoint**, not its own servers: the emails are then signed by DKIM for `smileagile.io` and pass DMARC (step 11.4). Nothing to verify in SES per address: the identity is the whole domain `smileagile.io` (step 4), any `@smileagile.io` address can send.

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

SES is out of the sandbox (step 4): the emails reach any address. Its sending quota covers the app and these emails together.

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

**The app**: "Contact me" and "Report an issue" open an email to `contact@` and `support@smileagile.io`; an answer to one of its emails lands in Gmail, sent to `support@`.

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
| A user answering an app's email gets a bounce (`550`) | The answer goes to `no-reply@`, which only sends | The email without its `Reply-To` (`support@`): `Core\Settings`, `mail.reply_to` |
| In the bucket, not in Gmail; the Lambda's log: `MessageRejected: Email address is not verified` | `FORWARD_FROM` isn't under the `smileagile.io` identity, or the identity is `FAILED` | `FORWARD_FROM=forwarder@smileagile.io`; step 4 |
| The same, `AccessDeniedException` … `not authorized to perform 'ses:SendRawEmail'` | The role allows `ses:SendEmail` only: a raw message needs `ses:SendRawEmail` | Step 11.2: the role's policy again (`put-role-policy` replaces it), then replay the stored emails (step 11.6) |
| The same, `AccessDenied` on `GetObject` or `SendEmail` | The Lambda's role (11.2) | Its inline policy: the bucket's name, the `inbound/` prefix, the identity's ARN |
| The same, nothing in the Lambda's log | SES didn't invoke it: the rule's `LambdaAction`, or the Lambda's permission | Step 11.3, step 11.2 |
| Show original: `SPF: PERMERROR` (or `spf=permerror` at a recipient) | Two `v=spf1` values on `smileagile.io` (f.e. one added by Create record, one in the existing `TXT`) | Step 11.4: one `TXT` record, one `v=spf1` line, merged |
| The forwarded email in Gmail's spam | Gmail learning the new sender | Not spam, once: Gmail learns; or a filter on `forwarder@smileagile.io`, *Never send it to Spam* |
| Gmail's *Send mail as*: `Authentication failed` (`535`) | Not SES SMTP credentials (an AWS access key is not one), or the wrong region's endpoint | Step 11.5, *Once*, 1: new SMTP credentials, `email-smtp.us-east-1.amazonaws.com` |
| An email from `contact@` or `support@`: `dmarc=fail` at the recipient, or *via gmail.com* next to the sender | Sent from Gmail's own servers (the alias without its SMTP server), not through SES | Step 11.5, *Per address*: edit the address's info, the SES SMTP server |
| Compose: `support@` missing in From | Not added, or its confirmation not done | Step 11.5, *Per address* |
| An answer leaves from the Gmail address | *When replying to a message* left on the default address | Step 11.5, *Once*, 2 |

---

## 12. The instance reachable only through CloudFront
CloudFront talks to the instance over plain HTTP (step 3.1), and the app trusts the headers CloudFront sets: `Host` (`Core\Middleware\Redirect`), `X-Forwarded-Proto` (`.platform/httpd/conf.d/cloudfront.conf`), `X-Forwarded-For` (the last hop: the client's address, for the OAuth registration limit, `mcp.md`). A request made straight to the instance chooses them all. Two locks:
- **The security group:** port 80 open to CloudFront only (the AWS-managed prefix list `com.amazonaws.global.cloudfront.origin-facing`), set by `.ebextensions/10_security-group.config`, so an environment update doesn't undo it.
- **A secret header:** CloudFront sends `X-Origin-Verify: <secret>` to the instance, the app refuses a request without it (`403`, `Core\Middleware\OriginVerify`, the first middleware), in production. It holds if the security group is ever opened. The requests from the instance itself (the loopback) are let through: the deploy scripts. Without the secret (`ORIGIN_VERIFY_SECRET` missing or shorter than 32 characters), the site is in **maintenance**: the pages are read, every change gets a `503`, `/health` says `"maintenance_reason":"origin_secret_missing"`; it comes back alone once the variable is set (the maintenance setting is untouched).

Set again from scratch, the order matters: the header in CloudFront, then the variable, or the site stays in maintenance until they're set.

### 12.1 The security group, and the direct request
The environment's address (CloudFront's origin, also in `Env::getRelaxedHosts()`):
```bash
ORIGIN=Smileagile-prod-env.eba-afu9wgkr.us-east-1.elasticbeanstalk.com
```
The direct request, with forged headers: no answer (`000` after 10 seconds), the port is closed. A `200` would mean both locks are off: the request skipped CloudFront, and the app took its `Host`, its `X-Forwarded-Proto` and its `X-Forwarded-For`.
```bash
curl -s -o /dev/null -w '%{http_code}\n' --max-time 10 -H 'Host: www.smileagile.io' -H 'X-Forwarded-Proto: https' -H 'X-Forwarded-For: 160.79.104.1' http://$ORIGIN/health
```
The instance's security group's inbound rules, kept to compare after a change of the config file:
```bash
SG=$(aws ec2 describe-security-groups --filters "Name=group-name,Values=*AWSEBSecurityGroup*" --query "SecurityGroups[0].GroupId" --output text)
aws ec2 describe-security-groups --group-ids $SG --query "SecurityGroups[0].IpPermissions" --output json > ~/smileagile-sg-before.json
```
`.ebextensions/10_security-group.config` sets the group's inbound list: a rule there that isn't in the config file may be removed at the deploy. Add the ones to keep to the file.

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
Distribution → **Origins** → the Elastic Beanstalk origin → Edit → **Add custom header**: name `X-Origin-Verify`, value: the secret. Save, wait for the deployment (*Last modified* no longer *Deploying*). Set on the origin, it goes with every behavior using it (the default one, `/mcp`); `/media/*` uses the S3 bucket, not concerned.

### 12.4 The variable
```bash
 eb setenv ORIGIN_VERIFY_SECRET="$(cat ~/smileagile-origin-secret.txt)"
```
The security group comes with each deploy. Delete `~/smileagile-origin-secret.txt` once it's in your password manager.

### 12.5 Check
| Check | Expected |
|---|---|
| `curl -s https://www.smileagile.io/health` | `"is_under_maintenance":false`, `"maintenance_reason":null` |
| Log in, vote, the MCP connector (claude.ai or Claude Code) | Work: CloudFront sends the header |
| *The direct request* (12.1) | `000` after 10 seconds: the port is closed |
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

### 12.7 Troubleshooting
| Symptom | Cause | Fix |
|---|---|---|
| Every page `403` `Forbidden` (text, not the site's page) | CloudFront's header missing or different from `ORIGIN_VERIFY_SECRET` | 12.3: the header's name and value; or 12.6 to change both |
| The site in maintenance, `/health`: `"maintenance_reason":"origin_secret_missing"` | `ORIGIN_VERIFY_SECRET` not set, or shorter than 32 characters | 12.4 |
| CloudFront `504` (*the origin didn't respond*) | The security group refuses CloudFront: a wrong prefix list | 12.1: the prefix list's ID in `.ebextensions/10_security-group.config` |
| The deploy fails on the security group (`The maximum number of rules per security group has been reached`) | The prefix list's weight and the other rules over the quota | Fewer rules in the config file, or a higher quota (Service Quotas, *Inbound or outbound rules per security group*) |
| `eb ssh` times out after the deploy | Port 22 closed, and `eb ssh` didn't open it (an older EB CLI, or its rule refused by the rules quota) | Session Manager instead (step 2.8); or `eb ssh` with an up-to-date EB CLI. Not a rule in the config file (12.1) |

---

# Part C. Disaster recovery

The database lost or damaged: C.1, C.2. The environment lost: C.3. Then the checks: C.4. As an administrator: the deploy user can't restore a snapshot.

To stop the changes meanwhile, if the database still answers: the site in maintenance (read only), step 2.8.

### C.1 Restore the database
**Which backup.** The last day, to the minute: the automated backups (a point-in-time restore). Before that: a snapshot.
```bash
aws rds describe-db-instances --db-instance-identifier smileagile-db --query "DBInstances[0].[DBInstanceStatus,LatestRestorableTime]" --output table
```
```bash
aws rds describe-db-snapshots --query "reverse(sort_by(DBSnapshots,&SnapshotCreateTime))[].[DBSnapshotIdentifier,SnapshotCreateTime,EngineVersion,AllocatedStorage,SnapshotType,VpcId]" --output table
```
The instance deleted: its backups may be kept, `aws rds describe-db-instance-automated-backups` (console: RDS → Automated backups → **Retained**).

**A restore always creates a new instance**: `smileagile-db` if it no longer exists, else another name (f.e. `smileagile-db-2`; the names in steps 0.1b, 3 and A.2 to change too). Its security group: step 1.3.

From a snapshot:
```bash
aws rds restore-db-instance-from-db-snapshot --db-instance-identifier <new-instance> --db-snapshot-identifier <snapshot-id> --db-instance-class db.t4g.micro --no-multi-az --storage-type gp3 --allocated-storage 20 --no-publicly-accessible --vpc-security-group-ids <smileagile-db-sg-id> --deletion-protection --auto-minor-version-upgrade --copy-tags-to-snapshot --engine-lifecycle-support open-source-rds-extended-support-disabled --tags Key=project,Value=smileagile
```
Or to a point in time (`--restore-time <2026-01-31T10:00:00Z>` instead of `--use-latest-restorable-time`: just before the mistake):
```bash
aws rds restore-db-instance-to-point-in-time --source-db-instance-identifier smileagile-db --target-db-instance-identifier <new-instance> --use-latest-restorable-time --db-instance-class db.t4g.micro --no-multi-az --storage-type gp3 --no-publicly-accessible --vpc-security-group-ids <smileagile-db-sg-id> --deletion-protection --auto-minor-version-upgrade --copy-tags-to-snapshot --engine-lifecycle-support open-source-rds-extended-support-disabled --tags Key=project,Value=smileagile
```
- **`--engine-lifecycle-support …-disabled`**: without it, a restore enrolls the instance in RDS Extended Support, billed (~$146/month) once its version is past the standard support. In the console: **uncheck RDS Extended Support**
- **`--allocated-storage 20`**: gp3's minimum; required if the snapshot is smaller (`Invalid storage size for engine name mysql and storage type gp3`)
- Not in the environment's VPC: `--db-subnet-group-name <subnet-group>` too

```bash
aws rds wait db-instance-available --db-instance-identifier <new-instance>
```
Then its settings (step 1.1's command) and its backups (step 1.4). The users and the passwords are the backup's; the master password lost: `aws rds modify-db-instance --db-instance-identifier <new-instance> --master-user-password '<new-password>' --apply-immediately`.

### C.2 Connect the app to it
The endpoint of step 1.1's command becomes `RDS_HOSTNAME`:
```bash
 eb setenv RDS_HOSTNAME=<endpoint>
```
Check the data from the instance (step 2.8):
```bash
MYSQL_PWD="$(cfg RDS_PASSWORD)" mysql -h "$(cfg RDS_HOSTNAME)" -P "$(cfg RDS_PORT)" -u "$(cfg RDS_USERNAME)" team_happiness -e "SELECT * FROM setting WHERE domain = 'database'; SELECT COUNT(*) FROM user; SELECT COUNT(*) FROM vote;"
```
A backup older than the deployed version has an older `database.version`: deploy again (A.5), the pending upgrades are applied.

### C.3 Rebuild the environment
**Terminated less than six weeks ago:** it can be restored, its address with it; its instance's security group is new, allow it on the database (step 1.3).
```bash
aws elasticbeanstalk describe-environments --include-deleted --query "Environments[].[EnvironmentName,EnvironmentId,Status,DateUpdated]" --output table
```
```bash
eb restore <environment-id>
```

**Otherwise, a new one** (also for another Amazon Linux version, next to the current one):
```bash
eb create <new-environment> --single --instance_type t4g.micro --platform "PHP 8.4 running on 64bit Amazon Linux 2023"
```
1. **Its settings**: steps 2.3 to 2.5, then its properties (steps 0.3, 2.6; from your password manager if the old one is gone)
2. **The database**: its instance's security group is new, allow it (step 1.3)
3. **Its address** is new: in `Core\Env::getRelaxedHosts()`, and as CloudFront's origin (step 3.1), with the `X-Origin-Verify` header (step 12.3). The current environment still there: `eb swap <new-environment> --destination_name "${EB_ENV}"` exchanges their addresses instead, nothing to change
4. **Its name**: `EB_ENV` in this shell and at the top of this guide, `.elasticbeanstalk/config.yml` (`eb use <new-environment>`)
5. **The version**: A.5. The first deploy may fail before the properties are set: set them, deploy again

The instance's role (`aws-elasticbeanstalk-ec2-role`: Session Manager, the pictures) and the rest (CloudFront, S3, SES) don't depend on the environment.

### C.4 Check, then clean up
All of step 6. Then, a few days later, what was replaced:
```bash
aws rds modify-db-instance --db-instance-identifier <old-instance> --no-deletion-protection --apply-immediately
```
```bash
aws rds delete-db-instance --db-instance-identifier <old-instance> --final-db-snapshot-identifier <old-instance>-final
```
```bash
eb terminate <old-environment>
```
