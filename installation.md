# Development installation
:smiling_imp: Dev only!! :smiling_imp:

## Pre-requisites:
- Git repo is cloned:`gh repo clone wloche/team_happiness_service`
- docker is working / Docker Desktop
  - [Docker Desktop overview](https://docs.docker.com/desktop/)
  - [Install Docker Compose](https://docs.docker.com/compose/install/)

## Create the docker image
```shell script
make dev_image
```

## Spin up the environment
```shell script
make dev
```

## Shell to apache-php
```shell script
make dev_shell
```

## Stop + remove containers
`Ctrl` - C :)

## Dev tools

Within the web dev container:
```shell script
make dev_shell
```

### Tests
```shell
root@35d54aa167fb:/var/www/src# composer test
```

Expected result:
```shell
PHPUnit 13.3.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.4.25
Configuration: /var/www/src/phpunit.xml

SSSSSSS........................................................  63 / 305 ( 20%)
............................................................... 126 / 305 ( 41%)
............................................................... 189 / 305 ( 61%)
............................................................... 252 / 305 ( 82%)
.....................................................           305 / 305 (100%)

Time: 00:11.656, Memory: 32.00 MB

OK, but some tests were skipped!
Tests: 305, Assertions: 1099, Skipped: 7.
```

### Static analysis (PHPStan)
```shell
root@35d54aa167fb:/var/www/src# composer phpstan
```
Level 6 (`phpstan.neon`): the declared types checked, not yet the arrays' value types nor the generics. Today's errors
are in `phpstan-baseline.neon`: only a new one fails, also in CI. Once errors are fixed (the typing tickets), the
baseline is regenerated with `composer phpstan-baseline`, and its diff reviewed: it should only shrink.

Both scripts first delete PHPStan's cache of the folder listings: with Docker Desktop's file sharing, the container
doesn't see a folder's modification time change, so a file added or removed would go unseen.

### The tests in CI
GitHub Actions runs them, then PHPStan, on every pull request and on `master` (`.github/workflows/tests.yml`): the dev images built,
then `scripts/docker/docker-compose-ci.yml`, a stack thrown away after the run (no port, no volume) that readies the
checkout (`logs/` writable, the skills' zips, `composer install`) and creates the database from `database.sql`, the
demo data included. The pull request shows the result before its merge.
- **Nothing secret**: the database's root password is drawn for the run, the app's is `database.sql`'s dev one. `Env.php`
  switched to dev mode in the runner only
- **A flaky test**: Actions → *Tests* → *Run workflow*, `runs`: the suite that many times in a row on one database
- **The images**: built as `make dev_image` by `docker buildx bake` (`scripts/docker/docker-bake.hcl`), their layers in
  GitHub Actions' cache (one scope per image; 10 GB per repository, an entry unused for 7 days evicted): only what changed
  is rebuilt, a new `php:8.4-apache` included. From scratch once a month (the 1st, on `master`) and by hand (*Run
  workflow*, `no_cache`), so the system packages don't stay frozen
- **Locally**, beside the dev stack, on a clean checkout (f.e. `git worktree add /tmp/ci HEAD`, its `Env.php` in dev mode):
  ```shell
  cd scripts/docker
  export ROOT_DIR=/tmp/ci MYSQL_ROOT_PASSWORD=any
  docker compose -p smileagile-ci -f docker-compose-ci.yml up -d --wait
  docker compose -p smileagile-ci -f docker-compose-ci.yml exec -w /var/www/src smileagile-web-ci ./vendor/bin/phpunit --no-coverage
  docker compose -p smileagile-ci -f docker-compose-ci.yml down -v
  ```
- **The minutes**: a private repository, GitHub Free's allowance ($12 a month, ~2,000 minutes on Linux); without a payment
  method, the runs stop when it's used up

### Cloc
```shell
root@35d54aa167fb:/var/www/src# composer cloc
root@35d54aa167fb:/var/www/src# ls -lrt ./docs/cloc.json 
-rw-r--r-- 1 root root 1730 Sep 24 02:13 ./docs/cloc.json
root@35d54aa167fb:/var/www/src# cat docs/cloc.json 
```

Extract of generated `docs/cloc.json`:
```json
{
  "header" : {
    "cloc_url"           : "github.com/AlDanial/cloc",
    "cloc_version"       : "2.04",
    "elapsed_seconds"    : 0.52787184715271,
    "n_files"            : 354,
    "n_lines"            : 82663,
    "files_per_second"   : 670.617313481372,
    "lines_per_second"   : 156596.720294663
  },
  "CSS" :{
    "nFiles": 8,
    "blank": 1387,
    "comment": 60,
    "code": 16397
  },
  "PHP" :
  {
    "nFiles": 182,
    "blank": 3250,
    "comment": 9646,
    "code": 13549
  },
  "JavaScript" :
  {
    "nFiles": 30,
    "blank": 2992,
    "comment": 2630,
    "code": 11589},
  "PO File" :
  {
    "nFiles": 7,
    "blank": 1678,
    "comment": 2135,
    "code": 4043
  }
}
```

## Tests Coverage
```shell
root@35d54aa167fb:/var/www/src# composer coverage
Erasing any previous reports and logs
PHPUnit in action!
PHPUnit 13.3.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.4.25
Configuration: /var/www/src/phpunit.xml

SSSSSSS........................................................  63 / 277 ( 22%)
............................................................... 126 / 277 ( 45%)
............................................................... 189 / 277 ( 68%)
............................................................... 252 / 277 ( 90%)
.........................                                       277 / 277 (100%)

Time: 00:11.123, Memory: 32.00 MB

OK, but some tests were skipped!
Tests: 277, Assertions: 1067, Skipped: 7.
Generating the doc
/var/www/src/scripts/source
Processing coverage (1/271) from /var/www/src/logs/coverages/coverage-Tests_IntegrationTests_CleanupTest_getTeam-1790216076.0551.json
Processing coverage (1/271) from IntegrationTests_CleanupTest_getTeam-1790216076.0551
Processing coverage (2/271) from /var/www/src/logs/coverages/coverage-Tests_IntegrationTests_HealthTest_getHealth-1790216076.1729.json
...
Processing coverage (270/271) from UnitTests_VersionsTest_validVersionFromString with data set #8-1790216087.056
Processing coverage (271/271) from /var/www/src/logs/coverages/coverage-Tests_UnitTests_VersionsTest_validVersionFromString with data set #9-1790216087.0648.json
Processing coverage (271/271) from UnitTests_VersionsTest_validVersionFromString with data set #9-1790216087.0648
Generating final report...
Report generated successfully
Check out ~/docs/coverage-report
```

Result web page can be found at `~/team_happiness_service/docs/coverage-report/index.html`
![Tests coverage as of 0.58.0](public/assets/images/documentation/code-coverage-0.58.0.png)

## Testing the MCP server
See [mcp.md](mcp.md): how to connect Claude Code or the MCP Inspector to the dev environment.

## The API's OpenAPI description
Generated from the code (`ApiDocs\Spec`): an attribute on each API route's controller method (`#[OA\Get(...)]`), the
schemas on the entities. `OpenApiTest` fails on a route not described, a description without a route, a server-only
route not tagged so, or a description that isn't valid OpenAPI 3.1.

- The dev stack serves the full one, generated at each request: <http://localhost:8080/openapi.yaml> (or `.json`), the
  server-only routes too; the reference page: <http://localhost:8080/views/guest/documentation/API>
- The release builds the public one (`release.sh`, before `composer install --no-dev`: swagger-php is a dev
  dependency), `public/openapi.yaml` and `.json`, without the server-only routes:
  `php scripts/source/openapi.php <folder> [server URL]`

### In an API client (Postman...)
1. Import `http://localhost:8080/openapi.yaml` by its address (Postman: Import, the URL; "OpenAPI 3.1 Specification
   with a Postman Collection" keeps the collection linked to it): its base URL comes with it (`baseUrl`, the dev stack's
   address). Leave Postman's Agent Mode unticked until the token is set: without it, its requests answer `401`
2. A login token: `docker exec -w /var/www/src smileagile-web-dev php scripts/source/mint-jwt.php <user_id>` (1 hour; the
   demo's administrator: 1), set as the collection's Bearer token (its Authorization tab); or `POST /api/users/auth`, its
   `token` cookie's value
3. The "Server only" folder answers `403`: those routes accept the instance itself only (production's description
   leaves them out)

## Generating the emails templates
```shell
root@15e28dc69410:/var/www/src# composer emails
> ./src/templates/emails/mjml/mjml.sh
```

> Generates `.html` files into `src/templates/emails`, based on `.mjml` files in `src/templates/emails/mjml`.

## Generating the .POT files
```shell
rooot@35d54aa167fb:/var/www/src# composer i18n
Erasing any previous cache
Generating PHP files based from TWIG templates
> vote.html
> vote-og.html
> users.sub-auth.html
[../..]
> changelog.html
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

It writes `public/assets/css/smileagile.css` and `smileagile.min.css`: one stylesheet for both themes, switched by
`<html data-theme="light|dark">` (Bulma 1's own switch). The sources are in `scripts/mybulma/sass`:
- `settings.scss`: Bulma 1, configured as Bulma 0.9 was (palette, fonts, radii); `bulma-0.9.scss`: Bulma 1's defaults
  that differ from 0.9's, set back
- `slate.scss`: the dark theme (Bulmaswatch's Slate), scoped to `[data-theme="dark"]`
- `common.scss`, `blockquotes.scss`, `bulma-accordion.scss`: SmileAgile's add-ons, on Bulma's CSS variables (`--bulma-*`)

Compiled with [Dart Sass](https://sass-lang.com/dart-sass/) (`sass`, pure JavaScript: any current Node.js, no native
build). While working on the styles, `npm start` recompiles `smileagile.css` on each change.

The other front libraries, self-hosted from the same `package.json` (their versions there), copied into `public/` after
an update:
- `npm run fonts`: the Inter font and Font Awesome's fonts (`public/assets/css/fonts/`); Font Awesome's CSS is in
  `smileagile.css` (`fontawesome.scss`)
- `npm run jquery`: jQuery, the full build (`public/assets/js/jquery-<version>.js` and its `.min.js`, without the source
  map's reference); `layout.html` names its version
- `npm run swagger-ui`: Swagger UI, the API reference's viewer (`public/assets/js/swagger-ui-<version>.min.js`, its
  `.min.css` in `public/assets/css/`, its licenses in `public/assets/swagger-ui/`); `guest.api-reference.html` names its
  version

### Troubleshooting
- Bulma's own deprecation warnings are silenced (`--quiet-deps`, Bulma is loaded from `node_modules`): a warning
  shown comes from `scripts/mybulma/sass`.
- `node-sass` errors (`node-gyp`, `Node Sass is no longer supported`): an old `node_modules`. Reinstall:
  `rm -rf node_modules package-lock.json && npm install`.

## PHP Documentation
> `composer doc` or `./scripts/source/phpdoc.sh`:
```shell
% ./scripts/source/phpdoc.sh
phpDocumentor 3.9.0-v3.10.0+0cd9a39

Parsing source files
   0/182 [░░░░░░░░░░░░░░░░░░░░░░░░░░░░]   0%
  19/182 [▓▓░░░░░░░░░░░░░░░░░░░░░░░░░░]  10%
  37/182 [▓▓▓▓▓░░░░░░░░░░░░░░░░░░░░░░░]  20%
  73/182 [▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░░░░░░░░░░]  40%
  91/182 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░░░░░░░]  50%
 110/182 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░░░░░]  60%
 128/182 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░░]  70%
 146/182 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░]  80%
 164/182 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░]  90%
 182/182 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓] 100%
