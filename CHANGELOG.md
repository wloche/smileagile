# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/2.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Each section covers a minor version and its patches (`1.6.x`: 1.6.0, 1.6.1…), dated with its latest release; the
exact version is in the tags (`vX.Y.Z`) and the site's footer.
The version covers the interfaces other programs rely on: the MCP server's tools (their names, parameters and
results) and the API, not the web pages. A new major version may break them, a new minor adds to them; an entry that
breaks them is marked **Breaking**.
The entries are by the maintainer, [@wloche](https://github.com/wloche), unless they credit another contributor
(`by @handle`).


## [Unreleased]

## [1.16.x] - 2027-01-01
Milestones: [V1.16.0](https://github.com/wloche/smileagile/milestone/104), [V1.16.1](https://github.com/wloche/smileagile/milestone/105), [V1.16.2](https://github.com/wloche/smileagile/milestone/106)
> - Accounts: a password policy, 12 characters at least, a common or easy-to-guess one refused, in English and French
> - Sign-in: the failed attempts limited, the wait shown
> - The code public on GitHub: its license linked, how to contribute
> - Pages: more accessible, a "Skip to content" link, the links in the text underlined, stronger contrasts, larger targets on a phone; the guides' tabs and the API reference read right by the screen readers
> - Sign-up: the account's link shared with its own preview; the page no longer jumps at load

### Added
- [#1406]: Repository: how to contribute (`CONTRIBUTING.md`, a pull request template, a code of conduct, issue forms by type) | documentation
- [#1419]: Repository: badges in the README (the tests, the version, the license, PHP, the MCP server), its topics completed | documentation, enhancement
- [#1426]: Release: the build checks its zip, and a script checks production before and after a deploy | enhancement, DevOps

### Changed
- [#579]: Sign-up: the account's link shared with its own preview, a title, a summary and an image | enhancement, users, SEO
- [#766]: Pages: addressing accessibility report from Google Lighthouse | enhancement, SEO
- [#1399]: Backlog: a public GitHub project, every issue by theme and priority; the changelog's empty Unreleased hidden | documentation
- [#1404]: Pages: the code public on GitHub, its license and the translations' pull requests linked | documentation
- [#1405]: Docs: the build without a GitHub token, the CI's minutes for a public repository | documentation, DevOps
- [#1423]: Docs: the installation and AWS guides brought up to date, a release's steps added; the PHP 8.4 migration guide removed | documentation

### Fixed
- [#1413]: Sign-in and sign-up: the page no longer jumps at load | bug, UX
- [#1414]: Guides and My profile: the tabs read right by the screen readers | bug, UI
- [#1415]: API reference: stronger contrasts in light mode, the servers list and the headings' order for the screen readers | bug, UI, API
- [#1430]: Site: `smileagile.io` without `www` redirected straight to https, the signed-in pages too (an error before) | bug, security, DevOps

### Security
- [#1401]: Accounts: a password policy at the sign-up and the reset, 12 characters at least, a common or easy-to-guess one (English and French) or the email refused; the existing passwords kept | enhancement, security, users
- [#1402]: Sign-in: the failed attempts limited, per account and address, the wait shown; a forgotten password's email once every 5 minutes per account | enhancement, security, users

## [1.15.x] - 2026-12-14
Milestones: [V1.15.0](https://github.com/wloche/smileagile/milestone/102), [V1.15.1](https://github.com/wloche/smileagile/milestone/103)
> - Account: an unconfirmed email explained, with a Resend button; a confirmation link per email
> - Sign-up: its messages back, the forgotten password first for an email that has an account; more emails accepted
> - Teams: a team's picture removed from its settings; from an empty My teams, the guide at its next step
> - Forms: none in error before any typing; a field filled by a password manager accepted

### Added
- [#1076]: Teams: a team's picture removed from its settings, and deleted with its team | bug, enhancement, teams
- [#1393]: Dev: the app's emails caught by a local inbox (Mailpit), none delivered, in the dev, CI and UAT stacks | enhancement, testing, DevOps

### Changed
- [#1385]: Users' administration: the newest registrations first in Awaiting activation and Auto-activated, to confirm | enhancement, users
- [#1391]: First team: the guide opened at "Create a team", with a button to create it once signed in | enhancement, onboarding, documentation, UX

### Fixed
- [#1389]: Forms: an email ending in 4 letters or more (.info, .consulting) or with an apostrophe accepted | bug, users
- [#1390]: Sign-up: its messages shown again, its fields no longer in error before any typing; an email that has an account leads to a new password or the sign-in | bug, UX, users
- [#1388]: Forms: a new team, a new department, My Profile, the email confirmation and the password reset no longer in error before any typing; a field filled by a password manager accepted | bug, UX, users, teams, organization
- [#1393]: Account: a Resend whose email fails keeps the previous confirmation link, and can be asked again at once | bug, users

### Security
- [#251]: Account: an email confirmed from its mailbox only: a link per email, single use, valid a week, instead of the account's identifier; the identifiers given before no longer lead to the account after a sign-in. Also an unconfirmed email at sign-in explained, with a Resend button | enhancement, users, UX, security

## [1.14.x] - 2026-12-11
Milestones: [V1.14.0](https://github.com/wloche/smileagile/milestone/99), [V1.14.1](https://github.com/wloche/smileagile/milestone/101)
> - Antigravity: SmileAgile's plugin installed from GitHub in one command
> - Rework deprecated methods on Slim, PHP calls, swagger-php, and jQuery
> - Terms of use and Privacy policy updated

### Added
- [#1291]: Antigravity: SmileAgile's plugin, the MCP server and the skills in one install by its address (`agy plugin install`) | enhancement, MCP, Skills

### Changed
- [#1288]: Code documentation: phpDocumentor no longer reports any errors | documentation, question
- [#889]: Code: the routes' permissions no longer set with Slim's deprecated route arguments | enhancement, refactoring, DevOps
- [#1368]: Code: the deprecated PHP calls replaced; static analysis reports any new one | refactoring, testing
- [#1369]: API: its description generated with swagger-php's new attributes, the same as before | documentation, refactoring, API
- [#1370]: Front: jQuery's deprecated event shorthands replaced by `.on()` and `.trigger()` | refactoring, UI
- [#1379]: Logs: the server's kept 30 days (Apache's rotated daily, the app's a file a day), the MCP access log a year | security, DevOps
- [#1212]: Privacy policy: the legal bases, SmileAgile's two roles, the data outside the EU, a period for each data kept, the public chart links; the vote page asks for no names in the comments | documentation, security, localization
- [#1213]: Terms of use: the data processing agreement with the standard contractual clauses, the governing law, the liability, the minimum age, 60 days' notice of a change | documentation, localization

### Fixed
- [#1375]: Sign-in and forgotten password: email fields checked as the other forms | bug, UI

### Security
- [#1372]: Dependencies: PHPMailer 7.5.0, Guzzle 8.7.0 and lcobucci/jwt 5.7.0, their 14 security advisories fixed | security, DevOps

## [1.13.x] - 2026-12-09
Milestone: [V1.13.0](https://github.com/wloche/smileagile/milestone/100)
> - Teams' and departments' charts shared as public links

### Added
- [#850]: Morale page: the chart shared as a public link, published, copied, renewed and revoked from the page, its expiry shown (a warning a month before) | enhancement, UI, teams, chart
- [#1362]: Departments: the morale chart shared as a public link; the chart a PNG or an SVG as its file name says | enhancement, UI, organization, chart

### Changed
- [#114]: Code: the surveys' and the votes' controllers derive `Core\Controller\Api`, the charts' `Core\Controller\Views` | enhancement, refactoring
- [#537]: Code: the controllers named by the class they derive, as the other domains' | refactoring, Surveys

## [1.12.x] - 2026-12-08
Milestones: [V1.12.0](https://github.com/wloche/smileagile/milestone/97), [V1.12.1](https://github.com/wloche/smileagile/milestone/98)
> - [#1084]: Epic: Exposing Skills and Prompts via MCP
> - [#1334]: Epic: the Git repository public

### Added
- [#1091]: MCP: `get_comment_history`, a team's comments over its last closed surveys in one call (`sprints`, as `get_morale_trend`), as untrusted data, each survey's read logged | enhancement, MCP
- [#1092]: Skills: `recurring-pain-points-detector`, the topics a team keeps raising over its last sprints (`get_comment_history`): the chronic ones, with a question for the retrospective, and the solved ones | enhancement, MCP
- [#1333]: Skills: `organization-retrospective-scripting`, a department's cross-team retrospective: the signals its teams share apart from each team's own, never ranking them; the comments of the teams the user owns only | enhancement, Skills, organization
- [#1341]: MCP: a survey's `date` in `list_surveys`, `get_morale_trend` and `get_comment_history`: its start, else its creation day, the one placing it in a department's periods; `organization-retrospective-scripting` places each sprint by it | enhancement, MCP, Skills
- [#1354]: Repository: `SECURITY.md`, how to report a vulnerability (the security email, GitHub's private reporting) | security, DevOps

### Changed
- [#78]: **Breaking:** API: the changes no longer answer `201 Created`: `200` with the record (a survey's, an ownership's, a user's `PATCH`, the maintenance switch), `204` without (sign-out, password reset) | bug, API
- [#1330]: Tests: fictitious email addresses in the ownership rules' test, no personal ones | testing
- [#1332]: Scripts: no personal email address in the QA data, the author-change script removed; the Docker images' labels, the authors included, with the OCI keys; the translators' name fixed | DevOps
- [#115]: Code: the unused `Core\Controller\Service` class removed; the REST controllers derive `Core\Controller\Api`, under `/api` | enhancement, refactoring
- [#1336]: License: the copyright years up to 2026, ISC in `composer.json` and the API's documentation (was "proprietary") | documentation
- [#1348]: Tests: the one-time tests of the database upgrades 19 and 28 removed, both live in production | refactoring, testing
- [#1356]: Repository: the default branch renamed `main` (was `master`), the tests run on it | DevOps
- [#1358]: Repository: renamed `smileagile` (was `team_happiness_service`), the links on the new address | DevOps

### Fixed
- [#982]: Accounts: the unused `user.api_key` column dropped, its index, a copy of the uuid's, too | bug, refactoring, users
- [#1342]: MCP: `get_organization_overview` shows what the department's morale page shows: per period, its split, its status against its usual range and its teams' figures; `organization_report` uses it, no longer failing on the teams its user doesn't own | bug, MCP, organization, Skills

### Security
- [#1338]: Departments: a small team's hidden votes no longer found from the viewer's own teams (the page, the chart, the MCP overview), nor by removing it | bug, security, organization, MCP, teams
- [#1345]: Charts: the `filename` parameter cleaned before the download's header, the image's extension forced, an accented name kept readable | bug, chart, security

## [1.11.x] - 2026-12-03
Milestones: [V1.11.0](https://github.com/wloche/smileagile/milestone/92), [V1.11.1](https://github.com/wloche/smileagile/milestone/93), [V1.11.2](https://github.com/wloche/smileagile/milestone/94), [V1.11.3](https://github.com/wloche/smileagile/milestone/95), [V1.11.4](https://github.com/wloche/smileagile/milestone/96)
> - [#1297]: Epic: the REST API, described in OpenAPI

### Added
- [#1185]: API: its OpenAPI 3.1 description, generated from the code (`/openapi.yaml`, `/openapi.json`), each route checked by a test; a reference page in the documentation (Swagger UI) | API, documentation
- [#1298]: Agents: an `/llms.txt`, the site's index for the AI agents (llmstxt.org): the MCP server, the skills, the OpenAPI description, the documentation; `robots.txt` points to it | API, MCP, documentation
- [#1301]: Agents: an `/llms-full.txt`, the documentation's guides in Markdown in one file; the MCP server's resources, the same guides: the skills', the FAQ and the API reference too | MCP, documentation
- [#1259]: MCP OAuth: confidential clients for Gemini Enterprise, a client ID and a secret created by an administrator on the users page (the secret shown once), PKCE optional for them; its setup in the AI assistants' step-by-step page | enhancement, MCP
- [#1312]: MCP: the Gemini app's connector in the AI assistants' step-by-step page (gemini.google.com, its Mac app too), a Gemini tab in the skills'; their clients grouped by assistant (Claude, ChatGPT, Gemini, Cursor) | testing, MCP

### Changed
- [#1302]: SEO: the site's default description (the vote page, the signed-in pages), the vote page's own line in its 8 languages; its keywords too | SEO, enhancement
- [#1313]: Documentation: a terminal on the production instance and its database, with Session Manager (no SSH key, the password never typed) | documentation, DevOps
- [#1318]: MCP OAuth: the access tokens issued for the MCP server, its address as their audience and the site as their issuer, checked on each request | enhancement, security, MCP
- [#1325]: MCP OAuth: a client with a secret keeps its refresh token: the same one returned at each refresh, its expiry extended (Google's persistent linking); a public client's still single use | enhancement, security, MCP

### Fixed
- [#1305]: Languages: a request without one (no cookie, parameter nor header) in English again, no longer in a previous request's language | bug, localization
- [#1260]: MCP OAuth: the Gemini app's connector can register: up to 10 redirect URIs per client (it registers 6, refused above 5 so far) | testing, MCP
- [#1309]: API: the reference page's health example shows the app's version; `openapi.yaml` served as YAML; the deploy user allowed to upload a large release | bug, API, DevOps
- [#1316]: Users page, OAuth clients: the secret's notice gone with its client's deletion | bug, UI
- [#1320]: MCP OAuth: a client registering with a secret gets one: the Gemini app's connector registers again | bug, MCP
- [#1322]: Users page, OAuth clients: the form reset after a creation, the redirect URIs back to their default | bug, UI

### Security
- [#1296]: Votes: an open survey's votes deleted by its team's owners only | bug, security, votes
- [#1295]: CVE-2026-133763 to 133768, CVE-2026-133770 to 133772: Twig 3.31.1, its advisories (its sandbox, an autoescaping) | enhancement, refactoring

## [1.10.x] - 2026-11-30
Milestones: [V1.10.0](https://github.com/wloche/smileagile/milestone/89), [V1.10.1](https://github.com/wloche/smileagile/milestone/91)
> - [#1262]: Epic: Gemini through Antigravity (agy, the App, the IDE)
> - [#1265]: Epic: Rebranding the users' pages (the list, a user's page, My Profile)

### Added
- [#1175]: MCP: Gemini through Antigravity (its CLI `agy`), tested with a personal access token and with OAuth; its setup in the AI assistants' step-by-step page | MCP, documentation
- [#1228]: Users: the theme picked (dark, light) kept in the profile, set again at sign-in in another browser; signed out, the browser's only, as before | users, UI
- [#1272]: My Profile, AI assistants: a token expiring within 7 days highlighted, one expired in the last 30 days said, each renewed in a click; no deletion | UX, users, MCP
- [#1269]: Users: adding an option to reset the theme back to the device's (System); picked signed out, kept at sign-in | users, UI
- [#1258]: MCP OAuth: Client ID Metadata Documents, an AI assistant connecting with its metadata's address instead of registering a client (Antigravity at every session); the clients never used removed after a week | MCP, security
- [#1261]: MCP: an Antigravity plugin, the MCP server and the 4 skills in one install, signing in without a registration; built and validated, not published yet | MCP, Skills

### Changed
- [#1073]: My Profile on its own page: a section each, a table of contents; the sharing option explained, the unused one hidden; the last sign-in relative | UI, UX, users
- [#1074]: Users administration, a user's page: a header, the actions confirmed first, the roles described, the activity, the profile read only, the deletion apart once inactive | UI, UX, users
- [#1072]: Users administration: the users in tabs with their counts (awaiting activation first, auto-activated to confirm, active, inactive), a row each, its actions confirmed first, a search | UI, UX, users
- [#946]: My Profile, AI assistants: the active tokens by default, the inactive ones (expired or revoked) in a second tab, their counts on the tabs | UX, users, MCP
- [#1271]: The footer's language, signed in: the profile's too (its emails, the next sign-in), one language per user; a guest's, the browser's only, as before | users, localization
- [#1276]: The confirmations (My Profile, the users' administration) in the app's modal, not the browser's box: a title, the item concerned, the action red when it destroys | UI, UX, users

### Fixed
- [#1073]: My Profile: the grey tags (Not connected, a token revoked or expired) readable in the dark theme | bug, UI
- [#1073]: My Profile: a language changed switches the pages at once, not at the next sign-in | bug, users
- [#1274]: Delete my account, a user's deletion: the plan in the future tense ("will be deleted"), not as already done | bug, UX, users
- [#1270]: The navbar no longer overflows on narrower screens: signed in, Pricing, About and Contact in the footer; the burger menu up to 1,216 px | bug, UI
- [#1279]: Phones: no more sideways scroll down to 320 px; the vote page's languages in a selector, its moods in 2 columns, its footer translated (Report an issue) | bug, UI, vote
- [#1292]: MCP OAuth: Claude Code signs in again with its metadata document, its redirect on `localhost` accepted on any port | bug, MCP

## [1.9.x] - 2026-11-24
Milestones: [V1.9.0](https://github.com/wloche/smileagile/milestone/87), [V1.9.1](https://github.com/wloche/smileagile/milestone/88), [V1.9.2](https://github.com/wloche/smileagile/milestone/90)
> - [#1152]: Continuous cleanup, the technical debt
>   - PHPStan, level 6: reduced from 466 errors in 1.8.2's code to 0
>   - Additional security tests: overall from 682 tests and 4060 assertions to 818 tests and 4502 assertions
>   - CI: the tests on every pull request and on `master` (GitHub Actions)

### Added
- [#1142]: CI: the tests on every pull request and on `master` (GitHub Actions), on a database created from `database.sql` | testing, DevOps
- [#1145]: Static analysis: PHPStan at level 6, today's errors in a baseline; `composer phpstan`, and in CI: a new error fails the pull request | refactoring, testing

### Changed
- [#1144]: Dependencies: no `*` version any more, the routine updates; the Docker images on PHP 8.4's latest patch (`--pull`) and Composer 2.11; the autoloader optimized at deploy | security, DevOps
- [#1173]: MCP: the PHP SDK 0.10; a session belongs to the access that opened it, a JSON-RPC batch refused (`-32600`, as MCP since `2025-06-18`) | MCP, DevOps
- [#1146]: Code: strict and declared types in the older classes (every domain; `scripts/source`, `public/index.php`) | refactoring
- [#1217]: Tests: strict and declared types, as the app (Folders: `Core`, `UnitTests`, `IntegrationTests`) | refactoring, testing
- [#1235]: Code: the last 4 PHP files strict (3 scripts out of `scripts/source`, a unit test): every PHP file now; an old SES test script removed (`scripts/aws/aws.php`) | refactoring
- [#1205]: CI: the Docker images' layers cached (GitHub Actions' cache), only what changed rebuilt: a run from about 5 minutes to 2; from scratch once a month | DevOps, testing
- [#1183]: Tests: the HTTP client wraps Guzzle's instead of extending it (final for Guzzle) | refactoring, testing
- [#1150]: Front: jQuery 4, self-hosted (no longer from code.jquery.com); Font Awesome 6.7 | UI, DevOps
- [#1151]: Dependencies: `jimtools/jwt-auth` removed, the login token checked by our own middleware on `lcobucci/jwt`, its issuer too | security, DevOps
- [#1147]: Code: the current style in the older classes (The entities: their constructor the same, declared by `Core\DatabaseEntity`; every domain: the constructors' properties promoted and read-only, the constants typed, the properties' and methods' `_` prefix removed) | refactoring
- [#1148]: Code: no ticket number left in the comments (the classes, templates, scripts, tests and database upgrades), a test fails on a new one (`TicketNumbersTest`) | refactoring, testing
- [#1149]: Code: no TODO left (33: the small ones done, the theme in the user's profile ticketed in #1228, the others answered or stale) nor commented-out code; the deprecated `composer deploy` and an old Docker notebook removed | refactoring
- [#1251]: Static analysis: PHPStan's baseline emptied (15 errors to 0): 10 fixed (dead code, docblocks, types), 5 ignored explicitly with their reason | refactoring
- [#1240]: Emails: built with mjml 5.4.1 (4.12.0 before), without its old dependencies' deprecation warnings (dev, CI); their content labelled for screen readers | DevOps
- [#1254]: Docs: the assets from before the rebranding removed, unused since | refactoring
- [#1248]: Charts: the SVG chart scales to its container (a page, an embedded image), its proportions kept; opened alone, the window's width | enhancement, UI, chart

### Removed
- [#1230]: The planning poker pages, `/views/poker` and its rooms (404): unfinished since 2020, never linked; parked as they were on the `poker-wip` branch | refactoring

### Fixed
- [#809]: Tests: `composer coverage` runs again, delete the `coverages` folder | bug, testing
- [#1179]: Code: PHPStan's first findings fixed, unreachable so far | bug, refactoring
- [#1146]: Departments: saved with all their teams unchecked, their teams detached (an error 500 before, the department's other changes saved) | bug, organization
- [#1146]: Public chart links: a second link asked for a team refused (422), no longer an error 500 | bug, chart
- [#1199]: Tests: an OAuth test no longer fails when a second ticks while its token is written (its lifetime from the server's, within 5 seconds) | bug, testing
- [#1146]: Users: a password mandatory, a text, at the sign up and a password's reset; a password or a profile's name not a text, no longer an error 500 | bug, users
- [#1217]: Tests: a vote changed on a closed survey checked as refused; the test passed if it was accepted (it returned the vote) | bug, testing
- [#1248]: Charts: the downloaded chart's file name without a leading space (" morale.png") | bug, chart
- [#1215]: Code: `Core\Entities`' option `KEEP_INDEXES` has its own value (the app didn't rely on it: unchanged) | bug
- [#1146]: API: a `PATCH` whose body isn't a list of operations, or an operation not an object, refused (400), no longer an error 500; an operation's path not a text refused (416) | bug
- [#1233]: Sign-in: a malformed login cookie (not decodable, f.e. `a.b.c`) cleared, back to the home page, no longer an error 500 on the guest pages and the sign-in page | bug, users
- [#1237]: Profile: the typo "Will be use in a future iteration" | bug
- [#1210]: Localization: a language without translations no longer gets another one (an Italian voter got the vote page in Hindi, a Japanese one in German): the browser's next language, then English; another region of a translated language kept (`fr-CA`: French); the languages asked without translations traced (a notice) | bug, localization, votes
- [#1247]: Users: an account without any role can't be activated, and an active account's last role can't be removed (the user form, the API: a 422): once signed in, every page was refused. An account whose email isn't validated yet: its activation refused too, no longer an error 500. The form's messages no longer hidden under the navbar on a desktop | bug, users

### Security
- [#1146]: Teams: a team's picture set by its upload only; a team created with another team's picture name could delete it at its next upload | security, refactoring
- [#1146]: Teams' owners: an ownership reached by its ID only through its own team; a team's owner could read or delete another team's owners, and become one of its owners (`PUT`), through the address of their own team | security, refactoring
- [#1146]: Departments: a department's teams its owner's only (created, updated); another user's team could be attached, its morale, its surveys' names and votes then shown in the department | security, organization
- [#1146]: Users: a sign up takes its own fields only; a guest could create an account active, its email validated, its plan and the links' token chosen | security, users
- [#1154]: Images: a local image read from `public/` only (the sharing images, the team pictures): a path out of it refused, a `../` or an absolute one | security, refactoring
- [#1244]: Code: the passwords, tokens and secrets out of the stack traces (`#[\SensitiveParameter]`) | security, refactoring
- [#1191]: Teams shared with the peers: a teammate (the same email domain, the owner sharing their teams) reads a shared team and adds it to their list, nothing else, the setting worded so ("see my teams and join them"); they could rename it, create, close or delete its surveys, publish its chart link, add anyone as an owner and remove its owners, also through their AI assistant | security, teams

## [1.8.x] - 2026-11-13
Milestones: [V1.8.0](https://github.com/wloche/smileagile/milestone/85), [V1.8.2](https://github.com/wloche/smileagile/milestone/86)
> - [#1130]: The MCP server, ready for Anthropic's software directory
> - [#1152]: Continuous cleanup, the technical debt

### Added
- [#1131]: MCP: the tools' title in their annotations | MCP, enhancement
- [#1132]: Security: a contact for the vulnerability reports, /.well-known/security.txt | security, enhancement
- [#1133]: MCP directory: a reviewer account with sample data, the example prompts | MCP, documentation
- [#1140]: Admin: reset the directory reviewer's data from the app | MCP, enhancement

### Changed
- [#1134]: Users: a Google sign-up from an AI assistant's connection, active at once; the daily limits lowered | users, onboarding, MCP
- [#1135]: MCP: the rate limit's error, a JSON-RPC error with its retry delay; 60 requests a minute | MCP, security, enhancement
- [#1136]: Documentation: refresh the README | documentation
- [#1159]: Legal pages: a table of contents on the left, as the documentation's; the footer without the old logo, the emails' without quotes | UX, documentation
- [#1143]: Build: the JavaScript minified locally (terser), no longer through an online service | security, DevOps
- [#1165]: Dependencies: the abandoned `tuupola/slim-basic-auth`, unused, removed | DevOps

### Fixed
- [#1116]: UAT: the release zip runs again in its Docker stack (`make uat_image`, `make uat`), the version from Env.php, its credentials outside the repository; the tests check the skills' zips as served | bug, DevOps
- [#1169]: UAT: the version from the last Git tag, as the release zip (`TAG=` for another), the app's database password from the env file; a legal pages' test right on a release too | bug, DevOps
- [#1158]: OAuth: Claude's connections no longer refused by the registration limit per IP, Anthropic's addresses with their own limit | bug, MCP

### Security
- [#1162]: AWS: the instance reachable only through CloudFront, its port open to CloudFront only and a secret header checked by the app; without the secret, the site in maintenance | security, DevOps
- [#1172]: CVE-2026-123792 (`symfony/yaml`, dev only), GHSA-f4rf-6ghj-mhr6 (`mcp/sdk`), GHSA-6prc-h956-hxjq (`symfony/filesystem`), `mcp/sdk` 0.9.0 and Symfony's 8.1.11 | security, DevOps

## [1.7.x] - 2026-10-28
Milestone: [V1.7.0](https://github.com/wloche/smileagile/milestone/84)
> - [#1104]: Upgrading to Keep a Changelog 2.0.0

### Added
- [#1107]: CHANGELOG: use the Security and Removed types | documentation
- [#1119]: CHANGELOG: search a ticket or a text, the accordions opened on a match | UX, enhancement
- [#1122]: CHANGELOG: an "On this page" box, the 1.x series and the 0.x years | UX, enhancement

### Changed
- [#1105]: CHANGELOG: cite Keep a Changelog 2.0.0 in the preamble | documentation
- [#1110]: CHANGELOG: a section per minor's series, `[MAJOR.MINOR.x]` | documentation
- [#1113]: CHANGELOG: date each series with its latest deployment | documentation
- [#1106]: CHANGELOG: resolve the version and issue references (compare links) | documentation
- [#1120]: CHANGELOG: scroll to the release just opened, when the one above closes | UX, enhancement
- [#1117]: CHANGELOG: link the Unreleased section, `[Unreleased]` | documentation
- [#1118]: CHANGELOG: mark the breaking changes, name the versioned interface | documentation
- [#1128]: CHANGELOG: credit the external contributors only, the maintainer by default | documentation

### Fixed
- [#1108]: CHANGELOG: a heading per 0.3.6x version, newest first | documentation

## [1.6.x] - 2026-10-27
Milestones: [V1.6.0](https://github.com/wloche/smileagile/milestone/82), [V1.6.1](https://github.com/wloche/smileagile/milestone/83)
> - Security: AWS EB upgrade
> - [#1085]: Propose skills to ease reusability

### Added
- [#1090]: Skills: Add them to GitHub | Skills, enhancement
- [#1093]: Skills: URL to download the skills | Skills, enhancement
- [#1094]: Skills: Documentation | Skills, documentation, enhancement
- [#1100]: Release: leave the .psd files out of the release zip | DevOps, enhancement

### Changed
- [#1078]: Rebranding: Create a survey | Surveys, UI, UX, enhancement, teams
- [#1097]: Rebranding: Sub header on documentation pages | SEO, Skills, documentation, enhancement

### Removed
- [#1078]: The former page to start a survey, `/views/teams/{id}/surveys` (404): a modal on My teams instead | Surveys, UI, UX

### Fixed
- [#1102]: SEO: the language switch as crawlable links, so the French pages get indexed | SEO, bug, enhancement

### Security
- [#1089]: CVE-2026-109618, CVE-2026-109619: critical PHP core interpreter vulnerabilities, PHP 8.4.27 (the Elastic Beanstalk platform update) | DevOps, bug, security
- [#1087]: Ignore the local secret and credential files | DevOps, bug, security

## [1.5.x] - 2026-10-19
Milestones: [V1.5.0](https://github.com/wloche/smileagile/milestone/80), [V1.5.1](https://github.com/wloche/smileagile/milestone/81)
> - Team pictures are not dependent on Git Repo
> - Registration workflow improvements
> - Contact and support are smileagile.io addresses

### Added
- [#1070]: Users: email the administrators when a new account awaits activation, or was auto-activated | enhancement, messages, onboarding, users
- [#1069]: AWS: receive and answer the smileagile.io emails | DevOps, documentation, messages

### Changed
- [#1071]: Users: auto-activate the Google Workspace sign-ups, with guardrails | enhancement, onboarding, security, users
- [#1081]: Contact and support: the smileagile.io addresses on the pages and in the emails | UX, documentation, enhancement
- [#383]: Team pictures: store them in S3 (production), 1200×630 | DevOps, refactoring, teams
- [#1065]: CloudFront: combine the CSS, the JS, and the images under one `/assets/` prefix, one behavior | DevOps, refactoring

### Fixed
- [#1068]: Sign in from the account workflow lands back on it, not on My teams; welcome a user without a team | UX, bug, onboarding, users

## [1.4.x] - 2026-10-15
Milestones: [V1.4.0](https://github.com/wloche/smileagile/milestone/76), [V1.4.1](https://github.com/wloche/smileagile/milestone/77), [V1.4.2](https://github.com/wloche/smileagile/milestone/78), [V1.4.3](https://github.com/wloche/smileagile/milestone/79)
> - [#990] Rebranding
> - Morale charts refreshed
> - Documentation updated, consistent, and easy to read

### Added
- [#1025]: SEO: the canonical address of every page, richer titles (the brand, what SmileAgile is), the structured data (JSON-LD) | SEO, enhancement
- [#1049]: Demo data: the department "Mythical Creatures", its teams Phoenix, Griffin and Chimère (upgrade 00022) | data-set, enhancement, teams, organizations
- [#997]: Rebranding: upgrade Bulma.io | DevOps, UI, UX, enhancement
- [#991]: Rebranding: the "Agile Serenity" palette, the Inter font, a graphite dark theme replacing Slate | enhancement
- [#993]: Rebranding: a new home page (the value first, how it works, the AI assistants, the anonymity, the FAQ), a simpler navbar (Pricing, About, Contact at the top, Changelog and Report an issue in the footer, "Get Started Free") | enhancement, UI, UX
- [#996]: Rebranding: the AI assistants on the home, a sample conversation preparing a retrospective | enhancement
- [#995]: Rebranding: a FAQ page (every question in full; the home keeps the anonymity and the AI ones, short), the Scrum Master guide linked from the home, the navbar sticky on a desktop | enhancement
- [#1009]: Rebranding: a new logo, a spark in an indigo circle (animated) and "SmileAgile" with "Agile" in indigo, no more image per theme; new favicons (SVG, PNGs, Apple touch icons) | UI, UX
- [#1012]: A sitemap for the search engines (/sitemap.xml): English and French, built from the routes and robots.txt | SEO
- [#1013]: Rebranding: the new logo in the emails (a PNG, retina), their navbar as the website's, the "Agile Serenity" colors | enhancement, UI
- [#1014]: Rebranding: the new social sharing images and custom image and summary on X | enhancement, UI
- [#1017]: Rebranding: "Contact me", an email for the feedback and the ideas, prefilled (English, French): the footer's "by Webmaster", the contact page | enhancement, UX

### Changed
- [#1024]: Rebranding: refresh the About page | SEO, UX, documentation, enhancement
- [#1023]: Rebranding: refresh Contact page; the French translation reviewed page by page | enhancement, localization, UX
- [#1028]: Rebranding: refresh the vote page with its 8 supported languages | enhancement, UX, votes
- [#1032]: Rebranding: refresh the pricing page | SEO, documentation, enhancement
- [#1031]: SEO: About, Contact and Changelog sharing tags, og:locale for the vote languages | SEO, enhancement, localization
- [#994]: Rebranding: 📊 Redesigning the Core Feature: The Morale Chart | UI, UX, enhancement
- [#1038]: Rebranding: refresh the team's comments page, as the morale page | UI, UX, enhancement
- [#992]: Rebranding: 🎨 Visual & Aesthetic Refresh, Hero Section Cleanup | SEO, UI, UX, enhancement
- [#1044]: Rebranding: refresh /views/teams, a team card per team, its morale first | UX, enhancement, teams
- [#1045]: Rebranding: refresh /views/organizations, as the teams' cards and the morale page | UX, enhancement, organization
- [#1041]: Rebranding: refresh the documentation page; "department" everywhere a person reads it in English | SEO, UI, UX, documentation, enhancement
- [#1057]: Rebranding: refresh the Scrum Master step-by-step guide | SEO, UI, UX, documentation, enhancement
- [#1058]: Rebranding: refresh the AI assistants (MCP) step-by-step guide | SEO, UI, UX, documentation, enhancement
- [#1059]: Rebranding: refresh the FAQ | SEO, UI, UX, documentation, enhancement

### Fixed
- [#1036]: Vote: the form flickers before the "already voted" state | UX, bug, votes
- [#1051]: Teams: an administrator can't reach an administered team's settings nor its Export/Import | UX, bug, teams
- [#1054]: Privacy: the documentation, the FAQ and the privacy policy miss the theme cookie and the vote's undo token | bug, documentation, security
- [#1011]: Rebranding: the system theme (light or dark) was not followed without a theme chosen; no more flicker when changing page; Font Awesome self-hosted as CSS and web fonts | bug, UI, UX
- [#1016]: "Report an issue" was a placeholder page: now an email to the support, prefilled to describe the bug (English, French); the page removed; signing in before validating the email leads to the account workflow, no longer to that page | bug, onboarding

## [1.3.x] - 2026-10-13
[Milestone](https://github.com/wloche/smileagile/milestone/74)
> - [#977] Social login: sign up and sign in with Google, then Apple and Microsoft

### Added
- [#978]: Social login with Google: sign up (an admin still activates the account), sign in, link an existing account, My Profile's connected accounts | enhancement, security, users, onboarding
- [#983]: A privacy policy page: what SmileAgile keeps, the cookies, the processors, your rights; linked from the footer (vote page included), the sign up and the Documentation | documentation, security, users, localization
- [#984]: A terms and conditions page, accepted when signing up | documentation, users, onboarding, localization
- [#985]: Delete my own account (My Profile), confirmed with the email: the teams and organizations shared stay with their other owners, the others are deleted after an export offer (in production too); the user is emailed | enhancement, users, security, localization

### Fixed
- [#1000]: My teams: tagging another user's team as a favorite fails (404) for a TEAMS.ADMIN | bug, teams, UI

### Security
- [#981]: A deactivated account kept its web session, personal access tokens and OAuth connectors: now signed out on its next request (the login cookie cleared), its tokens and consents revoked for good; an admin can't deactivate themselves | bug, security, users, MCP

## [1.2.x] - 2026-10-05
Milestones: [V1.2.0](https://github.com/wloche/smileagile/milestone/72), [V1.2.1](https://github.com/wloche/smileagile/milestone/73)
> - [#919] MCP server for SmileAgile: AI assistants (Claude Code, Claude Desktop, claude.ai, Cursor…) read the teams' morale with the user's permissions
> - Personal access tokens (read or write), and OAuth 2.1 for the web connectors
> - MCP server enhancements

### Added
- [#968]: MCP connector: the server describes itself (title, description, icon, website) and gives the assistant its rules (instructions) | enhancement, MCP, UX
- [#974]: MCP step-by-step page: a SmileAgile account with a team comes first | MCP, UX, documentation
- [#920]: MCP phase 0: spike, official PHP SDK on /mcp (go/no-go) | MCP, enhancement
- [#921]: MCP phase 1: personal access tokens | MCP, enhancement, security
- [#922]: MCP phase 2: read-only tools (teams, surveys, aggregated results, morale trend, organizations) | MCP, enhancement, teams, organizations
- [#923]: MCP phase 2: comments tool (untrusted text, access log, API for the admins) | MCP, enhancement, security
- [#924]: MCP phase 3: resources (team chart, documentation) and prompts (retrospective, sprint health check, organization report) | MCP, enhancement
- [#925]: MCP phase 4: write tools for a "write" token (create, close, reopen a survey; create, revoke a public chart link) | MCP, enhancement, security
- [#926]: MCP phase 5: OAuth 2.1 for the web connectors (discovery, dynamic client registration, consent, PKCE) | MCP, enhancement, security
- [#928]: Voters are told who reads their comments, and that they may be analyzed with AI tools (vote page, documentation) | localization, UX, MCP
- [#927]: MCP phase 6: documentation (AI assistants step by step, public) and release (`aws-deployment.md`) | documentation, DevOps, MCP
- [#935]: The MCP texts in French: My Profile, AI assistants (MCP), and the OAuth consent page | translations, localization, MCP
- [#949]: MCP page: a real-world scenario, a sprint with your AI assistant (open the survey, check the participation, close it and prepare the retrospective) | documentation, MCP
- [#951]: Homepage: the AI assistants (MCP) of 1.2, a link to their step by step page, and an FAQ on what they can read | documentation, UX, MCP, SEO

### Fixed
- [#967]: MCP get_team: owners sharing a name looked duplicated; each owner now comes with their user ID (never the email) | bug, MCP, teams
- [#966]: Accents shown double-encoded (`AmÃ©lie`), and what latin1 can't hold (Cyrillic, Hindi, emoji…) saved as `?`: the production database was latin1; database version 19 converts it to utf8mb4 and repairs the text | bug, users, teams, MCP
- [#965]: Team vote statistics (My teams, the MCP get_team tool) ignored the closed surveys without votes: null or a wrong minimum and average | bug, Surveys, MCP, analytics
- [#964]: OAuth: `/oauth/authorize` failed (`Invalid key supplied`), systemd altering the private key's `\n`; the key can now be stored base64-encoded, and an invalid one gets a clear error | bug, DevOps, MCP, security
- [#948]: The link to vote was hard-coded to www.smileagile.io (My teams, the MCP create_survey tool): it now points to the environment serving the request, f.e. localhost in dev | bug, Surveys, MCP
- [#954]: Emails not sent in production: the SES domain identity was `FAILED` since a DNS error (fixed in SES); `aws-deployment.md` describes the emails through SES, the checks and the fix | bug, documentation, DevOps

### Security
- [#932]: Fixed a leak on forgotten password feature | bug, security, users
- [#916]: Revoked public chart links kept working until they expired | bug, security, teams, chart
- [#942]: Open redirect: the login page followed any back_uri (e.g. `?back_uri=//evil.example`) | bug, security

## [1.1.x] - 2026-09-30
[Milestone](https://github.com/wloche/smileagile/milestone/71)
> - PHP 8.3 to PHP 8.4
> - MySQL 8.0.42 to 8.4.9
> - PHPUnit 10.5 to 13: attributes instead of annotations
> - twig/extensions (abandoned): replaced by phpmyadmin/twig-i18n-extension
> - tuupola/slim-jwt-auth (abandoned): replaced by jimtools/jwt-auth
> - All the languages are translated again, not only English and French
> - Carries over all 1.0.0 tickets

### Added
- [#890] `GET /.well-known/appspecific/com.chrome.devtools.json`: 404 | enhancement

### Changed
- [#784] Supporting (AWS Graviton) PHP 8.3 | DevOps
- [#784] `mjml` pinned to 4.12.0, with a Docker fallback when mjml isn't installed (`composer emails`) | DevOps
- [#784] Supporting (AWS Graviton) PHP 8.4 | DevOps
- [#784] Dependencies upgraded: `Slim 4.15`, `Twig 3`, `lcobucci/jwt 5`, `Monolog 3`, `Guzzle 8`, `PHPMailer 7`, `php-svg 0.16`, `PHPUnit 13` | DevOps
- [#784] `composer.lock` is committed and part of the release zip: the tested versions are deployed | DevOps
- [#870] `PDOException: SQLSTATE[08004] [1040] Too many connections` | bug
- [#873] Investigate RDS drastic price increase | DevOps
- [#884] Supporting AWS PHP 8.4 | DevOps
- [#888] `MySQL 8.0` is past its end of standard support on RDS (DEV) | DevOps
- [#897] `MySQL 8.0` is past its end of standard support on RDS (PROD) | DevOps

### Fixed
- [#872] [Action required] Update Your Amazon RDS and Amazon Aurora SSL/TLS Certificates by August 22, 2024 DevOps | DevOps
- [#867] [ 4/14] RUN pecl install xdebug: install failed | bug
- [#875] Email validation bug users | bug users
- [#879] `make build` is failing | DevOps
- [#784] German, Spanish, Hindi, Russian, Serbian and Telugu pages were displayed in English (missing system locales) | bug localization
- [#784] PHP 8.4 deprecations: `ArrayAccess`/`Iterator` return types, implicitly nullable parameters | bug
- [#784] PHP documentation: the class diagram failed on a class without namespace | bug
- [#784] `mysql` client in the dev container: `ERROR 2026 (HY000): TLS/SSL error` | DevOps
- [#887] Restoring the prod database | DevOps
- [#893] Make build: .elasticbeanstalk/config.yml used hardcoded path | DevOps, bug
- [#900] `AclMiddleware`: `max-age` was sent as a header of its own instead of `Cache-Control: max-age=N`; protected pages and the pages of a logged in user are `private, no-store`; the guest pages `Vary: Cookie` | bug, security
- [#904] `GET /health` was a 500 when the database is not reachable: it answers `503` with the report, `is_under_maintenance` is `null` (unknown) | bug, DevOps
- [#908] PHP 8.4: implicitly nullable parameters are deprecated (`AppExtension`, `SurveyPattern`, `TransNode`) | refactoring
- [#910] `aws-deployment.md`: a restricted IAM user to deploy, instead of the root user | documentation, DevOps
- [#913] Creating a survey was a 500 for a team with a `%%LAST+N%%` survey pattern and a previous survey: `TypeError` in `SurveyPattern` (`str_replace()` with an int); the text around the placeholder is literal in the regular expression (`preg_quote()`) | bug, UI
- [#865] OG tags of the votes page: the image of a team without picture was empty (the site root), it is the default image of the site; `og:image` is an absolute URL; `og:site_name` | bug, UI

### Security
- [#902] The JWT was decoded without verifying its signature (public chart link, `AclMiddleware`, `UserProfile`): `Auth\Jwt::parse()` verifies it; dead code removed from `Auth\Jwt` (`_getRoles()`, `withDb()`) | bug, security
- [#906] `Acl::PRIVILEGE_GUEST_LOCAL` trusted the `Host` header (`SERVER_NAME`): it checks the network peer (loopback); `/backdoor/info` and `/backdoor/password` are `Acl::PRIVILEGE_GUEST_LOCAL`, they were public | bug, security
- [#929] `GET /api/teams` returns the teams checked by the ACL, as `GET /api/organizations` does. The lists (API and pages) follow the roles: `TEAMS.ADMIN` gets all the teams, `ORGANIZATIONS.ADMIN` all the organizations, the other users their own ones only | bug, security

## [1.0.x] - 2024-08-16 [YANKED]
[Milestone](https://github.com/wloche/smileagile/milestone/70)
> - ~~Bugfixes on emails~~ => v1.1.0
> - **MySQL 5.7 to MySQL 8.0 upgrade**: This one was done on AWS only, no application updates
> - ~~PHP 7.4 to PHP 8.3~~ => v1.1.0
> - ~~PHPUnit 8 to 10.5~~ => v1.1.0
> - ~~twig/extensions: replaced by symfony/twig-bridge~~ => v1.1.0

### Added
- [#873] Investigate RDS drastic price increase | DevOps
- [#784] Supporting (AWS Graviton) PHP 8.3 | DevOps
- [#870] PDOException: SQLSTATE[08004] [1040] Too many connections | bug
- [#879] `make build` is failing | DevOps

### Fixed
- [#872] [Action required] Update Your Amazon RDS and Amazon Aurora SSL/TLS Certificates by August 22, 2024 DevOps | DevOps
- [#867] [ 4/14] RUN pecl install xdebug: install failed | bug
- [#875] Email validation bug users | bug users

## [0.68.x] - 2023-06-11
[Milestone](https://github.com/wloche/smileagile/milestone/69)
> - Bugfix on user deletion + French localization
> - Happy BDay to me!!

### Added
- [#855] mél => Courriel | localization
- [#859] Service not running on Apple M1 | DevOps

### Fixed
- [#854] Cannot delete a user (PROD) | bug, users
- [#862] User email validation: BE works but UI hangs | bug, users

## [0.67.x] - 2022-10-25
[Milestone](https://github.com/wloche/smileagile/milestone/68)
> - Publish a chart publicly (via API only)

### Added
- [#838] [API] Publish a chart publicly | chart, teams

## [0.66.x] - 2022-10-12
[Milestone](https://github.com/wloche/smileagile/milestone/67)
> - SEO on the changelog
> - User XP updates around the survey + UI fixes
> - Celebrating 2 years at [SpotOn](https://www.spoton.com/)!

### Added
- [#827] Changelog: localize the release day | documentation, SEO
- [#835] Changelog: Changelog: auto article:published_time | documentation, SEO
- [#832] Save a team no longer redirect to the list | bug, teams
- [#840] Make the survey creation/closure faster! | Surveys
- [#842] Can re-open a survey! | Surveys
- [#844] Discard the confirm dialog on survey closure | Surveys

### Fixed
- [#833] Follow-up on dark/light logo | bug, UI
- [#845] Review the active team | bug, teams, UI

## [0.65.x] - 2022-09-29
[Milestone](https://github.com/wloche/smileagile/milestone/66)
> - Can delete a User
> - Referenced/categorized by Zscaler
> - Mandate PHP 7.4 (Already using it for quite some time!)

### Added
- [#312] Can delete a User | enhancement, users
- [#823] 403-Forbidden when using Zscaler security (big thanks @Jmeza081 for pinpointing it) by @Jmeza081 | security
- [#811] Mandate PHP 7.4 | DevOps, security

### Changed
- [#809] Increase Code Coverage _(WIP)_ | enhancement, refactoring
- [#690] Upgrade lcobucci/jwt to version 4.0.4 or later (via #811) | DevOps, security

### Fixed
- [#820] Dark mode: logo | bug, UI
- [#825] Cannot remove all roles on a user | bug, users
- [#830] Production failure: cannot login | bug, DevOps, security, users

## [0.64.x] - 2022-09-01
[Milestone](https://github.com/wloche/smileagile/milestone/65)
> - Dark mode!

### Added
- [#803] Dark Mode support | enhancement, UI

### Changed
- [#807] Amazon Linux 2/3.3.13 is Deprecated | DevOps

### Fixed
- [#812] CSS not passing with v0.64.0!! | bug, UI
- [#814] Dark Mode support: debug on initial load | bug, UI

## [0.63.x] - 2022-08-22
[Milestone](https://github.com/wloche/smileagile/milestone/64)
> - Re-Vote!

### Added
- [#612] Generate an SVG for the happiness chart | chart, enhancement
- [#359] Possible to "undo" a vote | enhancement, votes

### Fixed
- [#798] Get locales no longer work | bug, DevOps
- [#797] Change webmaster@smileagile.com | bug, DevOps

## [0.62.x] - 2022-06-19
[Milestone](https://github.com/wloche/smileagile/milestone/63)
> - Maintenance

### Changed
- [#792] Update jQuery | DevOps
- [#794] AWS ELB error: Severe status on health | DevOps

## [0.61.x] - 2022-06-19
[Milestone](https://github.com/wloche/smileagile/milestone/62)
> - Finalize AWS Graviton
> - Instead of the open the link, copy the survey URL

### Added
- [#780] Auto schema update: get_database-version.sh | DevOps
- [#613] Instead of the open the link, copy the survey link | enhancement, Surveys

### Fixed
- [#789] JS Minifiy error | bug, DevOps

## [0.60.x] - 2022-05-25
[Milestone](https://github.com/wloche/smileagile/milestone/61)
> - Send messages (emails) to users
> - Forced migration to AWS Graviton!

### Added
- [#774] Create an API to store and send messages | messages, users
- [#584] AWS: upgrade to PHP 7.4, done via #623 | DevOps

### Fixed
- [#772] Deployment script not up to date | bug, DevOps
- [#776] prod env screwed up :( | bug, DevOps

## [0.59.x] - 2022-05-20
[Milestone](https://github.com/wloche/smileagile/milestone/60)
> - Run on AWS Graviton platform (Prep work)

### Added
- [#623] AWS: Your environment is using a deprecated platform branch (bis!) _(WIP)_ | DevOps, refactoring
- [#362] Service is in maintenance | DevOps, enhancement
- [#762] UI enhancement on changelog | documentation, UI
- [#764] CRUD on /settings | DevOps, enhancement

## [0.58.x] - 2022-04-14
[Milestone](https://github.com/wloche/smileagile/milestone/59)
> - Dev environment fully operational

### Added
- [#743] Refactor the docker compose for dev | DevOps, onboarding
- [#745] Follow-up for dev env | DevOps, onboarding
- [#748] Improve Test Coverage | testing
- [#751] Add advise on email during registration | documentation, enhancement, users

### Changed
- [#752] Update homepage wording | documentation

## [0.57.x] - 2022-02-14
[Milestone](https://github.com/wloche/smileagile/milestone/58)
> - Happy Valentines'!
> - Image for a SpotOn team
> - Docker image for UAT: 100% passing

### Added
- [#728] Make /health resilient | bug, DevOps
- [#735] Make Tests passing in Docker | DevOps, testing
- [#723] Add a team image | data-set, teams

### Changed
- [#718] build a docker image for tests _(WIP)_ | DevOps

## [0.56.x] - 2022-02-07
[Milestone](https://github.com/wloche/smileagile/milestone/57)
> - Images for a SpotOn teams

### Added
- [#720] Add SpotOn team images | data-set, teams
- [#718] build a docker image for tests _(WIP)_ | DevOps

## [0.55.x] - 2022-02-04
[Milestone](https://github.com/wloche/smileagile/milestone/56)
> - Image for a SpotOn team

### Added
- [#712] Add a team image for WCL@SpotOn | data-set, teams
- [#708] Playing around Dockerfiles: bundle the app via a container | DevOps

## [0.54.x] - 2022-01-06
[Milestone](https://github.com/wloche/smileagile/milestone/55)
> - Add a parameter to combine orgs chars within the same/consecutive weeks

### Added
- [#702] Add a parameter to combine orgs chars within the same/consecutive weeks | chart, enhancement, organization

### Fixed
- [#705] Organization 2 weeks aggregation: X axis is wrong | bug, chart, organization

## [0.53.x] - 2022-01-03
[Milestone](https://github.com/wloche/smileagile/milestone/54)
> - !!Happy New Year!!
> - No longer adds a note on missed podium
> - You can share your teams within your company!

### Changed
- [#691] Discard the "miss the podium" message | votes

### Added
- [#685] Setting to allow team co-ownership within the same company | enhancement, teams
- [#693] Add teams that are shared by teammates | enhancement, teams

### Fixed
- [#700] (v0.53.1) My profile update error when coming from home | bug, users

## [0.52.x] - 2021-12-13
[Milestone](https://github.com/wloche/smileagile/milestone/53)
> - A user can update her/his profile.

### Added
- [#687] I can update my user profile | enhancement, users

## [0.51.x] - 2021-12-13
[Milestone](https://github.com/wloche/smileagile/milestone/52)
> - Implementing CRUD API on organizations.

### Added
- [#674] Implements `GET /api/organizations` | enhancement, organization
- [#676] Implements `DELETE /api/organizations` | enhancement, organization
- [#679] See my profile | enhancement, users
- [#681] An organization owner can edit the attached teams | enhancement, organization
- [#407] EPIC: Can manage an organization via the web site | organization, teams

## [0.50.x] - 2021-11-12
[Milestone](https://github.com/wloche/smileagile/milestone/51)
> - Explain the pricing strategy to come: propose a sponsorship. Discarding any pricing plan on user accounts.

### Changed
- [#672] Discard the step 3 from the registration | users

## [0.49.x] - 2021-10-11
[Milestone](https://github.com/wloche/smileagile/milestone/50)
> - Bug bix on favorite teams
> - Celebrating 1 year at [SpotOn](https://www.spoton.com/)!

### Fixed
- [#665] All teams are reported as "Single Owner" | bug, teams, users
- [#666] Tagging a team as favorite not working for all users | bug, teams, users
- [#670] Broken Javascripts | bug, DevOps

## [0.48.x] - 2021-09-13
[Milestone](https://github.com/wloche/smileagile/milestone/49)
> - Got too many teams (because of the organizations), flag your favorite ones to rank them up!

### Added
- [#626] Teams can be tagged as favorite | enhancement, teams

### Fixed
- [#663] Be resilient on wrong JWT format | bug, security

## [0.47.x] - 2021-09-09
[Milestone](https://github.com/wloche/smileagile/milestone/48)
> - It's possible to tweak the charts: /views/teams/:team_id/chart?nb_sprints=15

### Added
- [#656] No longer hard code the last 10 sprints/surveys | charts
- [#657] Add icon for Core team data-set teams | data-set, teams

## [0.46.x] - 2021-09-02
[Milestone](https://github.com/wloche/smileagile/milestone/47)
> - Removed the AWS registration Watch Out message
> - Expose supported languages (fixed)

### Added
- [#615] Removed the AWS registration message when signing up [#602] by @3ythan | users

### Fixed
- [#645] Cannot see errors in production | bug
- [#629] Expose supported languages by the platform | localization, refactoring

## [0.45.x] - 2021-08-26
[Milestone](https://github.com/wloche/smileagile/milestone/46)
> - Roles and permissions refactoring, Adding ADMIN
> - Expose supported languages by the platform

### Added
- [#630] Refactor the roles as constants | documentation, refactoring, security
- [#632] Create and expose the ADMIN role | security, users
- [#629] Expose supported languages by the platform | localization, refactoring
- [#170] \Auth\Acl::PRIVILEGE_GUEST as default permission | refactoring, security
- [#634] Cleanup the logs | refactoring
- [#639] Add icon for Omnichannel team and discard ext-exif dependency | data-set, teams, UX

### Fixed
- [#641] PHP Deprecated after Lcobucci\JWT upgrade | bug, refactoring

## [0.44.x] - 2021-08-19
[Milestone](https://github.com/wloche/smileagile/milestone/45)
> - Follow-up on UI to create an organization
> - Prefixing the answers with the scoring (0 to 5). Thanks Michael for your feedback!

### Added
- [#622] Manage dupe errors on orgs creation | bug, organization
- [#627] Add the scoring in front of the answers | votes

## [0.43.x] - 2021-08-01
[Milestone](https://github.com/wloche/smileagile/milestone/44)
> - Adding the UI to create an organization

### Added
- [#619] Organization creation via the UI | enhancement, organization

## [0.42.x] - 2021-03-29
[Milestone](https://github.com/wloche/smileagile/milestone/43)
> - Note on registration to make sure the newcomer already is known from AWS
> - Add a (missing!) check on team_id <> survey

### Added
- [#602] Note on registration to make sure the newcomer already is known from AWS by @3ythan | documentation, users
- [#594] Create a docker setup | DevOps, enhancement

### Fixed
- [#597] No team_id <> survey check | bug, security
- [#605] Fixing screenshots on the documentation by @3ythan | bug, documentation
- [#607] Docker image doesn't allow fr_FR | locale, bug, localization
- [#592] Example teams fail | bug, data-set
- [#590] The initial User has not enough rights | bug, data-set
- [#588] PHP Error reported on writing coverage file | bug
- [#586] Support XCode 3.x | bug

## [0.41.x] - 2020-09-03
[Milestone](https://github.com/wloche/smileagile/milestone/42)
> - Large rework of the teams' list.
> - Optimizations based on Lighthouse's report
> - UX and UI tweaks

### Added
- [#546] Adding E2E tests on HTML pages | enhancement, testing
- [#552] Provide the "escape" shortcut on modals | UX, enhancement, teams
- [#403] Make the Team screen better on small screens | UI, enhancement, teams
- [#562] Show the # of votes on the last survey | enhancement, teams
- [#568] Show the teams and organizations a user owns | enhancement, organization, teams, users

### Changed
- [#543] Fixes Lighthouse's report | DevOps, enhancement, refactoring
- [#549] Update Bulma | UI, enhancement, refactoring
- [#555] Eliminate render-blocking resources | UI, enhancement, refactoring
- [#556] Update documentation | documentation

### Fixed
- [#548] UI / HTML consistency | UI, bug, enhancement, refactoring
- [#558] Undefined index: HTTP_USER_AGENT | DevOps, bug

## [0.40.x] - 2020-07-16
[Milestone](https://github.com/wloche/smileagile/milestone/41)
> Allow deletion of a survey with no votes

### Added
- [#539] Button to export/import surveys and votes | enhancement, teams

### Changed
- [#536] Allow deletion of a survey with no votes | enhancement, Surveys

## [0.39.x] - 2020-07-10
[Milestone](https://github.com/wloche/smileagile/milestone/40)
> Team creation debugging (Thx a lot [Phil](https://www.linkedin.com/in/philip-jones-03938190/) for that!)

### Fixed
- [#534] Cannot create a team! | bug, teams

## [0.38.x] - 2020-07-05
[Milestone](https://github.com/wloche/smileagile/milestone/39)
> Rewarding the first 3 voters

### Added
- [#523] Rewarding the first 3 voters | UX, enhancement, votes

## [0.37.x] - 2020-07-05
[Milestone](https://github.com/wloche/smileagile/milestone/38)
> "Forgot your password?" flow

### Added
- [#338] Add a link "Forgot your password?" | UI, security

### Changed
- [#526]Tech Debt: refactoring | refactoring

### Fixed
- [#524] French translation | bug, documentation, translations
- [#522] JS error on MSIE 11 | bug

## [0.36.x] - 2020-06-25
[Milestone](https://github.com/wloche/smileagile/milestone/37)
> API to add an organization

### Added
- [#514] API POST /api/organizations | enhancement, organization

### Changed
- [#492] Update the YAML extension on release | DevOps, enhancement

### Fixed
- [#512] health endpoint | DevOps, bug
- [#518] HTML error on MSIE 11 | bug

## [0.35.x] - 2020-06-24
[Milestone](https://github.com/wloche/smileagile/milestone/36)
> Allow multiple owners on a team

### Added
- [#169] Allow multiple team owners | enhancement, teams
- [#479] Tests on co-owners | enhancement
- [#482] Teams in the list are unsorted | enhancement, organization, teams
- [#485] REST API on ownership owner to a team | enhancement, teams
- [#485] REST API on ownership owner to a team | enhancement, teams
- [#473] What's in it for me (thx a lot [Joel Bancroft-Connors](https://www.linkedin.com/in/joelbc) for the tip) | enhancement, teams
- [#438] Email focus on the login page | UX, enhancement
- [#497] Get the code coverage from Functional Tests | enhancement, testing
- [#499] Aggregate code coverage from Functional Tests and Unit Tests | enhancement, testing

### Fixed
- [#488] Typo on the homepage! | bug, documentation
- [#476] Can access a protected page even after the JWT is expired | bug, security
- [#504] Cannot deploy 0.35.0 | bug, DevOps

## [0.34.x] - 2020-06-07
[Milestone](https://github.com/wloche/smileagile/milestone/35)
> Changelog: nicer layout

### Added
- [#461] Changelog: nicer layout | organization

## [0.33.x] - 2020-06-02
[Milestone](https://github.com/wloche/smileagile/milestone/34)
> Edit an organization

### Added
- [#449] Edit an organization | organization
- [#458] Change log | documentation
- [#460] Discard any price information | documentation, SEO
- [#468] Add og metas to changelog | SEO

### Fixed
- [#451] Fail-over on team picture | bug, teams
- [#463] Typo: Contact-me | bug, documentation
- [#464] Wording: remove "over" in "how happy were you over the previous week?" | bug, Surveys, documentation


## [0.32.x] - 2020-04-25
[Milestone](https://github.com/wloche/smileagile/milestone/33)
> List the organizations

### Added
- [#446] [Organization] List | organization

### Fixed
- [#410] 404 errors no longer handled properly | bug


## [0.31.x] - 2020-04-21
[Milestone](https://github.com/wloche/smileagile/milestone/32)
> Debug user registration and team creation

### Added
- [#421] [Organization] ACLs enhancement organization | enhancement, organization

### Fixed
- [#439] User's registration is failing | bug
- [#442] Cannot create a team | bug, teams


## [0.30.x] - 2020-04-17 [YANKED]
[Milestone](https://github.com/wloche/smileagile/milestone/31)
> Hardcoded wording based on sprints
> Mount an EFS as a shared container

### Fixed
- [#436] Hardcoded wording based on sprints (bis) | Surveys, UI, bug


## [0.29.x] - 2020-04-17
[Milestone](https://github.com/wloche/smileagile/milestone/30)
> Hardcoded wording based on sprints
> Import Data to replicate a team
> Mount an EFS as a shared container

### Added
- [#428] Import Data | DevOps, enhancement

### Fixed
- [#425] When updating the valid_from on surveys, discrepancies appear | Surveys, bug
- [#405] Hardcoded wording based on sprints | Surveys, UX, enhancement


## [0.28.x] - 2020-04-08
[Milestone](https://github.com/wloche/smileagile/milestone/29)
> Update name and valid_from of a survey

### Added
- [#419] Can update/patch the name of a survey | Surveys, enhancement
- [#415] Can update/patch the valid_from of a survey | Surveys, enhancement


## [0.27.x] - 2020-04-08
[Milestone](https://github.com/wloche/smileagile/milestone/28)
> Organizations: implement the charts

### Added
- [#416] On 401 error on /apis, do not show the login page | refactoring
- [#408] [Organization] Implement chart | organization
- [#384] [Organization] Create the tables | enhancement, organization, teams

### Changed
- [#416] On 401 error on /apis, do not show the login page | refactoring

### Fixed
- [#348] PHP Warning logs in prod | DevOps, bug
- [#142] 401 should not redirect to the view on API calls | bug

## [0.26.x] - 2020-04-05
[Milestone](https://github.com/wloche/smileagile/milestone/27)
> Ease comments export
> Debug the vote stats
> Use webmaster@smileagile.com which works

### Added
- [#398] Use eb deploy command | DevOps

### Changed
- [#389] Refactoring of Assets | refactoring
- [#387] Enhance the comments experience | enhancement

### Fixed
- [#354] Stats on surveys | bug
- [#386] Put back personal email on the footer! | SEO, bug, documentation


## [0.25.x] - 2020-03-27
[Milestone](https://github.com/wloche/smileagile/milestone/26)
> Export data

## [0.24.x] - 2020-03-26
[Milestone](https://github.com/wloche/smileagile/milestone/25)
> Add an image to the teams

## [0.23.x] - 2020-02-29
[Milestone](https://github.com/wloche/smileagile/milestone/24)
> Doc "step by step" for SM

## [0.22.x] - 2020-02-26
[Milestone](https://github.com/wloche/smileagile/milestone/23)
> Twitter contact + Debug initial survey

## [0.21.x] - 2020-02-23
[Milestone](https://github.com/wloche/smileagile/milestone/22)
> Send emails to the user to validate the email and confirm the account validation

## [0.20.x] - 2020-02-19
[Milestone](https://github.com/wloche/smileagile/milestone/21)
> Unblock just registered users

## [0.19.x] - 2020-02-19 [YANKED]
[Milestone](https://github.com/wloche/smileagile/milestone/20)
> Propose a simple way to change language
> UI refactoring on the Survey creation
> Use OG metas

## [0.18.x] - 2020-01-22
[Milestone](https://github.com/wloche/smileagile/milestone/19)
> Token session is secured and HTTP only, use CDN again

## [0.17.x] - 2020-01-16
[Milestone](https://github.com/wloche/smileagile/milestone/18)
> Minimize the JS+CSS. Add ETag and Expires and static files

## [0.16.x] - 2020-01-16
[Milestone](https://github.com/wloche/smileagile/milestone/17)
> SEO optimizations

## [0.15.x] - 2020-01-09
[Milestone](https://github.com/wloche/smileagile/milestone/16)
> Translations focus and auto-promotion

### Added
- [#230] Hindi and Telugu translations by @v-Muddu | translations

### Changed
- [#233] Russian translations updated by @ezmeev | translations

## [0.14.x] - 2020-01-08
[Milestone](https://github.com/wloche/smileagile/milestone/15)
> See the comments on votes, Dashboard with all my teams, Documentation to prepare a launch

## [0.13.x] - 2019-12-14
[Milestone](https://github.com/wloche/smileagile/milestone/14)
> Make the site back again!

## [0.12.x] - 2019-12-13 [YANKED]
[Milestone](https://github.com/wloche/smileagile/milestone/13)
> Implement HTTPS

## [0.11.x] - 2019-12-11
[Milestone](https://github.com/wloche/smileagile/milestone/12)
> - Permissions: authorizations, a logout button
> - HTTPS on AWS
> - Surveys: the votes count on the open ones, a better helper to create one

## [0.10.x] - 2019-12-11
[Milestone](https://github.com/wloche/smileagile/milestone/11)
> Provide a helper when creating a survey

## [0.9.x] - 2019-11-06
[Milestone](https://github.com/wloche/smileagile/milestone/10)
> Web View to create a survey

## [0.8.x] - 2019-11-02
[Milestone](https://github.com/wloche/smileagile/milestone/9)
> Implement the translations on the Vote view (the only one so far!)

### Changed
- [#82] Russian translations improved by @ezmeev | translations

## [0.7.x] - 2019-10-29
[Milestone](https://github.com/wloche/smileagile/milestone/8)
> Enhance the charts with few surveys UI Refactoring

## [0.6.x] - 2019-10-02
[Milestone](https://github.com/wloche/smileagile/milestone/7)
> Provide a web page to vote!

## [0.5.x] - 2019-10-02
[Milestone](https://github.com/wloche/smileagile/milestone/5)
> Refactoring the Voting endpoint (no longer use the query parameters)

## [0.4.x] - 2019-09-23
[Milestone](https://github.com/wloche/smileagile/milestone/1)
> Can create a new team (w/o SQL file!!). Enforce sanitizing the data on voting

## [0.3.x] - 2019-09-23
[Milestone](https://github.com/wloche/smileagile/milestone/2)
> - Make sure happiness and comment parameters are valid (INT from 0 to 5, and comment is 500 chars max)
> - Implement the Counts on Votes
> - First release to be published for a team test!! Create a new sprint Teammates can vote Close the sprint Check out the (wonderful) chart

[Unreleased]: https://github.com/wloche/smileagile/compare/v1.16.2...HEAD
[1.16.x]: https://github.com/wloche/smileagile/compare/v1.15.1...v1.16.2
[1.15.x]: https://github.com/wloche/smileagile/compare/v1.14.1...v1.15.1
[1.14.x]: https://github.com/wloche/smileagile/compare/v1.13.0...v1.14.1
[1.13.x]: https://github.com/wloche/smileagile/compare/v1.12.1...v1.13.0
[1.12.x]: https://github.com/wloche/smileagile/compare/v1.11.4...v1.12.1
[1.11.x]: https://github.com/wloche/smileagile/compare/v1.10.1...v1.11.4
[1.10.x]: https://github.com/wloche/smileagile/compare/v1.9.2...v1.10.1
[1.9.x]: https://github.com/wloche/smileagile/compare/v1.8.2...v1.9.2
[1.8.x]: https://github.com/wloche/smileagile/compare/v1.7.0...v1.8.2
[1.7.x]: https://github.com/wloche/smileagile/compare/v1.6.1...v1.7.0
[1.6.x]: https://github.com/wloche/smileagile/compare/v1.5.1...v1.6.1
[1.5.x]: https://github.com/wloche/smileagile/compare/v1.4.3...v1.5.1
[1.4.x]: https://github.com/wloche/smileagile/compare/v1.3.0...v1.4.3
[1.3.x]: https://github.com/wloche/smileagile/compare/v1.2.2...v1.3.0
[1.2.x]: https://github.com/wloche/smileagile/compare/v1.1.7...v1.2.2
[1.1.x]: https://github.com/wloche/smileagile/compare/v1.0.0...v1.1.7
[1.0.x]: https://github.com/wloche/smileagile/compare/v0.68.0...v1.0.0
[0.68.x]: https://github.com/wloche/smileagile/compare/v0.67.0...v0.68.0
[0.67.x]: https://github.com/wloche/smileagile/compare/v0.66.0...v0.67.0
[0.66.x]: https://github.com/wloche/smileagile/compare/V0.65.0...v0.66.0
[0.65.x]: https://github.com/wloche/smileagile/compare/v0.64.3...V0.65.0
[0.64.x]: https://github.com/wloche/smileagile/compare/v0.63.0...v0.64.3
[0.63.x]: https://github.com/wloche/smileagile/compare/v0.62.0...v0.63.0
[0.62.x]: https://github.com/wloche/smileagile/compare/v0.61.1...v0.62.0
[0.61.x]: https://github.com/wloche/smileagile/compare/v0.60.1...v0.61.1
[0.60.x]: https://github.com/wloche/smileagile/compare/v0.59.2...v0.60.1
[0.59.x]: https://github.com/wloche/smileagile/compare/v0.58.0...v0.59.2
[0.58.x]: https://github.com/wloche/smileagile/compare/v0.57.1...v0.58.0
[0.57.x]: https://github.com/wloche/smileagile/compare/v0.56.0...v0.57.1
[0.56.x]: https://github.com/wloche/smileagile/compare/v0.55.0...v0.56.0
[0.55.x]: https://github.com/wloche/smileagile/releases/tag/v0.55.0
[0.54.x]: https://github.com/wloche/smileagile/milestone/55
[0.53.x]: https://github.com/wloche/smileagile/milestone/54
[0.52.x]: https://github.com/wloche/smileagile/milestone/53
[0.51.x]: https://github.com/wloche/smileagile/milestone/52
[0.50.x]: https://github.com/wloche/smileagile/milestone/51
[0.49.x]: https://github.com/wloche/smileagile/milestone/50
[0.48.x]: https://github.com/wloche/smileagile/milestone/49
[0.47.x]: https://github.com/wloche/smileagile/milestone/48
[0.46.x]: https://github.com/wloche/smileagile/milestone/47
[0.45.x]: https://github.com/wloche/smileagile/milestone/46
[0.44.x]: https://github.com/wloche/smileagile/milestone/45
[0.43.x]: https://github.com/wloche/smileagile/milestone/44
[0.42.x]: https://github.com/wloche/smileagile/milestone/43
[0.41.x]: https://github.com/wloche/smileagile/compare/v0.40...v0.41
[0.40.x]: https://github.com/wloche/smileagile/compare/v0.39...v0.40
[0.39.x]: https://github.com/wloche/smileagile/compare/v0.38...v0.39
[0.38.x]: https://github.com/wloche/smileagile/compare/v0.37...v0.38
[0.37.x]: https://github.com/wloche/smileagile/compare/v0.36...v0.37
[0.36.x]: https://github.com/wloche/smileagile/compare/v0.35...v0.36
[0.35.x]: https://github.com/wloche/smileagile/compare/v0.34...v0.35
[0.34.x]: https://github.com/wloche/smileagile/compare/v0.33...v0.34
[0.33.x]: https://github.com/wloche/smileagile/compare/v0.32...v0.33
[0.32.x]: https://github.com/wloche/smileagile/compare/v0.31...v0.32
[0.31.x]: https://github.com/wloche/smileagile/compare/v0.30...v0.31
[0.30.x]: https://github.com/wloche/smileagile/compare/v0.29...v0.30
[0.29.x]: https://github.com/wloche/smileagile/compare/v0.28...v0.29
[0.28.x]: https://github.com/wloche/smileagile/compare/v0.27...v0.28
[0.27.x]: https://github.com/wloche/smileagile/compare/v0.26...v0.27
[0.26.x]: https://github.com/wloche/smileagile/compare/v0.25...v0.26
[0.25.x]: https://github.com/wloche/smileagile/compare/v0.24...v0.25
[0.24.x]: https://github.com/wloche/smileagile/compare/v0.23...v0.24
[0.23.x]: https://github.com/wloche/smileagile/compare/v0.22...v0.23
[0.22.x]: https://github.com/wloche/smileagile/compare/v0.21...v0.22
[0.21.x]: https://github.com/wloche/smileagile/compare/v0.20...v0.21
[0.20.x]: https://github.com/wloche/smileagile/compare/v0.19...v0.20
[0.19.x]: https://github.com/wloche/smileagile/compare/v0.18...v0.19
[0.18.x]: https://github.com/wloche/smileagile/compare/v0.17...v0.18
[0.17.x]: https://github.com/wloche/smileagile/compare/v0.16...v0.17
[0.16.x]: https://github.com/wloche/smileagile/compare/v0.15...v0.16
[0.15.x]: https://github.com/wloche/smileagile/compare/v0.14...v0.15
[0.14.x]: https://github.com/wloche/smileagile/compare/v0.13...v0.14
[0.13.x]: https://github.com/wloche/smileagile/compare/v0.12...v0.13
[0.12.x]: https://github.com/wloche/smileagile/compare/v0.11...v0.12
[0.11.x]: https://github.com/wloche/smileagile/releases/tag/v0.11
[0.10.x]: https://github.com/wloche/smileagile/milestone/11
[0.9.x]: https://github.com/wloche/smileagile/compare/V0.8...v0.9
[0.8.x]: https://github.com/wloche/smileagile/compare/v0.7.0...V0.8
[0.7.x]: https://github.com/wloche/smileagile/compare/v0.6.0...v0.7.0
[0.6.x]: https://github.com/wloche/smileagile/compare/v0.5.2...v0.6.0
[0.5.x]: https://github.com/wloche/smileagile/compare/v0.4.1...v0.5.2
[0.4.x]: https://github.com/wloche/smileagile/compare/v0.3.63...v0.4.1
[0.3.x]: https://github.com/wloche/smileagile/releases/tag/v0.3.63
[#1430]: https://github.com/wloche/smileagile/issues/1430
[#1426]: https://github.com/wloche/smileagile/issues/1426
[#1423]: https://github.com/wloche/smileagile/issues/1423
[#1419]: https://github.com/wloche/smileagile/issues/1419
[#1415]: https://github.com/wloche/smileagile/issues/1415
[#1414]: https://github.com/wloche/smileagile/issues/1414
[#1413]: https://github.com/wloche/smileagile/issues/1413
[#1406]: https://github.com/wloche/smileagile/issues/1406
[#1405]: https://github.com/wloche/smileagile/issues/1405
[#1404]: https://github.com/wloche/smileagile/issues/1404
[#1402]: https://github.com/wloche/smileagile/issues/1402
[#1401]: https://github.com/wloche/smileagile/issues/1401
[#1399]: https://github.com/wloche/smileagile/issues/1399
[#1393]: https://github.com/wloche/smileagile/issues/1393
[#1391]: https://github.com/wloche/smileagile/issues/1391
[#1390]: https://github.com/wloche/smileagile/issues/1390
[#1389]: https://github.com/wloche/smileagile/issues/1389
[#1388]: https://github.com/wloche/smileagile/issues/1388
[#1385]: https://github.com/wloche/smileagile/issues/1385
[#1379]: https://github.com/wloche/smileagile/issues/1379
[#1375]: https://github.com/wloche/smileagile/issues/1375
[#1372]: https://github.com/wloche/smileagile/issues/1372
[#1370]: https://github.com/wloche/smileagile/issues/1370
[#1369]: https://github.com/wloche/smileagile/issues/1369
[#1368]: https://github.com/wloche/smileagile/issues/1368
[#1362]: https://github.com/wloche/smileagile/issues/1362
[#1358]: https://github.com/wloche/smileagile/issues/1358
[#1356]: https://github.com/wloche/smileagile/issues/1356
[#1354]: https://github.com/wloche/smileagile/issues/1354
[#1348]: https://github.com/wloche/smileagile/issues/1348
[#1345]: https://github.com/wloche/smileagile/issues/1345
[#1342]: https://github.com/wloche/smileagile/issues/1342
[#1341]: https://github.com/wloche/smileagile/issues/1341
[#1338]: https://github.com/wloche/smileagile/issues/1338
[#1336]: https://github.com/wloche/smileagile/issues/1336
[#1334]: https://github.com/wloche/smileagile/issues/1334
[#1333]: https://github.com/wloche/smileagile/issues/1333
[#1332]: https://github.com/wloche/smileagile/issues/1332
[#1330]: https://github.com/wloche/smileagile/issues/1330
[#1325]: https://github.com/wloche/smileagile/issues/1325
[#1322]: https://github.com/wloche/smileagile/issues/1322
[#1320]: https://github.com/wloche/smileagile/issues/1320
[#1318]: https://github.com/wloche/smileagile/issues/1318
[#1316]: https://github.com/wloche/smileagile/issues/1316
[#1313]: https://github.com/wloche/smileagile/issues/1313
[#1312]: https://github.com/wloche/smileagile/issues/1312
[#1309]: https://github.com/wloche/smileagile/issues/1309
[#1305]: https://github.com/wloche/smileagile/issues/1305
[#1302]: https://github.com/wloche/smileagile/issues/1302
[#1301]: https://github.com/wloche/smileagile/issues/1301
[#1298]: https://github.com/wloche/smileagile/issues/1298
[#1297]: https://github.com/wloche/smileagile/issues/1297
[#1296]: https://github.com/wloche/smileagile/issues/1296
[#1295]: https://github.com/wloche/smileagile/issues/1295
[#1292]: https://github.com/wloche/smileagile/issues/1292
[#1291]: https://github.com/wloche/smileagile/issues/1291
[#1288]: https://github.com/wloche/smileagile/issues/1288
[#1279]: https://github.com/wloche/smileagile/issues/1279
[#1276]: https://github.com/wloche/smileagile/issues/1276
[#1274]: https://github.com/wloche/smileagile/issues/1274
[#1272]: https://github.com/wloche/smileagile/issues/1272
[#1271]: https://github.com/wloche/smileagile/issues/1271
[#1270]: https://github.com/wloche/smileagile/issues/1270
[#1269]: https://github.com/wloche/smileagile/issues/1269
[#1265]: https://github.com/wloche/smileagile/issues/1265
[#1262]: https://github.com/wloche/smileagile/issues/1262
[#1261]: https://github.com/wloche/smileagile/issues/1261
[#1260]: https://github.com/wloche/smileagile/issues/1260
[#1259]: https://github.com/wloche/smileagile/issues/1259
[#1258]: https://github.com/wloche/smileagile/issues/1258
[#1254]: https://github.com/wloche/smileagile/issues/1254
[#1251]: https://github.com/wloche/smileagile/issues/1251
[#1248]: https://github.com/wloche/smileagile/issues/1248
[#1247]: https://github.com/wloche/smileagile/issues/1247
[#1244]: https://github.com/wloche/smileagile/issues/1244
[#1240]: https://github.com/wloche/smileagile/issues/1240
[#1237]: https://github.com/wloche/smileagile/issues/1237
[#1235]: https://github.com/wloche/smileagile/issues/1235
[#1233]: https://github.com/wloche/smileagile/issues/1233
[#1230]: https://github.com/wloche/smileagile/issues/1230
[#1228]: https://github.com/wloche/smileagile/issues/1228
[#1217]: https://github.com/wloche/smileagile/issues/1217
[#1215]: https://github.com/wloche/smileagile/issues/1215
[#1213]: https://github.com/wloche/smileagile/issues/1213
[#1212]: https://github.com/wloche/smileagile/issues/1212
[#1210]: https://github.com/wloche/smileagile/issues/1210
[#1205]: https://github.com/wloche/smileagile/issues/1205
[#1199]: https://github.com/wloche/smileagile/issues/1199
[#1191]: https://github.com/wloche/smileagile/issues/1191
[#1185]: https://github.com/wloche/smileagile/issues/1185
[#1183]: https://github.com/wloche/smileagile/issues/1183
[#1179]: https://github.com/wloche/smileagile/issues/1179
[#1175]: https://github.com/wloche/smileagile/issues/1175
[#1173]: https://github.com/wloche/smileagile/issues/1173
[#1172]: https://github.com/wloche/smileagile/issues/1172
[#1169]: https://github.com/wloche/smileagile/issues/1169
[#1165]: https://github.com/wloche/smileagile/issues/1165
[#1162]: https://github.com/wloche/smileagile/issues/1162
[#1159]: https://github.com/wloche/smileagile/issues/1159
[#1158]: https://github.com/wloche/smileagile/issues/1158
[#1154]: https://github.com/wloche/smileagile/issues/1154
[#1152]: https://github.com/wloche/smileagile/issues/1152
[#1151]: https://github.com/wloche/smileagile/issues/1151
[#1150]: https://github.com/wloche/smileagile/issues/1150
[#1149]: https://github.com/wloche/smileagile/issues/1149
[#1148]: https://github.com/wloche/smileagile/issues/1148
[#1147]: https://github.com/wloche/smileagile/issues/1147
[#1146]: https://github.com/wloche/smileagile/issues/1146
[#1145]: https://github.com/wloche/smileagile/issues/1145
[#1144]: https://github.com/wloche/smileagile/issues/1144
[#1143]: https://github.com/wloche/smileagile/issues/1143
[#1142]: https://github.com/wloche/smileagile/issues/1142
[#1140]: https://github.com/wloche/smileagile/issues/1140
[#1136]: https://github.com/wloche/smileagile/issues/1136
[#1135]: https://github.com/wloche/smileagile/issues/1135
[#1134]: https://github.com/wloche/smileagile/issues/1134
[#1133]: https://github.com/wloche/smileagile/issues/1133
[#1132]: https://github.com/wloche/smileagile/issues/1132
[#1131]: https://github.com/wloche/smileagile/issues/1131
[#1130]: https://github.com/wloche/smileagile/issues/1130
[#1128]: https://github.com/wloche/smileagile/issues/1128
[#1122]: https://github.com/wloche/smileagile/issues/1122
[#1120]: https://github.com/wloche/smileagile/issues/1120
[#1119]: https://github.com/wloche/smileagile/issues/1119
[#1118]: https://github.com/wloche/smileagile/issues/1118
[#1117]: https://github.com/wloche/smileagile/issues/1117
[#1116]: https://github.com/wloche/smileagile/issues/1116
[#1113]: https://github.com/wloche/smileagile/issues/1113
[#1110]: https://github.com/wloche/smileagile/issues/1110
[#1108]: https://github.com/wloche/smileagile/issues/1108
[#1107]: https://github.com/wloche/smileagile/issues/1107
[#1106]: https://github.com/wloche/smileagile/issues/1106
[#1105]: https://github.com/wloche/smileagile/issues/1105
[#1104]: https://github.com/wloche/smileagile/issues/1104
[#1102]: https://github.com/wloche/smileagile/issues/1102
[#1100]: https://github.com/wloche/smileagile/issues/1100
[#1097]: https://github.com/wloche/smileagile/issues/1097
[#1094]: https://github.com/wloche/smileagile/issues/1094
[#1093]: https://github.com/wloche/smileagile/issues/1093
[#1092]: https://github.com/wloche/smileagile/issues/1092
[#1091]: https://github.com/wloche/smileagile/issues/1091
[#1090]: https://github.com/wloche/smileagile/issues/1090
[#1089]: https://github.com/wloche/smileagile/issues/1089
[#1087]: https://github.com/wloche/smileagile/issues/1087
[#1085]: https://github.com/wloche/smileagile/issues/1085
[#1084]: https://github.com/wloche/smileagile/issues/1084
[#1081]: https://github.com/wloche/smileagile/issues/1081
[#1078]: https://github.com/wloche/smileagile/issues/1078
[#1076]: https://github.com/wloche/smileagile/issues/1076
[#1074]: https://github.com/wloche/smileagile/issues/1074
[#1073]: https://github.com/wloche/smileagile/issues/1073
[#1072]: https://github.com/wloche/smileagile/issues/1072
[#1071]: https://github.com/wloche/smileagile/issues/1071
[#1070]: https://github.com/wloche/smileagile/issues/1070
[#1069]: https://github.com/wloche/smileagile/issues/1069
[#1068]: https://github.com/wloche/smileagile/issues/1068
[#1065]: https://github.com/wloche/smileagile/issues/1065
[#1059]: https://github.com/wloche/smileagile/issues/1059
[#1058]: https://github.com/wloche/smileagile/issues/1058
[#1057]: https://github.com/wloche/smileagile/issues/1057
[#1054]: https://github.com/wloche/smileagile/issues/1054
[#1051]: https://github.com/wloche/smileagile/issues/1051
[#1049]: https://github.com/wloche/smileagile/issues/1049
[#1045]: https://github.com/wloche/smileagile/issues/1045
[#1044]: https://github.com/wloche/smileagile/issues/1044
[#1041]: https://github.com/wloche/smileagile/issues/1041
[#1038]: https://github.com/wloche/smileagile/issues/1038
[#1036]: https://github.com/wloche/smileagile/issues/1036
[#1032]: https://github.com/wloche/smileagile/issues/1032
[#1031]: https://github.com/wloche/smileagile/issues/1031
[#1028]: https://github.com/wloche/smileagile/issues/1028
[#1025]: https://github.com/wloche/smileagile/issues/1025
[#1024]: https://github.com/wloche/smileagile/issues/1024
[#1023]: https://github.com/wloche/smileagile/issues/1023
[#1017]: https://github.com/wloche/smileagile/issues/1017
[#1016]: https://github.com/wloche/smileagile/issues/1016
[#1014]: https://github.com/wloche/smileagile/issues/1014
[#1013]: https://github.com/wloche/smileagile/issues/1013
[#1012]: https://github.com/wloche/smileagile/issues/1012
[#1011]: https://github.com/wloche/smileagile/issues/1011
[#1009]: https://github.com/wloche/smileagile/issues/1009
[#1000]: https://github.com/wloche/smileagile/issues/1000
[#997]: https://github.com/wloche/smileagile/issues/997
[#996]: https://github.com/wloche/smileagile/issues/996
[#995]: https://github.com/wloche/smileagile/issues/995
[#994]: https://github.com/wloche/smileagile/issues/994
[#993]: https://github.com/wloche/smileagile/issues/993
[#992]: https://github.com/wloche/smileagile/issues/992
[#991]: https://github.com/wloche/smileagile/issues/991
[#990]: https://github.com/wloche/smileagile/issues/990
[#985]: https://github.com/wloche/smileagile/issues/985
[#984]: https://github.com/wloche/smileagile/issues/984
[#983]: https://github.com/wloche/smileagile/issues/983
[#982]: https://github.com/wloche/smileagile/issues/982
[#981]: https://github.com/wloche/smileagile/issues/981
[#978]: https://github.com/wloche/smileagile/issues/978
[#977]: https://github.com/wloche/smileagile/issues/977
[#974]: https://github.com/wloche/smileagile/issues/974
[#968]: https://github.com/wloche/smileagile/issues/968
[#967]: https://github.com/wloche/smileagile/issues/967
[#966]: https://github.com/wloche/smileagile/issues/966
[#965]: https://github.com/wloche/smileagile/issues/965
[#964]: https://github.com/wloche/smileagile/issues/964
[#954]: https://github.com/wloche/smileagile/issues/954
[#951]: https://github.com/wloche/smileagile/issues/951
[#949]: https://github.com/wloche/smileagile/issues/949
[#948]: https://github.com/wloche/smileagile/issues/948
[#946]: https://github.com/wloche/smileagile/issues/946
[#942]: https://github.com/wloche/smileagile/issues/942
[#935]: https://github.com/wloche/smileagile/issues/935
[#932]: https://github.com/wloche/smileagile/issues/932
[#929]: https://github.com/wloche/smileagile/issues/929
[#928]: https://github.com/wloche/smileagile/issues/928
[#927]: https://github.com/wloche/smileagile/issues/927
[#926]: https://github.com/wloche/smileagile/issues/926
[#925]: https://github.com/wloche/smileagile/issues/925
[#924]: https://github.com/wloche/smileagile/issues/924
[#923]: https://github.com/wloche/smileagile/issues/923
[#922]: https://github.com/wloche/smileagile/issues/922
[#921]: https://github.com/wloche/smileagile/issues/921
[#920]: https://github.com/wloche/smileagile/issues/920
[#919]: https://github.com/wloche/smileagile/issues/919
[#916]: https://github.com/wloche/smileagile/issues/916
[#913]: https://github.com/wloche/smileagile/issues/913
[#910]: https://github.com/wloche/smileagile/issues/910
[#908]: https://github.com/wloche/smileagile/issues/908
[#906]: https://github.com/wloche/smileagile/issues/906
[#904]: https://github.com/wloche/smileagile/issues/904
[#902]: https://github.com/wloche/smileagile/issues/902
[#900]: https://github.com/wloche/smileagile/issues/900
[#897]: https://github.com/wloche/smileagile/issues/897
[#893]: https://github.com/wloche/smileagile/issues/893
[#890]: https://github.com/wloche/smileagile/issues/890
[#889]: https://github.com/wloche/smileagile/issues/889
[#888]: https://github.com/wloche/smileagile/issues/888
[#887]: https://github.com/wloche/smileagile/issues/887
[#884]: https://github.com/wloche/smileagile/issues/884
[#879]: https://github.com/wloche/smileagile/issues/879
[#875]: https://github.com/wloche/smileagile/issues/875
[#873]: https://github.com/wloche/smileagile/issues/873
[#872]: https://github.com/wloche/smileagile/issues/872
[#870]: https://github.com/wloche/smileagile/issues/870
[#867]: https://github.com/wloche/smileagile/issues/867
[#865]: https://github.com/wloche/smileagile/issues/865
[#862]: https://github.com/wloche/smileagile/issues/862
[#859]: https://github.com/wloche/smileagile/issues/859
[#855]: https://github.com/wloche/smileagile/issues/855
[#854]: https://github.com/wloche/smileagile/issues/854
[#850]: https://github.com/wloche/smileagile/issues/850
[#845]: https://github.com/wloche/smileagile/issues/845
[#844]: https://github.com/wloche/smileagile/issues/844
[#842]: https://github.com/wloche/smileagile/issues/842
[#840]: https://github.com/wloche/smileagile/issues/840
[#838]: https://github.com/wloche/smileagile/issues/838
[#835]: https://github.com/wloche/smileagile/issues/835
[#833]: https://github.com/wloche/smileagile/issues/833
[#832]: https://github.com/wloche/smileagile/issues/832
[#830]: https://github.com/wloche/smileagile/issues/830
[#827]: https://github.com/wloche/smileagile/issues/827
[#825]: https://github.com/wloche/smileagile/issues/825
[#823]: https://github.com/wloche/smileagile/issues/823
[#820]: https://github.com/wloche/smileagile/issues/820
[#814]: https://github.com/wloche/smileagile/issues/814
[#812]: https://github.com/wloche/smileagile/issues/812
[#811]: https://github.com/wloche/smileagile/issues/811
[#809]: https://github.com/wloche/smileagile/issues/809
[#807]: https://github.com/wloche/smileagile/issues/807
[#803]: https://github.com/wloche/smileagile/issues/803
[#798]: https://github.com/wloche/smileagile/issues/798
[#797]: https://github.com/wloche/smileagile/issues/797
[#794]: https://github.com/wloche/smileagile/issues/794
[#792]: https://github.com/wloche/smileagile/issues/792
[#789]: https://github.com/wloche/smileagile/issues/789
[#784]: https://github.com/wloche/smileagile/issues/784
[#780]: https://github.com/wloche/smileagile/issues/780
[#776]: https://github.com/wloche/smileagile/issues/776
[#774]: https://github.com/wloche/smileagile/issues/774
[#772]: https://github.com/wloche/smileagile/issues/772
[#766]: https://github.com/wloche/smileagile/issues/766
[#764]: https://github.com/wloche/smileagile/issues/764
[#762]: https://github.com/wloche/smileagile/issues/762
[#752]: https://github.com/wloche/smileagile/issues/752
[#751]: https://github.com/wloche/smileagile/issues/751
[#748]: https://github.com/wloche/smileagile/issues/748
[#745]: https://github.com/wloche/smileagile/issues/745
[#743]: https://github.com/wloche/smileagile/issues/743
[#735]: https://github.com/wloche/smileagile/issues/735
[#728]: https://github.com/wloche/smileagile/issues/728
[#723]: https://github.com/wloche/smileagile/issues/723
[#720]: https://github.com/wloche/smileagile/issues/720
[#718]: https://github.com/wloche/smileagile/issues/718
[#712]: https://github.com/wloche/smileagile/issues/712
[#708]: https://github.com/wloche/smileagile/issues/708
[#705]: https://github.com/wloche/smileagile/issues/705
[#702]: https://github.com/wloche/smileagile/issues/702
[#700]: https://github.com/wloche/smileagile/issues/700
[#693]: https://github.com/wloche/smileagile/issues/693
[#691]: https://github.com/wloche/smileagile/issues/691
[#690]: https://github.com/wloche/smileagile/issues/690
[#687]: https://github.com/wloche/smileagile/issues/687
[#685]: https://github.com/wloche/smileagile/issues/685
[#681]: https://github.com/wloche/smileagile/issues/681
[#679]: https://github.com/wloche/smileagile/issues/679
[#676]: https://github.com/wloche/smileagile/issues/676
[#674]: https://github.com/wloche/smileagile/issues/674
[#672]: https://github.com/wloche/smileagile/issues/672
[#670]: https://github.com/wloche/smileagile/issues/670
[#666]: https://github.com/wloche/smileagile/issues/666
[#665]: https://github.com/wloche/smileagile/issues/665
[#663]: https://github.com/wloche/smileagile/issues/663
[#657]: https://github.com/wloche/smileagile/issues/657
[#656]: https://github.com/wloche/smileagile/issues/656
[#645]: https://github.com/wloche/smileagile/issues/645
[#641]: https://github.com/wloche/smileagile/issues/641
[#639]: https://github.com/wloche/smileagile/issues/639
[#634]: https://github.com/wloche/smileagile/issues/634
[#632]: https://github.com/wloche/smileagile/issues/632
[#630]: https://github.com/wloche/smileagile/issues/630
[#629]: https://github.com/wloche/smileagile/issues/629
[#627]: https://github.com/wloche/smileagile/issues/627
[#626]: https://github.com/wloche/smileagile/issues/626
[#623]: https://github.com/wloche/smileagile/issues/623
[#622]: https://github.com/wloche/smileagile/issues/622
[#619]: https://github.com/wloche/smileagile/issues/619
[#615]: https://github.com/wloche/smileagile/issues/615
[#613]: https://github.com/wloche/smileagile/issues/613
[#612]: https://github.com/wloche/smileagile/issues/612
[#607]: https://github.com/wloche/smileagile/issues/607
[#605]: https://github.com/wloche/smileagile/issues/605
[#602]: https://github.com/wloche/smileagile/issues/602
[#597]: https://github.com/wloche/smileagile/issues/597
[#594]: https://github.com/wloche/smileagile/issues/594
[#592]: https://github.com/wloche/smileagile/issues/592
[#590]: https://github.com/wloche/smileagile/issues/590
[#588]: https://github.com/wloche/smileagile/issues/588
[#586]: https://github.com/wloche/smileagile/issues/586
[#584]: https://github.com/wloche/smileagile/issues/584
[#579]: https://github.com/wloche/smileagile/issues/579
[#568]: https://github.com/wloche/smileagile/issues/568
[#562]: https://github.com/wloche/smileagile/issues/562
[#558]: https://github.com/wloche/smileagile/issues/558
[#556]: https://github.com/wloche/smileagile/issues/556
[#555]: https://github.com/wloche/smileagile/issues/555
[#552]: https://github.com/wloche/smileagile/issues/552
[#549]: https://github.com/wloche/smileagile/issues/549
[#548]: https://github.com/wloche/smileagile/issues/548
[#546]: https://github.com/wloche/smileagile/issues/546
[#543]: https://github.com/wloche/smileagile/issues/543
[#539]: https://github.com/wloche/smileagile/issues/539
[#537]: https://github.com/wloche/smileagile/issues/537
[#536]: https://github.com/wloche/smileagile/issues/536
[#534]: https://github.com/wloche/smileagile/issues/534
[#526]: https://github.com/wloche/smileagile/issues/526
[#524]: https://github.com/wloche/smileagile/issues/524
[#523]: https://github.com/wloche/smileagile/issues/523
[#522]: https://github.com/wloche/smileagile/issues/522
[#518]: https://github.com/wloche/smileagile/issues/518
[#514]: https://github.com/wloche/smileagile/issues/514
[#512]: https://github.com/wloche/smileagile/issues/512
[#504]: https://github.com/wloche/smileagile/issues/504
[#499]: https://github.com/wloche/smileagile/issues/499
[#497]: https://github.com/wloche/smileagile/issues/497
[#492]: https://github.com/wloche/smileagile/issues/492
[#488]: https://github.com/wloche/smileagile/issues/488
[#485]: https://github.com/wloche/smileagile/issues/485
[#482]: https://github.com/wloche/smileagile/issues/482
[#479]: https://github.com/wloche/smileagile/issues/479
[#476]: https://github.com/wloche/smileagile/issues/476
[#473]: https://github.com/wloche/smileagile/issues/473
[#468]: https://github.com/wloche/smileagile/issues/468
[#464]: https://github.com/wloche/smileagile/issues/464
[#463]: https://github.com/wloche/smileagile/issues/463
[#461]: https://github.com/wloche/smileagile/issues/461
[#460]: https://github.com/wloche/smileagile/issues/460
[#458]: https://github.com/wloche/smileagile/issues/458
[#451]: https://github.com/wloche/smileagile/issues/451
[#449]: https://github.com/wloche/smileagile/issues/449
[#446]: https://github.com/wloche/smileagile/issues/446
[#442]: https://github.com/wloche/smileagile/issues/442
[#439]: https://github.com/wloche/smileagile/issues/439
[#438]: https://github.com/wloche/smileagile/issues/438
[#436]: https://github.com/wloche/smileagile/issues/436
[#428]: https://github.com/wloche/smileagile/issues/428
[#425]: https://github.com/wloche/smileagile/issues/425
[#421]: https://github.com/wloche/smileagile/issues/421
[#419]: https://github.com/wloche/smileagile/issues/419
[#416]: https://github.com/wloche/smileagile/issues/416
[#415]: https://github.com/wloche/smileagile/issues/415
[#410]: https://github.com/wloche/smileagile/issues/410
[#408]: https://github.com/wloche/smileagile/issues/408
[#407]: https://github.com/wloche/smileagile/issues/407
[#405]: https://github.com/wloche/smileagile/issues/405
[#403]: https://github.com/wloche/smileagile/issues/403
[#398]: https://github.com/wloche/smileagile/issues/398
[#389]: https://github.com/wloche/smileagile/issues/389
[#387]: https://github.com/wloche/smileagile/issues/387
[#386]: https://github.com/wloche/smileagile/issues/386
[#384]: https://github.com/wloche/smileagile/issues/384
[#383]: https://github.com/wloche/smileagile/issues/383
[#362]: https://github.com/wloche/smileagile/issues/362
[#359]: https://github.com/wloche/smileagile/issues/359
[#354]: https://github.com/wloche/smileagile/issues/354
[#348]: https://github.com/wloche/smileagile/issues/348
[#338]: https://github.com/wloche/smileagile/issues/338
[#312]: https://github.com/wloche/smileagile/issues/312
[#251]: https://github.com/wloche/smileagile/issues/251
[#233]: https://github.com/wloche/smileagile/issues/233
[#230]: https://github.com/wloche/smileagile/issues/230
[#170]: https://github.com/wloche/smileagile/issues/170
[#169]: https://github.com/wloche/smileagile/issues/169
[#142]: https://github.com/wloche/smileagile/issues/142
[#115]: https://github.com/wloche/smileagile/issues/115
[#114]: https://github.com/wloche/smileagile/issues/114
[#82]: https://github.com/wloche/smileagile/issues/82
[#78]: https://github.com/wloche/smileagile/issues/78
