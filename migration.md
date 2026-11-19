# PHP 7.4 → PHP 8.4 migration

Updates needed to run SmileAgile on PHP 8.4 (branch `784-php83`), version **1.1.0**
(`Core\Env::VERSION_*`, `APP_VERSION` in the `Makefile`, `@OA\Info` in `Core\App`).

## 1. Docker images

| File | Change |
|---|---|
| `Makefile` | `PHP_VERSION=8.4` |
| `scripts/docker/images/Dockerfile-php-8.4-apache` | New base image `FROM php:8.4-apache` (8.3 and 8.5 variants also added) |
| `scripts/docker/images/Dockerfile-php-apache` | `FROM php:8.4-apache` (was `php:7.2-apache`) |
| `Dockerfile-build`, `Dockerfile-build-debug`, `Dockerfile-webapp-dev`, `Dockerfile-webapp-uat` | `FROM smileagile/php-8.4-apache:8.4` |
| `scripts/docker/docker-compose-dev.yml` | Web image `smileagile/webapp-dev:8.4` |

Rebuild the images:
```shell
docker build -t smileagile/php-8.4-apache:8.4 -f scripts/docker/images/Dockerfile-php-8.4-apache .
make dev_image
```

### System locales: only English and French were translated
gettext needs the system locale to be installed, and the base image only generated `en_US` and `fr_FR`.
Other languages fell back to the closest installed locale, which is English.
The `Dockerfile-php-*-apache` images now generate all the languages in `src/locale/`:
```script
&& for l in en_US fr_FR de_DE es_ES hi_IN ru_RU sr_RS te_IN; do echo "$l.UTF-8 UTF-8" >> /etc/locale.gen; done \
```
They are generated as `xx_YY.UTF-8` so `locale -a` lists them as `xx_YY.utf8`, the format `Core\Locale` looks for
(Debian lists `hi_IN`, `sr_RS` and `te_IN` without a `.UTF-8` suffix by default).
When adding a new language, add its locale to this list too.

### MySQL client: `ERROR 2026 (HY000): TLS/SSL error: Certificate verification failure`
`php:8.4-apache` is based on Debian 13 (trixie), which ships `mariadb-client` 11.8.
Since MariaDB 11.4, the `mysql` CLI verifies the server certificate by default, and the dev `mysql:8.0`
container only has a self-signed one. PHP (PDO / mysqli) is not affected.

- Dev: `Dockerfile-webapp-dev` adds `/etc/mysql/conf.d/zz-dev-ssl.cnf` with `ssl-verify-server-cert = off`
  (the connection stays encrypted). One-off alternative: `mysql --skip-ssl-verify-server-cert …`
- RDS: don't disable the check, use the AWS CA bundle instead:
  ```shell
  curl -o /usr/local/share/rds-global-bundle.pem https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem
  mysql --ssl-ca=/usr/local/share/rds-global-bundle.pem -h "$RDS_HOSTNAME" -u "$RDS_USERNAME" -p"$RDS_PASSWORD"
  ```

## 2. Composer dependencies

`"php": "^8.4"`, and the main packages now installed:

| Package | Before | After | Notes |
|---|---|---|---|
| `slim/slim` | ^4.2 | 4.15.3 | |
| `slim/psr7` | ^0.3 | 1.8.0 | |
| `slim/twig-view` | 3.0.0-beta | 3.4.1 | Constructor changed, see §3.1 |
| `twig/twig` | 2.x | 3.29.0 | |
| `twig/extensions` | ^1.5 | **removed** | Abandoned, replaced by `phpmyadmin/twig-i18n-extension` 5.0.2 |
| `tuupola/slim-jwt-auth` | ^3.4 | **removed** | Abandoned, replaced by `jimtools/jwt-auth` 3.0.1 (uses `firebase/php-jwt` 7) |
| `lcobucci/jwt` | ^4.0 | 5.6.0 | Immutable builder, see §3.3 |
| `monolog/monolog` | ^1.24 | 3.12.0 | `add*()` methods removed, see §3.5 |
| `meyfa/php-svg` | ^0.11.3 | 0.16.1 | `SVGFont` removed, see §3.4 |
| `php-di/php-di` | ^6.0 | 7.1.1 | |
| `guzzlehttp/guzzle` | ^6.3 | 8.2.0 | |
| `phpmailer/phpmailer` | ^6.1 | 7.1.1 | |
| `hansott/psr7-cookies` | ^3.0 | 4.0.0 | |
| `laminas/laminas-permissions-acl` | ^2.7 | 2.18.0 | |
| `tuupola/slim-basic-auth` | ^3.2 | **removed** | Abandoned and unused: removed later, with `tuupola/http-factory` |
| `tuupola/server-timing-middleware` | ^0.8.2 | 0.12.0 | |
| `nikic/php-parser` | ^4.2 | ^5.9 | |
| `phpunit/phpunit` (dev) | ^8 | 13.3.4 | Annotations removed, see §3.8 |
| `ext-*` | `^7.x` | `*` | Extension versions follow the PHP version |