Applying transformations (can take a while)
  0/23 [░░░░░░░░░░░░░░░░░░░░░░░░░░░░]   0%
  3/23 [▓▓▓░░░░░░░░░░░░░░░░░░░░░░░░░]  13%
  5/23 [▓▓▓▓▓▓░░░░░░░░░░░░░░░░░░░░░░]  21%
  6/23 [▓▓▓▓▓▓▓░░░░░░░░░░░░░░░░░░░░░]  26%
 12/23 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░░░░░░░]  52%
 17/23 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░]  73%
 23/23 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓] 100%
All done in 5 seconds!
```

> Watch out the Class Diagram!
![phpdoc](public/assets/images/documentation/code-phpdoc.png)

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

### Debug the build!
```shell
ROOT_DIR=~/PhpstormProjects/team_happiness_service
cd scripts/docker/images/
docker build -t smileagile/php-8.4-apache:8.4 -f Dockerfile-php-8.4-apache .
DOCKER_BUILDKIT=1 docker build -t smileagile/build-debug:8.4 - < Dockerfile-build-debug
docker run --env-file ~/.docker-build.env -v ${ROOT_DIR}:/var/www/src -v ${HOME}/happy_zips:/root/happy_zips -ti --rm smileagile/build-debug:8.4 bash
```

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
make clean
```

