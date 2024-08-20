# Development installation
:smiling_imp: Dev only!! :smiling_imp:

## Pre-requisites:
- Git repo is cloned:`gh repo clone wloche/team_happiness_service`
- docker is working / Docker Desktop
  - [Docker Desktop overview](https://docs.docker.com/desktop/)
  - [Install Docker Compose](https://docs.docker.com/compose/install/)

## Create the docker image
```shell script
cd ~/team_happiness_service
make dev_image
```

## Spin up the environment
```shell script
cd ~/team_happiness_service
APP_ROOT=$(dirname `pwd`) make dev
```

## Shell to apache-php
```shell script
cd ~/team_happiness_service
APP_ROOT=$(dirname `pwd`) make dev_shell
```

## Stop + remove containers
`Ctrl` - C :)

## Dev tools

Within the web dev container:
```shell script
cd ~/team_happiness_service
make dev_shell
```

### Tests
```shell
root@fac3eec00d3a:/var/www/src# composer test
```

Expected result:
```shell
> mkdir -p ./logs/coverages; XDEBUG_MODE=coverage ./vendor/bin/phpunit
PHPUnit 10.5.29 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.10
Configuration: /var/www/src/phpunit.xml

SSSSSSS........................................................  63 / 277 ( 22%)
............................................................... 126 / 277 ( 45%)
............................................................... 189 / 277 ( 68%)
............................................................... 252 / 277 ( 90%)
.........................                                       277 / 277 (100%)

Time: 00:17.076, Memory: 16.00 MB

OK, but some tests were skipped!
Tests: 277, Assertions: 1067, Skipped: 7.
```

### Cloc
```shell
root@19af8b5bfc22:/var/www/src# composer cloc
> ./scripts/source/cloc.sh
root@19af8b5bfc22:/var/www/src# ls -lrt
total 2436
...
-rw-r--r--  1 root root    1432 Feb 15 18:08 cloc.json
root@19af8b5bfc22:/var/www/src# cat cloc.json 
```

Extract of generated `cloc.json`:
```json
{"header" : {
  "cloc_url"           : "github.com/AlDanial/cloc",
  "cloc_version"       : "1.96",
  "elapsed_seconds"    : 0.420353174209595,
  "n_files"            : 347,
  "n_lines"            : 81280,
  "files_per_second"   : 825.496323781726,
  "lines_per_second"   : 193361.213824146},
  "CSS" :{
    "nFiles": 8,
    "blank": 1387,
    "comment": 60,
    "code": 16397},
  "PHP" :{
    "nFiles": 182,
    "blank": 3247,
    "comment": 9772,
    "code": 13476},
  "JavaScript" :{
    "nFiles": 30,
    "blank": 2992,
    "comment": 2630,
    "code": 11589},
  "PO File" :{
    "nFiles": 7,
    "blank": 1678,
    "comment": 2135,
    "code": 4043},
  "HTML" :{
    "nFiles": 42,
    "blank": 423,
    "comment": 55,
    "code": 3978},
  "SQL" :{
    "nFiles": 28,
    "blank": 110,
    "comment": 9,
    "code": 787},
  "SCSS" :{
    "nFiles": 5,
    "blank": 94,
    "comment": 46,
    "code": 430},
  "Sass" :{
    "nFiles": 2,
    "blank": 13,
    "comment": 14,
    "code": 147},
  "SUM": {
    "blank": 10323,
    "comment": 14863,
    "code": 56094,
    "nFiles": 347}
}
```

## Tests Coverage
```shell
> ./scripts/source/coverage.sh# composer coverage
Erasing any previous reports and logs
PHPUnit in action!
PHPUnit 10.5.29 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.10
Configuration: /var/www/src/phpunit.xml

SSSSSSS........................................................  63 / 277 ( 22%)
............................................................... 126 / 277 ( 45%)
............................................................... 189 / 277 ( 68%)
............................................................... 252 / 277 ( 90%)
.........................                                       277 / 277 (100%)

Time: 00:18.109, Memory: 16.00 MB

OK, but some tests were skipped!
Tests: 277, Assertions: 1067, Skipped: 7.
Generating the doc
/var/www/src/scripts/source
Processing coverage (1/271) from /var/www/src/logs/coverages/coverage-Tests_IntegrationTests_CleanupTest_getTeam-1724111473.8177.json
Processing coverage (1/271) from IntegrationTests_CleanupTest_getTeam-1724111473.8177
Processing coverage (2/271) from /var/www/src/logs/coverages/coverage-Tests_IntegrationTests_HealthTest_getHealth-1724111474.0394.json
...
Processing coverage (270/271) from UnitTests_VersionsTest_validVersionFromString-1724111491.7852
Processing coverage (271/271) from /var/www/src/logs/coverages/coverage-Tests_UnitTests_VersionsTest_validVersionFromString-1724111491.789.json
Processing coverage (271/271) from UnitTests_VersionsTest_validVersionFromString-1724111491.789
Generating final report...
Report generated successfully
Check out ~/docs/coverage-report
```

Result web page can be found at `~/team_happiness_service/docs/coverage-report/index.html`
![Tests coverage as of 1.0.0](public/images/documentation/code-coverage-1.0.0.png)

## Generating the emails templates
```shell
root@15e28dc69410:/var/www/src# composer emails
> ./src/templates/emails/mjml/mjml.sh
```

> Generates `.html` files into `src/templates/emails`, based on `.mjml` files in `src/templates/emails/mjml`.

## Generating the .POT files
```shell
root@0a5792ec1f2c:/var/www/src# composer i18n
> ./scripts/source/i18n.sh
Erasing any previous cache
Generating PHP files based from TWIG templates
> vote.html
> vote-og.html
> users.sub-auth.html
[../..]
> changelog-og.html
Generating .pot file based on TWIG templates files
Generating vote.pot only
Generating .pot file based on ViewsController.php files
```

> Generates `.pot` files into `src/locale`. Then use your best `.po` editor to add translations.

## Generating the CSS files
```shell
cd scripts/mybulma; 
# Install dependencies
npm install
# Generates CSS and .MIN.CSS
npm run css-build; npm run min-css-build
```

```shell
Rendering Complete, saving .css file...
Wrote CSS to ~/public/css/smileagile-light.css
Rendering Complete, saving .css file...
Wrote CSS to ~/public/css/smileagile-dark.css

Rendering Complete, saving .css file...
Wrote CSS to ~/public/css/smileagile-light.min.css
Rendering Complete, saving .css file...
Wrote CSS to ~/public/css/smileagile-dark.min.css
```

### Troubleshooting
Got this error message?
```shell
npm update
▐ ╢░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░╟
WARN engine node-sass@7.0.1: wanted: {"node":">=12"} (current: {"node":"8.10.0","npm":"3.5.2"})
npm ERR! Linux 5.4.0-124-generic
npm ERR! argv "/usr/bin/node" "/usr/bin/npm" "update"
npm ERR! node v8.10.0
npm ERR! npm  v3.5.2
npm ERR! code EMISSINGARG
```

You are using an outdated version of node, check this out [Installation instructions](https://github.com/nodesource/distributions#installation-instructions), f.e.:
```shell
# https://github.com/nodesource/distributions#installation-instructions Installation instructions
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs
```

## PHP Documentation
> `composer doc` or `./scripts/source/phpdoc.sh`:
```shell
phpDocumentor v3.3.1-rc@05fc413

Parsing files

   1/146 [>---------------------------]   0%
  15/146 [==>-------------------------]  10%
  30/146 [=====>----------------------]  20%
 [../..]
 132/146 [=========================>--]  90%
 146/146 [============================] 100%
Applying transformations (can take a while)

  1/21 [=>--------------------------]   4%
  2/21 [==>-------------------------]   9%
  3/21 [====>-----------------------]  14%
 [../..]
 19/21 [=========================>--]  90%
 21/21 [============================] 100%
All done in 1 minute 2 seconds!
```

> Watch out the Class Diagram!
![phpdoc](public/images/documentation/code-phpdoc.png)

### Errors
> In case `docker` is not installed:
```shell
composer doc
> ./scripts/source/phpdoc.sh
FATAL ERROR: docker could not be found (status 0)
Script ./scripts/source/phpdoc.sh handling the doc event returned with error code 1
```

> When you run it from a `docker` container:
```shell
root@0a5792ec1f2c:/var/www/src# composer doc
> ./scripts/source/phpdoc.sh
FATAL ERROR: Run this command within your host './scripts/source/phpdoc.sh' instead of this container. (status 0)
Script ./scripts/source/phpdoc.sh handling the doc event returned with error code 1
```

# Building the app

## Pre-requisites
- Git repo is cloned:`gh repo clone wloche/team_happiness_service`
- docker is working / Docker Desktop
    - [Docker Desktop overview](https://docs.docker.com/desktop/)
    - [Install Docker Compose](https://docs.docker.com/compose/install/)
- you created a git token, amd exposed it in `~/.docker-build.env`, a file containing `GITHUB_TOKEN=ghp_****`
  - [New personal access token (classic)](https://github.com/settings/tokens/new), check `repo`: "Full control of private repositories"

## One single command!
```shell
cd ~/team_happiness_service
make build
```

Build a specific tag?
```shell
make -- -t v0.61.0
```

Build a specific flavor?
```shell
make build -- -f uat
```

> Check out `~/happy_zips` folder, it contains `team_happiness-Major.minor.patch.zip`.

## Cleaning!
For building, 2 images have been created:
```shell
% docker images
REPOSITORY                  TAG       IMAGE ID       CREATED             SIZE
smileagile/build            7.4       650d34f8d610   About an hour ago   1.05GB
smileagile/php-7.4-apache   7.4       22a0d5d5e982   About an hour ago   584MB
```

To remove them:
```shell
cd ~/team_happiness_service
make clean
```

# Testing the app
```shell
cd ~/team_happiness_service
make build
make uat_image
make uat
```

```shell
make uat_shell
root@2dee0858d927:/var/www/src# composer test
> XDEBUG_MODE=coverage ./vendor/bin/phpunit
PHPUnit 7.5.0 by Sebastian Bergmann and contributors.

SSSSS..........................................................  63 / 156 ( 40%)
............................................................... 126 / 156 ( 80%)
..............................                                  156 / 156 (100%)

Time: 4.67 seconds, Memory: 12.00 MB

OK, but incomplete, skipped, or risky tests!
Tests: 156, Assertions: 569, Skipped: 5.
```

## HowTo... Git

### Update a tag
https://www.toolsqa.com/git/git-delete-tag/
```shell
git tag -f v0.56.0 26c9ef5
git push --force origin v0.56.0
```

# Cleanup Docker images and containers
Source: [How To Remove Docker Images, Containers, and Volumes](https://www.digitalocean.com/community/tutorials/how-to-remove-docker-images-containers-and-volumes)
- `docker system prune -a`
- `docker images -a |  grep "smile"`
- `docker rmi $(docker images -a -q)`
- `docker ps -a | grep "smile" | awk '{print $1}' | xargs docker rm`

# Troubleshooting
When browsing to http://localhost:8080/health, you should have this output:
```json
{
   "app":{
      "name":"Smile Agile",
      "version":"0.68.0",
      "message":"Application is running, v0.68.0",
      "success":true
   },
   "database":{
      "message":"Database is connected",
      "version":"13",
      "success":true
   },
   "environment":{
      "type":"DEV",
      "up_time":"23:28:44 up  3:44,  0 users,  load average: 0,00, 0,00, 0,00",
      "is_under_maintenance":false
   }
}
```
But what if...

## Got the error `//ERROR// Run composer update!`
Docker compose is up but the message `//ERROR// Run composer update!` pops up!
The `php_error.log` has these errors:
```shell
[30-Nov-2022 17:14:56 America/New_York] PHP Warning:  require(/var/www/src/public/../vendor/autoload.php): failed to open stream: No such file or directory in /var/www/src/public/index.php on line 12
[30-Nov-2022 17:14:56 America/New_York] PHP Fatal error:  require(): Failed opening required '/var/www/src/public/../vendor/autoload.php' (include_path='.:/usr/local/lib/php') in /var/www/src/public/index.php 
```

You haven't run `composer update` yet.
```shell
# In your host
APP_ROOT="${HOME}/PhpstormProjects" make dev_shell
# In the dev container
composer update
```

The folder `vendor` has been created and a message confirms it went well: `Generating autoload files`.

## Got the error `//ERROR// Run composer update!`
Are you running a local/dev environment?
- If so, update the configuration accordingly: file `src/classes/Core/Env.php`:
```php
    /** @var string _DEV, _UAT, _PROD */
    private const DEPLOYED_ENV = self::_DEV;
```
- If not, make sure you set the `JWT_SECRET` environment variable

## Got `DI\\NotFoundException: Internal Server Error`
```json
{
  "error":"DI\\NotFoundException: Internal Server Error",
  "backtrace":[],
  "file":"/var/www/src/vendor/php-di/php-di/src/Container.php",
  "line":136,
  "message":"No entry or class found for 'db'"
}
```
The `php_error.log` has these errors:
```shell
[30-Nov-2022 18:13:25 America/New_York] PHP Warning:  SQLSTATE[HY000] [1045] Access denied for user 'thUser'@'172.18.0.3' (using password: YES) in /var/www/src/src/classes/Health/Controller.php on line 121
[30-Nov-2022 18:13:25 America/New_York] PHP Warning:  DI\NotFoundException: Internal Server Error.DI\NotFoundException: No entry or class found for 'db' in /var/www/src/src/classes/Core/Error.php on line 74
```

Solution:
```shell
# In your host
APP_ROOT="${HOME}/PhpstormProjects" make dev_shell
# In the dev container
mysql --host=smileagile-db-dev -pmegaDbPass < /var/www/src/scripts/database/database.sql
```

## Got `PDOException: SQLSTATE[08004] [1040] Too many connections`
```shell
make dev_db_shell
echo "max_connections=500" >> /etc/mysql/mariadb.cnf
```

Quick check:
```shell
cat /etc/mysql/mariadb.cnf
```

## Cannot log in
```shell
# In your host
APP_ROOT="${HOME}/PhpstormProjects" make dev_shell
# In the dev container
PASSWORD='###'
curl --location --request PATCH 'http://localhost/api/users/1/password' \
--header 'Accept: application/json' \
--header 'Content-Type: application/json' \
--data-raw '[
    { "op": "replace", "path": "/", "value": "'"$PASSWORD"'" }
]'
```

# AWS CloudShell
https://us-east-1.console.aws.amazon.com/cloudshell/home

Use case: you put the service under maintenance...

## Initiate eb and SSH
```shell
eb init
```
Select a default region:
```text
1) us-east-1 : US East (N. Virginia)
...
25) ap-northeast-3 : Asia Pacific (Osaka)
(default is 3): 1

Select an application to use
1) smileagile-prod
4) [ Create new Application ]
(default is 4): 1
```

```shell
eb ssh
```

```text
Select an instance to ssh into
1) i-****************
2) i-****************
(default is 1): 1

ERROR: This environment is not set up for SSH. Use "eb ssh --setup" to set up SSH for the environment.
```

If you have this error, then enter the setup. AWS did some nagic, ~30s service interuption
```shell
eb ssh --setup
```

## SSH Connect to your instance

```shell
eb ssh
```

```text
Select an instance to ssh into
1) i-****************
2) i-****************
(default is 1): 1
```
```shell
export RDS_USERNAME=`/opt/elasticbeanstalk/bin/get-config environment -k RDS_USERNAME`
export RDS_DB_NAME=`/opt/elasticbeanstalk/bin/get-config environment -k RDS_DB_NAME`
export RDS_HOSTNAME=`/opt/elasticbeanstalk/bin/get-config environment -k RDS_HOSTNAME`
export RDS_PASSWORD=`/opt/elasticbeanstalk/bin/get-config environment -k RDS_PASSWORD`

/usr/bin/mysql \
    -u $RDS_USERNAME \
    -p$RDS_PASSWORD \
    -h $RDS_HOSTNAME \
    $RDS_DB_NAME
```

```sql
select * from team_happiness.setting;
```
```shell
+------------+----------+----------------------+-------+---------------------+---------------------+
| setting_id | domain   | key                  | value | created_on          | updated_on          |
+------------+----------+----------------------+-------+---------------------+---------------------+
|          1 | database | version              | 13    | 2022-05-20 21:15:05 | 2022-10-25 20:29:36 |
|          2 | env      | is_under_maintenance | 0     | 2022-05-20 21:15:05 | 2024-08-05 22:42:33 |
+------------+----------+----------------------+-------+---------------------+---------------------+
2 rows in set (0.00 sec)
```

```sql
update setting set value = 0, updated_on = CURRENT_TIME
       where domain = 'env' and `key` = 'is_under_maintenance';
commit;
```