Not kept: `jimtools/jwt-auth` 1.x, which has the same `Tuupola\` API as before. It needs
`firebase/php-jwt` 6, which has a security advisory.

## 3. Code changes

### 3.1 Twig view: `Twig::__construct(): Argument #1 ($loader) must be of type LoaderInterface`
`slim/twig-view` 3.4 expects a loader in the constructor; use the factory with a path.
`src/classes/Core/App.php`:
```php
$twig = Twig::create('../src/templates');
```

### 3.2 i18n Twig extension (`{% trans %}`)
`src/classes/Core/App.php` and `src/classes/Core/Message/Transport/Mail.php`:
```php
// before: new \Twig\Extensions\I18nExtension()
new \PhpMyAdmin\Twig\Extensions\I18nExtension()
```
The templates stay the same: the tag and gettext behaviour are unchanged.

### 3.3 JWT authentication
> Later (1.9.1, #1151): `jimtools/jwt-auth` replaced by our own middleware, `Auth\JwtAuthentication`, on `lcobucci/jwt`
> (the library issuing the token); `firebase/php-jwt` kept for the Google sign-in.

**Middleware**: `jimtools/jwt-auth` 3 has a new API (`src/classes/Core/App.php`):
```php
use JimTools\JwtAuth\Decoder\FirebaseDecoder;
use JimTools\JwtAuth\Exceptions\AuthorizationException;
use JimTools\JwtAuth\Middleware\JwtAuthentication;
use JimTools\JwtAuth\Options;
use JimTools\JwtAuth\Secret;

$app->addMiddleware(new JwtAuthentication(
    new Options(isSecure: true, relaxed: Env::getRelaxedHosts()),
    new FirebaseDecoder(new Secret(Env::getJwtSecret(), 'HS256')),
    [ new \Auth\RequestAclRule() ]
));
```
The `error` callback option no longer exists: the middleware throws an `AuthorizationException`.
A middleware added right after it catches the exception and keeps the previous behaviour:
- `/api/…` → `401` with `Content-Type: application/json`
- views → `302` to `users.login` with `?back_uri=<path>`

The decoded token is still set as an array in the `token` request attribute, so
`$request->getAttribute('token')['user-id']` still works.

`src/classes/Auth/RequestAclRule.php`:
```php
// before: use Tuupola\Middleware\JwtAuthentication\RuleInterface;
use JimTools\JwtAuth\Rules\RuleInterface;
```

**Token generation**: in `lcobucci/jwt` 5 the `Builder` is immutable, so `withClaim()` returns a new builder.
Without this fix, tokens were issued **without `user-id`**: the user looked logged in, but every
private page failed with `Resource 'null' not found` / `getResourceId() on null`.
`src/classes/Auth/Jwt.php`:
```php
$builder = $builder->withClaim('user-id', $this->_user->getUserId());
$builder = $builder->withClaim('resource', $this->_resource->getResourceId());
$builder = $builder->withClaim('resource-id', $this->_resource->getId());
```
Tokens issued before this fix have no `user-id`: users have to log in again.

### 3.4 SVG charts (`meyfa/php-svg` 0.16)
`SVG\Nodes\Structures\SVGFont` was removed. `src/classes/Charts/Formatters/SvgGrid.php::text()`:
```php
(new SVGText($string, $x, $y))
    ->setFontFamily('Arial, Helvetica, sans-serif')   // was ->setFont(new SVGFont(...))
    ->setFontSize($size . 'px')                       // was ->setSize(...)
```

### 3.5 Monolog 3
`addError()` / `addInfo()` (and other `add*()` methods) no longer exist, so every error path
would have crashed. All 39 calls (15 files under `src/classes/`) are renamed:
```php
$logger->addError(...)  →  $logger->error(...)
$logger->addInfo(...)   →  $logger->info(...)
```

### 3.6 Locales (`src/classes/Core/Locale.php`)
- `_getDefaultRegion()`: `?lang=hi` was expanded to `hi_HI`, which doesn't exist. It now maps `hi` and `te` → `IN`
  and `sr` → `RS`. Before this, Telugu fell back to `de_DE`.
- `getInstalled()`: removed `utf8_encode()`, deprecated since PHP 8.2 (the `locale -a` output is plain ASCII).

### 3.7 PHP 8.4 deprecations
- `ArrayAccess` / `Iterator` methods need return types since PHP 8.1: `offsetGet(): mixed` (`Core\Entity`,
  `Core\Settings`), `current(): mixed`, `key(): mixed`, `next(): void`, `valid(): bool`, `rewind(): void`
  (`Core\Entities`, `Core\Patches`, `Poker\Sequence`).
  `next()` no longer returns the next element: call `next()` then `current()`.
- Implicitly nullable parameters (`Type $x = null` → `?Type $x = null`): `Core\Entities::__construct()`,
  `Core\Entities::toArray()`, `Core\Versions::next()`.
- Optional parameter before a required one: `Surveys\Entities::getByTeamId(..., $limit = Mapper::DEFAULT_LIMIT)`
  (`Surveys\Mapper::DEFAULT_LIMIT` is now `public`).

### 3.8 Tests (PHPUnit 8 → 13)
With PHPUnit 13, `phpunit tests/IntegrationTests/CleanupTest.php` failed with
`No tests found in class "Tests\IntegrationTests\CleanupTest"`: PHPUnit 12 removed the docblock annotations.

- **Annotations → attributes** (24 test files): `@test` → `#[Test]`, `@depends x` → `#[Depends('x')]`,
  `@dataProvider x` → `#[DataProvider('x')]`, with `use PHPUnit\Framework\Attributes\…;`.
  `@covers` / `@uses` are method-level here and have no attribute equivalent: kept as documentation.
- **Data providers are `static`** (15). `CheckPagesAreAccessibleTrait::accessiblePagesProvider()` uses `static::class`.
- **Removed PHPUnit methods**: `assertRegExp` → `assertMatchesRegularExpression`,
  `assertNotRegExp` → `assertDoesNotMatchRegularExpression`, `assertObjectHasAttribute` → `assertObjectHasProperty`,
  `assertObjectNotHasAttribute` → `assertObjectNotHasProperty`, `getName()` → `nameWithDataSet()`
  (`tests/Core/HttpClient.php`, `tests/Core/UnitTest.php`, keeps the same coverage file names).
- **Test cases created inside tests** need their test name: `new TeamTest()` → `new TeamTest('postTeam')`
  (`SurveyTest`, `VoteTest`, `VoteUndoTest`, `CleanupTest`).
- **`phpunit.xml`** migrated with `--migrate-configuration` (`<source>` replaces `<filter><whitelist>`).
  Removed `<ini name="xdebug.mode">`: it can't be set at runtime, `XDEBUG_MODE=coverage` does it.
  `.phpunit.cache/` and `.phpunit.result.cache` added to `.gitignore`.
- **Guzzle cookie jar** (Guzzle 8), no app change needed:
  - Cookies now have a *host-only* flag. The test JWT cookie was created with `CookieJar::fromArray()`
    (not host-only), so the app's `Set-Cookie: token=deleted` on logout was stored next to it instead of
    replacing it. `HttpClient::getJwtCookieJar()` now creates a host-only cookie, as a browser does.
  - A cookie with an empty value (`theme=`) is now kept instead of dropped: `UserTest::patchTheme` accepts
    no cookie or an empty one.

- **Coverage report** (`composer coverage`), `scripts/source/xdebug_code_coverage_merge.php` ported to
  `phpunit/php-code-coverage` 14:
  - `new CodeCoverage()` → `new CodeCoverage((new Selector())->select($filter), $filter)` (needs `XDEBUG_MODE=coverage`,
    exported by `coverage.sh`)
  - `filter()->addDirectoryToWhitelist()` → `Filter::includeFiles()` with the files listed by
    `SebastianBergmann\FileIterator\Facade::getFilesAsArray()`
  - `append($array, $id)` → `append(RawCodeCoverageData::fromLineCoverage($array), $id)`
  - `Report\Clover` / `Report\Html\Facade` → `Report\Facade::fromObject($coverage)->renderClover()` / `->renderHtml()`

Result: `composer test` → 276 tests, all passing. `CleanupTest` (5 tests) is skipped on a clean run:
it only removes leftovers from failed runs.

### 3.9 PHP documentation (`composer doc`, `phpdoc/phpdoc:3` image, now phpDocumentor 3.9)
`Generating the class diagram failed: Error line 15 in file: /tmp/phpdocumentor/pu_…`: phpDocumentor writes an
empty `namespace  {` block in the PlantUML file for classes in the global namespace, which PlantUML rejects.
The only one was `Coverage` in `scripts/source/xdebug_code_coverage.php`; it is now in `namespace Scripts;`
(like `scripts/source/classes/*`), with `\Exception` in its `catch` blocks.
Keep every class in a namespace, or the diagram fails again.

### 3.10 Emails (`composer emails`, mjml)
- mjml > 4.15 can't build the emails: it copies `<mj-title>` into an `aria-label` attribute, and the double quotes of
  `{% trans "…" %}` break it (`Parse Error` from the minifier). mjml is pinned to **4.12.0**, which reproduces the
  committed HTML.
- `Dockerfile-webapp-dev`: `npm install -g mjml@4.12.0` (was `npm install mjml`, installed in `/var/www/src`,
  hidden by the app volume, so `mjml` wasn't found).
- `src/templates/emails/mjml/mjml.sh`: falls back to Docker (`node:current` + `npx mjml@4.12.0`) when mjml isn't
  installed; `MJML_DOCKER_IMAGE` and `MJML_VERSION` can override the defaults.
- `generic-message.html` is out of date with its `.mjml` (title `{{ subject }}`): run `composer emails` and commit it.

## 4. Checks done (dev container, PHP 8.4.25)

| Check | Result |
|---|---|
| `GET /health` | 200, DB connected |
| `GET /` (Twig + i18n) | 200 |
| `GET /api/teams` without token | 401 |
| `GET /views/users/current` without token or with a tampered token | 302 to `/views/users/auth?back_uri=…` |
| `GET /views/users/current`, `/views/teams`, `/api/teams` with a valid token | 200 |
| `?lang=` `en`, `fr`, `de`, `es`, `hi`, `ru`, `sr`, `te` on a survey vote page | Right `<html lang>`, translated text (Hindi and Telugu checked) |
| `SvgGrid`: every drawing method | Valid SVG output |
| `php -l` on every changed file | No errors |
| `composer test` (PHPUnit 13.3.4), twice in a row | 276 tests OK, no deprecation, 5 skipped (`CleanupTest`) |

Not checked yet: sending a real email, and a chart page with real team data.

## 5. Still to do before deploying

- [ ] **Revert `src/classes/Core/Env.php`**: `DEPLOYED_ENV` is set to `self::_DEV` for local testing; it must be
  `self::_PROD` in the release. The dev image already switches it at start-up.
- [ ] **Pin PHPUnit** in `composer.json` to the tested version, `"phpunit/phpunit": "^13.3"`: with `*`, Composer
  finds no version without a security advisory, and `composer require` / `composer update` fail.
- [ ] Update `installation.md`: its sample test output still shows PHPUnit 7.5 and 156 tests.
- [ ] Pin the other `*` constraints (`slim/slim`, `slim/psr7`, `monolog/monolog`, `aws/aws-sdk-php`) to their current
  major version so a future `composer update` doesn't pull in breaking changes.
- [ ] `Dockerfile-webapp-dev`: `composer update … 2>/dev/null || … || true` hides Composer errors; consider removing
  the redirection and the `|| true`.
- [x] `composer.lock` is committed and added to the release zip (`scripts/source/release.sh`): Elastic Beanstalk
  installs the tested versions instead of resolving them again from `composer.json`.
- [ ] Elastic Beanstalk: choose a PHP 8.4 platform and check that `JWT_SECRET` is at least 32 characters
  (`lcobucci/jwt` 5 and `firebase/php-jwt` 7 reject shorter HS256 keys).