# Testing the app
The UAT stack runs a release zip, as deployed, with its own database (built from `scripts/database/database.sql`):
the app on http://localhost:8000, MySQL on `localhost:3366`. The version is the last Git tag's, as `release.sh` builds
it (`Env.php` at that tag): a version not tagged yet isn't the one tested.

## Pre-requisites
The credentials, in `~/.smileagile-uat.env`, outside the repository:
```shell
# The UAT database's root (any password): its creation
MYSQL_ROOT_PASSWORD=...
# The app's database user, thUser (any password, without a quote): set when the stack starts
RDS_PASSWORD=...
```

## Build, run, test
```shell
# ~/happy_zips/smileagile-<version>-uat.zip, the last tag (the EB config untouched: a prod build only)
make build -- -f uat
# The image, smileagile/webapp-uat:<version>: the zip, its composer.lock (the tests' tools too)
make uat_image
# The stack, in the foreground (make uat_stop, or Ctrl+C)
make uat
```

Another tag, f.e. `v1.8.0`: `make build -- -f uat -t v1.8.0`, then `make uat_image TAG=v1.8.0` and `make uat TAG=v1.8.0`.

```shell
make uat_shell
root@35d54aa167fb:/var/www/src# composer test
PHPUnit 13.3.4 by Sebastian Bergmann and contributors.
...
OK, but some tests were skipped!
Tests: 681, Assertions: 3711, Skipped: 26.
```

