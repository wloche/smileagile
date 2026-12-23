# Development installation
:smiling_imp: Dev only!! :smiling_imp:

## Pre-requisites:
- Git repo is cloned:`gh repo clone wloche/smileagile`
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

The app on <http://localhost:8080>; its emails in Mailpit's inbox, <http://localhost:8025>: every email the app sends is
caught there (its HTML, its links, its headers), none delivered, so dev can't email a real address. The web container's
`SMTP_HOST` (`docker-compose-dev.yml`) sends them there instead of Amazon SES (`Core\Settings::setMailServer()`):
production has no `SMTP_HOST`.

## Shell to apache-php
```shell script
make dev_shell
```

## Stop, remove the containers
`Ctrl` - C stops them. To remove them too (the database's data stays, in `~/tmp/data8`):
```shell script
docker compose -p smileagile-dev down
```

## Dev tools

Within the web dev container:
```shell script
make dev_shell
```

### Tests
```shell
root@35d54aa167fb:/var/www/src# composer test
```

Expected: `OK, but some tests were skipped!`. The skipped ones should only be `CleanupTest`'s 7, in a row on the first line:
```
........................................SSSSSSS..............
```
They only remove the leftovers of a failed run: nothing to remove, skipped. An `S` anywhere else isn't expected: its reason,
with `./vendor/bin/phpunit --no-coverage --display-skipped`.

One file or one test: `./vendor/bin/phpunit --no-coverage --filter SeoTest`.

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
GitHub Actions runs them, then PHPStan, on every pull request and on `main` (`.github/workflows/tests.yml`): the dev images built,
then `scripts/docker/docker-compose-ci.yml`, a stack thrown away after the run (no port, no volume) that readies the
checkout (`logs/` writable, the skills' zips, `composer install`) and creates the database from `database.sql`, the
demo data included. The pull request shows the result before its merge.
- **Nothing secret**: the database's root password is drawn for the run, the app's is `database.sql`'s dev one. `Env.php`
  switched to dev mode in the runner only
- **The emails**: caught by the stack's Mailpit (no port); `EmailConfirmationTest` reads one through its API
  (`MAILPIT_URL`) and follows its link
- **A flaky test**: Actions → *Tests* → *Run workflow*, `runs`: the suite that many times in a row on one database
- **The images**: built as `make dev_image` by `docker buildx bake` (`scripts/docker/docker-bake.hcl`), their layers in
  GitHub Actions' cache (one scope per image; 10 GB per repository, an entry unused for 7 days evicted): only what changed
  is rebuilt, a new `php:8.4-apache` included. From scratch once a month (the 1st, on `main`) and by hand (*Run
  workflow*, `no_cache`), so the system packages don't stay frozen
- **Locally**, beside the dev stack, on a clean checkout (f.e. `git worktree add /tmp/ci HEAD`, its `Env.php` in dev mode):
  ```shell
  cd scripts/docker
  export ROOT_DIR=/tmp/ci MYSQL_ROOT_PASSWORD=any
  docker compose -p smileagile-ci -f docker-compose-ci.yml up -d --wait
  docker compose -p smileagile-ci -f docker-compose-ci.yml exec -w /var/www/src smileagile-web-ci ./vendor/bin/phpunit --no-coverage
  docker compose -p smileagile-ci -f docker-compose-ci.yml down -v
  ```
- **The minutes**: free, the repository public (GitHub's standard runners)

### Cloc
```shell
root@35d54aa167fb:/var/www/src# composer cloc
```
The lines of code per language, in `docs/cloc.json`.

## Tests coverage
```shell
root@35d54aa167fb:/var/www/src# composer coverage
```
It runs the tests, then merges their coverage into a report: `docs/coverage-report/index.html`.

## Testing the MCP server
See [mcp.md](mcp.md): how to connect Claude Code or the MCP Inspector to the dev environment.

## The API's OpenAPI description
Generated from the code (`ApiDocs\Spec`): an attribute on each API route's controller method
(`#[OAS\Operation\Get(...)]`, swagger-php's `OpenApi\Spec`), the schemas on the entities. `OpenApiTest` fails on a
route not described, a description without a route, a server-only route not tagged so, or a description that isn't
valid OpenAPI 3.1.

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
...
All done in 5 seconds!
```

> Watch out the Class Diagram!
![phpdoc](public/assets/images/documentation/code-phpdoc.png)

Keep every class in a namespace, the scripts' too (`namespace Scripts;`): phpDocumentor writes an empty `namespace  {` for a
class without one, which PlantUML rejects (`Generating the class diagram failed: Error line …`).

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

## The other tools
Run on the host, from the repository's root:

| What | Command |
|-|-|
| The sharing images (1200x630), from `og.html` | `scripts/og-images/og-images.sh [variant ...]` (Chrome headless) |
| The documentation's screenshots, from the dev stack's demo data | `scripts/screenshots/screenshots.sh [shot ...]` (Chrome headless) |
| The skills' zips, served by the dev stack | `docker exec -w /var/www/src smileagile-web-dev ./scripts/source/skills-zip.sh public/assets/skills` |
| Antigravity's plugin, after a change of a skill, of `plugins/antigravity` or of the version | `./scripts/source/antigravity-plugin.sh dist/antigravity` |

## Adding a language
gettext only translates a language whose system locale is installed. A new language in `src/locale/` needs its locale:
- in the images, the `locale.gen` list of `scripts/docker/images/Dockerfile-php-8.4-apache`, then `make dev_image`. As
  `xx_YY.UTF-8`: `locale -a` then lists it as `xx_YY.utf8`, the format `Core\Locale` looks for
- in production, checked with `locale -a`: [aws-deployment.md](aws-deployment.md), step 2.8

## Looping by hand on our iterators
`next()` on `Core\Entities` or `Core\Patches` returns nothing (PHP's `Iterator`): call `next()`, then `current()`.

# Building the app

## Pre-requisites
- Git repo is cloned:`gh repo clone wloche/smileagile`
- docker is working / Docker Desktop
    - [Docker Desktop overview](https://docs.docker.com/desktop/)
    - [Install Docker Compose](https://docs.docker.com/compose/install/)
- no GitHub token: the zip is built from the local repository's tag (`git archive`)

## One single command!
```shell
make build
```

Build a specific tag?
```shell
make build -- -t v1.16.1
```

Build a specific flavor?
```shell
make build -- -f uat
```

> Check out `~/happy_zips` folder, it contains `smileagile-Major.minor.patch-prod.zip`.

### Debug the build!
```shell
# From the repository's root
ROOT_DIR=$(pwd)
cd scripts/docker/images/
docker build -t smileagile/php-8.4-apache:8.4 - < Dockerfile-php-8.4-apache
DOCKER_BUILDKIT=1 docker build -t smileagile/build-debug:8.4 - < Dockerfile-build-debug
docker run -v ${ROOT_DIR}:/var/www/src -v ${HOME}/happy_zips:/root/happy_zips -ti --rm smileagile/build-debug:8.4 bash
```

## Cleaning!
For building, 2 images have been created: `smileagile/build:8.4` and `smileagile/php-8.4-apache:8.4` (also the dev image's base).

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
...
OK, but some tests were skipped!
```

Skipped there: the dev-only tests (the fake social login provider) and the sources' ones (`skills/`, not in a zip).
The release's emails: in its Mailpit's inbox, <http://localhost:8026> (the dev stack's on 8025), none delivered.
`make uat_mysql` opens the app's database; `make uat_logs`, `make uat_ps` show the stack.

# Cleaning up Docker
Everything SmileAgile's, the other projects' images and containers untouched:
```shell
docker ps -a --filter 'name=smileagile' -q | xargs docker rm -f
docker images 'smileagile/*' -q | sort -u | xargs docker rmi -f
```
`docker system prune -a` goes further: every unused image and container on the machine, whatever the project.

# Troubleshooting
When browsing to http://localhost:8080/health, you should have this output:
```json
{
   "app":{
      "name":"SmileAgile",
      "version":"1.16.2",
      "message":"Application is running, v1.16.2",
      "success":true
   },
   "database":{
      "message":"Database is connected",
      "version":"32",
      "success":true
   },
   "environment":{
      "type":"DEV",
      "up_time":"11:03:00 up 4 min,  0 users,  load average: 0.06, 0.04, 0.00",
      "is_under_maintenance":false,
      "maintenance_reason":null
   }
}
```
The app's version is `Env.php`'s, the database's the last upgrade's number (`scripts/database/upgrades`).

But what if...

## Got the error `//ERROR// Run composer update!`
Docker compose is up but the message `//ERROR// Run composer update!` pops up!
The `php_error.log` says `Failed opening required '/var/www/src/public/../vendor/autoload.php'`.

The dependencies aren't installed yet. `composer install`: `composer.lock`'s versions, the tested ones (`composer update`
would change them).
```shell
# In your host
make dev_shell
# In the dev container
composer install
```

The folder `vendor` has been created and a message confirms it went well: `Generating autoload files`.

## Got `JWT_SECRET env variable is not set`
Are you running a local/dev environment?
- If so, update the configuration accordingly: file `src/classes/Core/Env.php`:
```php
    /** @var string _DEV, _UAT, _PROD */
    private const DEPLOYED_ENV = self::_DEV;
```
- If not (UAT, production), make sure you set the `JWT_SECRET` environment variable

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
MySQL accepts 151 connections by default. To raise it, in the dev database:
```shell
# In your host: a prompt as root (the dev password, scripts/docker/mysql/root_password.txt)
make dev_db_shell
mysql -uroot -p
```
```sql
SET PERSIST max_connections = 500;
```
Applied at once, and kept with the database's data. Back to the default: `RESET PERSIST max_connections;`, then a restart.

## Cannot log in
A new password for a user (here the demo's administrator, 1), without the current one: a route the container only may call. The
password policy applies: 12 characters at least, not a common one (`400` otherwise).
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

# The production
A release, the setup, a terminal on the instance and its database (the site in or out of maintenance), the recovery:
[aws-deployment.md](aws-deployment.md).