Skipped there: the dev-only tests (the fake social login provider) and the sources' ones (`skills/`, not in a zip).
`make uat_mysql` opens the app's database; `make uat_logs`, `make uat_ps` show the stack.

## HowTo... Git

### Update a tag to a commit ID
https://www.toolsqa.com/git/git-delete-tag/
```shell
git tag -f v0.56.0 26c9ef5
git push --force origin v0.56.0
```

### Update a tag to the LAST commit ID
https://www.toolsqa.com/git/git-delete-tag/
```shell
git fetch --prune --prune-tags
COMMIT_ID=$(git rev-parse --short HEAD) 
LAST_TAG=`git tag --sort=committerdate | tail -1` || die "Cannot get the Git Tags"
echo "Tag ${LAST_TAG} will be forced to #${COMMIT_ID}"
git tag -f ${LAST_TAG} $COMMIT_ID
git push --force origin ${LAST_TAG}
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
      "version":"1.1.0",
      "message":"Application is running, v1.1.0",
      "success":true
   },
   "database":{
      "message":"Database is connected",
      "version":"14",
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
make dev_shell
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
make dev_shell
# In the dev container
mysql --host=smileagile-db-dev --skip-ssl-verify-server-cert -pmegaDbPass < /var/www/src/scripts/database/database.sql
```

This error may show up:
```shell
ERROR 2026 (HY000): TLS/SSL error: Certificate verification failure: The certificate is NOT trusted.
```
Since MariaDB 11.4 (Debian trixie, used by `php:8.4-apache`), the `mysql` client verifies the server certificate by default,
and the MySQL dev container only has a self-signed one. The dev image disables this check in `/etc/mysql/conf.d/zz-dev-ssl.cnf`;
on an older image, add `--skip-ssl-verify-server-cert` to the command (the connection stays encrypted).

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
make dev_shell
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
