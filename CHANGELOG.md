# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/2.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Each section covers a minor version and its patches (`1.6.x`: 1.6.0, 1.6.1…), dated with its latest release; the
exact version is in the tags (`vX.Y.Z`) and the site's footer.
The version covers the interfaces other programs rely on: the MCP server's tools (their names, parameters and
results) and the API, not the web pages. A new major version may break them, a new minor adds to them; an entry that
breaks them starts with **Breaking:**.


## [Unreleased]
- [#437]: Provide 2FA | security

## [1.6.x] - 2026-10-27
Milestones: [V1.6.0](https://github.com/wloche/team_happiness_service/milestone/82), [V1.6.1](https://github.com/wloche/team_happiness_service/milestone/83), [V1.6.2](https://github.com/wloche/team_happiness_service/milestone/84)
> - Security: AWS EB upgrade
> - [#1085]: Propose skills to ease reusability
> - [#1104]: Upgrading to Keep a Changelog 2.0.0

### Added
- [#1090]: Skills: Add them to GitHub by @wloche | Skills, enhancement
- [#1093]: Skills: URL to download the skills by @wloche | Skills, enhancement
- [#1094]: Skills: Documentation by @wloche | Skills, documentation, enhancement
- [#1100]: Release: leave the .psd files out of the release zip by @wloche | DevOps, enhancement
- [#1107]: CHANGELOG: use the Security and Removed types by @wloche | documentation
- [#1119]: CHANGELOG: search a ticket or a text, the accordions opened on a match by @wloche | UX, enhancement
- [#1122]: CHANGELOG: an "On this page" box, the 1.x series and the 0.x years by @wloche | UX, enhancement

### Changed
- [#1105]: CHANGELOG: cite Keep a Changelog 2.0.0 in the preamble by @wloche | documentation
- [#1110]: CHANGELOG: a section per minor's series, `[MAJOR.MINOR.x]` by @wloche | documentation
- [#1113]: CHANGELOG: date each series with its latest deployment by @wloche | documentation
- [#1106]: CHANGELOG: resolve the version and issue references (compare links) by @wloche | documentation
- [#1120]: CHANGELOG: scroll to the release just opened, when the one above closes by @wloche | UX, enhancement
- [#1117]: CHANGELOG: link the Unreleased section, `[Unreleased]` by @wloche | documentation
- [#1118]: CHANGELOG: mark the breaking changes, name the versioned interface by @wloche | documentation
- [#1078]: Rebranding: Create a survey by @wloche | Surveys, UI, UX, enhancement, teams
- [#1097]: Rebranding: Sub header on documentation pages by @wloche | SEO, Skills, documentation, enhancement

### Removed
- [#1078]: The former page to start a survey, `/views/teams/{id}/surveys` (404): a modal on My teams instead by @wloche | Surveys, UI, UX

### Fixed
- [#1102]: SEO: the language switch as crawlable links, so the French pages get indexed by @wloche | SEO, bug, enhancement
- [#1108]: CHANGELOG: a heading per 0.3.6x version, newest first by @wloche | documentation

### Security
- [#1089]: CVE-2026-109618, CVE-2026-109619: critical PHP core interpreter vulnerabilities, PHP 8.4.27 (the Elastic Beanstalk platform update) by @wloche | DevOps, bug, security
- [#1087]: Ignore the local secret and credential files by @wloche | DevOps, bug, security

## [1.5.x] - 2026-10-19
Milestones: [V1.5.0](https://github.com/wloche/team_happiness_service/milestone/80), [V1.5.1](https://github.com/wloche/team_happiness_service/milestone/81)
> - Team pictures are not dependent on Git Repo
> - Registration workflow improvements
> - Contact and support are smileagile.io addresses

### Added
- [#1070]: Users: email the administrators when a new account awaits activation, or was auto-activated by @wloche | enhancement, messages, onboarding, users
- [#1069]: AWS: receive and answer the smileagile.io emails by @wloche | DevOps, documentation, messages

### Changed
- [#1071]: Users: auto-activate the Google Workspace sign-ups, with guardrails by @wloche | enhancement, onboarding, security, users
- [#1081]: Contact and support: the smileagile.io addresses on the pages and in the emails by @wloche | UX, documentation, enhancement
- [#383]: Team pictures: store them in S3 (production), 1200×630 by @wloche | DevOps, refactoring, teams
- [#1065]: CloudFront: combine the CSS, the JS, and the images under one `/assets/` prefix, one behavior by @wloche | DevOps, refactoring

### Fixed
- [#1068]: Sign in from the account workflow lands back on it, not on My teams; welcome a user without a team by @wloche | UX, bug, onboarding, users

## [1.4.x] - 2026-10-15
Milestones: [V1.4.0](https://github.com/wloche/team_happiness_service/milestone/76), [V1.4.1](https://github.com/wloche/team_happiness_service/milestone/77), [V1.4.2](https://github.com/wloche/team_happiness_service/milestone/78), [V1.4.3](https://github.com/wloche/team_happiness_service/milestone/79)
> - [#990] Rebranding
> - Morale charts refreshed
> - Documentation updated, consistent, and easy to read

### Added
- [#1025]: SEO: the canonical address of every page, richer titles (the brand, what SmileAgile is), the structured data (JSON-LD) by @wloche | SEO, enhancement
- [#1049]: Demo data: the department "Mythical Creatures", its teams Phoenix, Griffin and Chimère (upgrade 00022) by @wloche | data-set, enhancement, teams, organizations
- [#997]: Rebranding: upgrade Bulma.io by @wloche | DevOps, UI, UX, enhancement
- [#991]: Rebranding: the "Agile Serenity" palette, the Inter font, a graphite dark theme replacing Slate by @wloche | enhancement
- [#993]: Rebranding: a new home page (the value first, how it works, the AI assistants, the anonymity, the FAQ), a simpler navbar (Pricing, About, Contact at the top, Changelog and Report an issue in the footer, "Get Started Free") by @wloche | enhancement, UI, UX
- [#996]: Rebranding: the AI assistants on the home, a sample conversation preparing a retrospective by @wloche | enhancement
- [#995]: Rebranding: a FAQ page (every question in full; the home keeps the anonymity and the AI ones, short), the Scrum Master guide linked from the home, the navbar sticky on a desktop by @wloche | enhancement
- [#1009]: Rebranding: a new logo, a spark in an indigo circle (animated) and "SmileAgile" with "Agile" in indigo, no more image per theme; new favicons (SVG, PNGs, Apple touch icons) by @wloche | UI, UX
- [#1012]: A sitemap for the search engines (/sitemap.xml): English and French, built from the routes and robots.txt @wloche | SEO
- [#1013]: Rebranding: the new logo in the emails (a PNG, retina), their navbar as the website's, the "Agile Serenity" colors by @wloche | enhancement, UI
- [#1014]: Rebranding: the new social sharing images and custom image and summary on X by @wloche | enhancement, UI
- [#1017]: Rebranding: "Contact me", an email for the feedback and the ideas, prefilled (English, French): the footer's "by Webmaster", the contact page by @wloche | enhancement, UX

### Changed
- [#1024]: Rebranding: refresh the About page by @wloche | SEO, UX, documentation, enhancement
- [#1023]: Rebranding: refresh Contact page; the French translation reviewed page by page by @wloche | enhancement, localization, UX
- [#1028]: Rebranding: refresh the vote page with its 8 supported languages by @wloche | enhancement, UX, votes
- [#1032]: Rebranding: refresh the pricing page by @wloche | SEO, documentation, enhancement
- [#1031]: SEO: About, Contact and Changelog sharing tags, og:locale for the vote languages by @wloche | SEO, enhancement, localization
- [#994]: Rebranding: 📊 Redesigning the Core Feature: The Morale Chart by @wloche | UI, UX, enhancement
- [#1038]: Rebranding: refresh the team's comments page, as the morale page by @wloche | UI, UX, enhancement
- [#992]: Rebranding: 🎨 Visual & Aesthetic Refresh, Hero Section Cleanup by @wloche | SEO, UI, UX, enhancement
- [#1044]: Rebranding: refresh /views/teams, a team card per team, its morale first by @wloche | UX, enhancement, teams
- [#1045]: Rebranding: refresh /views/organizations, as the teams' cards and the morale page by @wloche | UX, enhancement, organization
- [#1041]: Rebranding: refresh the documentation page; "department" everywhere a person reads it in English by @wloche | SEO, UI, UX, documentation, enhancement
- [#1057]: Rebranding: refresh the Scrum Master step-by-step guide by @wloche | SEO, UI, UX, documentation, enhancement
- [#1058]: Rebranding: refresh the AI assistants (MCP) step-by-step guide by @wloche | SEO, UI, UX, documentation, enhancement
- [#1059]: Rebranding: refresh the FAQ by @wloche | SEO, UI, UX, documentation, enhancement

### Fixed
- [#1036]: Vote: the form flickers before the "already voted" state by @wloche | UX, bug, votes
- [#1051]: Teams: an administrator can't reach an administered team's settings nor its Export/Import by @wloche | UX, bug, teams
- [#1054]: Privacy: the documentation, the FAQ and the privacy policy miss the theme cookie and the vote's undo token by @wloche | bug, documentation, security
- [#1011]: Rebranding: the system theme (light or dark) was not followed without a theme chosen; no more flicker when changing page; Font Awesome self-hosted as CSS and web fonts by @wloche | bug, UI, UX
- [#1016]: "Report an issue" was a placeholder page: now an email to the support, prefilled to describe the bug (English, French); the page removed; signing in before validating the email leads to the account workflow, no longer to that page by @wloche | bug, onboarding

## [1.3.x] - 2026-10-13
[Milestone](https://github.com/wloche/team_happiness_service/milestone/74)
> - [#977] Social login: sign up and sign in with Google, then Apple and Microsoft

### Added
- [#978]: Social login with Google: sign up (an admin still activates the account), sign in, link an existing account, My Profile's connected accounts by @wloche | enhancement, security, users, onboarding
- [#983]: A privacy policy page: what SmileAgile keeps, the cookies, the processors, your rights; linked from the footer (vote page included), the sign up and the Documentation by @wloche | documentation, security, users, localization
- [#984]: A terms and conditions page, accepted when signing up by @wloche | documentation, users, onboarding, localization
- [#985]: Delete my own account (My Profile), confirmed with the email: the teams and organizations shared stay with their other owners, the others are deleted after an export offer (in production too); the user is emailed by @wloche | enhancement, users, security, localization

### Fixed
- [#1000]: My teams: tagging another user's team as a favorite fails (404) for a TEAMS.ADMIN by @wloche | bug, teams, UI

### Security
- [#981]: A deactivated account kept its web session, personal access tokens and OAuth connectors: now signed out on its next request (the login cookie cleared), its tokens and consents revoked for good; an admin can't deactivate themselves by @wloche | bug, security, users, MCP

## [1.2.x] - 2026-10-05
Milestones: [V1.2.0](https://github.com/wloche/team_happiness_service/milestone/72), [V1.2.1](https://github.com/wloche/team_happiness_service/milestone/73)
> - [#919] MCP server for SmileAgile: AI assistants (Claude Code, Claude Desktop, claude.ai, Cursor…) read the teams' morale with the user's permissions
> - Personal access tokens (read or write), and OAuth 2.1 for the web connectors
> - MCP server enhancements

### Added
- [#968]: MCP connector: the server describes itself (title, description, icon, website) and gives the assistant its rules (instructions) by @wloche | enhancement, MCP, UX
- [#974]: MCP step-by-step page: a SmileAgile account with a team comes first by @wloche | MCP, UX, documentation
- [#920]: MCP phase 0: spike, official PHP SDK on /mcp (go/no-go) by @wloche | MCP, enhancement
- [#921]: MCP phase 1: personal access tokens by @wloche | MCP, enhancement, security
- [#922]: MCP phase 2: read-only tools (teams, surveys, aggregated results, morale trend, organizations) by @wloche | MCP, enhancement, teams, organizations
- [#923]: MCP phase 2: comments tool (untrusted text, access log, API for the admins) by @wloche | MCP, enhancement, security
- [#924]: MCP phase 3: resources (team chart, documentation) and prompts (retrospective, sprint health check, organization report) by @wloche | MCP, enhancement
- [#925]: MCP phase 4: write tools for a "write" token (create, close, reopen a survey; create, revoke a public chart link) by @wloche | MCP, enhancement, security
- [#926]: MCP phase 5: OAuth 2.1 for the web connectors (discovery, dynamic client registration, consent, PKCE) by @wloche | MCP, enhancement, security
- [#928]: Voters are told who reads their comments, and that they may be analyzed with AI tools (vote page, documentation) by @wloche | localization, UX, MCP
- [#927]: MCP phase 6: documentation (AI assistants step by step, public) and release (`aws-deployment.md`) by @wloche | documentation, DevOps, MCP
- [#935]: The MCP texts in French: My Profile, AI assistants (MCP), and the OAuth consent page by @wloche | translations, localization, MCP
- [#949]: MCP page: a real-world scenario, a sprint with your AI assistant (open the survey, check the participation, close it and prepare the retrospective) by @wloche | documentation, MCP
- [#951]: Homepage: the AI assistants (MCP) of 1.2, a link to their step by step page, and an FAQ on what they can read by @wloche | documentation, UX, MCP, SEO

### Fixed
- [#967]: MCP get_team: owners sharing a name looked duplicated; each owner now comes with their user ID (never the email) by @wloche | bug, MCP, teams
- [#966]: Accents shown double-encoded (`AmÃ©lie`), and what latin1 can't hold (Cyrillic, Hindi, emoji…) saved as `?`: the production database was latin1; database version 19 converts it to utf8mb4 and repairs the text by @wloche | bug, users, teams, MCP
- [#965]: Team vote statistics (My teams, the MCP get_team tool) ignored the closed surveys without votes: null or a wrong minimum and average by @wloche | bug, Surveys, MCP, analytics
- [#964]: OAuth: `/oauth/authorize` failed (`Invalid key supplied`), systemd altering the private key's `\n`; the key can now be stored base64-encoded, and an invalid one gets a clear error by @wloche | bug, DevOps, MCP, security
- [#948]: The link to vote was hard-coded to www.smileagile.io (My teams, the MCP create_survey tool): it now points to the environment serving the request, f.e. localhost in dev by @wloche | bug, Surveys, MCP
- [#954]: Emails not sent in production: the SES domain identity was `FAILED` since a DNS error (fixed in SES); `aws-deployment.md` describes the emails through SES, the checks and the fix by @wloche | bug, documentation, DevOps

### Security
- [#932]: Fixed a leak on forgotten password feature by @wloche | bug, security, users
- [#916]: Revoked public chart links kept working until they expired by @wloche | bug, security, teams, chart
- [#942]: Open redirect: the login page followed any back_uri (e.g. `?back_uri=//evil.example`) by @wloche | bug, security

## [1.1.x] - 2026-09-30
[Milestone](https://github.com/wloche/team_happiness_service/milestone/71)
> - PHP 8.3 to PHP 8.4
> - MySQL 8.0.42 to 8.4.9
> - PHPUnit 10.5 to 13: attributes instead of annotations
> - twig/extensions (abandoned): replaced by phpmyadmin/twig-i18n-extension
> - tuupola/slim-jwt-auth (abandoned): replaced by jimtools/jwt-auth
> - All the languages are translated again, not only English and French
> - Carries over all 1.0.0 tickets

### Added
- [#890] `GET /.well-known/appspecific/com.chrome.devtools.json`: 404 by @wloche | enhancement

### Changed
- [#784] Supporting (AWS Graviton) PHP 8.3 by @wloche | DevOps
- [#784] `mjml` pinned to 4.12.0, with a Docker fallback when mjml isn't installed (`composer emails`) by @wloche | DevOps
- [#784] Supporting (AWS Graviton) PHP 8.4 by @wloche | DevOps
- [#784] Dependencies upgraded: `Slim 4.15`, `Twig 3`, `lcobucci/jwt 5`, `Monolog 3`, `Guzzle 8`, `PHPMailer 7`, `php-svg 0.16`, `PHPUnit 13` by @wloche | DevOps
- [#784] `composer.lock` is committed and part of the release zip: the tested versions are deployed by @wloche | DevOps
- [#870] `PDOException: SQLSTATE[08004] [1040] Too many connections` by @wloche | bug
- [#873] Investigate RDS drastic price increase by @wloche | DevOps
- [#884] Supporting AWS PHP 8.4 by @wloche | DevOps
- [#888] `MySQL 8.0` is past its end of standard support on RDS (DEV) by @wloche | DevOps
- [#897] `MySQL 8.0` is past its end of standard support on RDS (PROD) by @wloche | DevOps

### Fixed
- [#872] [Action required] Update Your Amazon RDS and Amazon Aurora SSL/TLS Certificates by August 22, 2024 DevOps by @wloche | DevOps
- [#867] [ 4/14] RUN pecl install xdebug: install failed @wloche | bug
- [#875] Email validation bug users by @wloche | bug users
- [#879] `make build` is failing by @wloche | DevOps
- [#784] German, Spanish, Hindi, Russian, Serbian and Telugu pages were displayed in English (missing system locales) by @wloche | bug localization
- [#784] PHP 8.4 deprecations: `ArrayAccess`/`Iterator` return types, implicitly nullable parameters by @wloche | bug
- [#784] PHP documentation: the class diagram failed on a class without namespace by @wloche | bug
- [#784] `mysql` client in the dev container: `ERROR 2026 (HY000): TLS/SSL error` by @wloche | DevOps
- [#887] Restoring the prod database by @wloche | DevOps
- [#893] Make build: .elasticbeanstalk/config.yml used hardcoded path by @wloche | DevOps, bug
- [#900] `AclMiddleware`: `max-age` was sent as a header of its own instead of `Cache-Control: max-age=N`; protected pages and the pages of a logged in user are `private, no-store`; the guest pages `Vary: Cookie` by @wloche | bug, security
- [#904] `GET /health` was a 500 when the database is not reachable: it answers `503` with the report, `is_under_maintenance` is `null` (unknown) by @wloche | bug, DevOps
- [#908] PHP 8.4: implicitly nullable parameters are deprecated (`AppExtension`, `SurveyPattern`, `TransNode`) by @wloche | refactoring
- [#910] `aws-deployment.md`: a restricted IAM user to deploy, instead of the root user by @wloche | documentation, DevOps
- [#913] Creating a survey was a 500 for a team with a `%%LAST+N%%` survey pattern and a previous survey: `TypeError` in `SurveyPattern` (`str_replace()` with an int); the text around the placeholder is literal in the regular expression (`preg_quote()`) by @wloche | bug, UI
- [#865] OG tags of the votes page: the image of a team without picture was empty (the site root), it is the default image of the site; `og:image` is an absolute URL; `og:site_name` by @wloche | bug, UI

### Security
- [#902] The JWT was decoded without verifying its signature (public chart link, `AclMiddleware`, `UserProfile`): `Auth\Jwt::parse()` verifies it; dead code removed from `Auth\Jwt` (`_getRoles()`, `withDb()`) by @wloche | bug, security
- [#906] `Acl::PRIVILEGE_GUEST_LOCAL` trusted the `Host` header (`SERVER_NAME`): it checks the network peer (loopback); `/backdoor/info` and `/backdoor/password` are `Acl::PRIVILEGE_GUEST_LOCAL`, they were public by @wloche | bug, security
- [#929] `GET /api/teams` returns the teams checked by the ACL, as `GET /api/organizations` does. The lists (API and pages) follow the roles: `TEAMS.ADMIN` gets all the teams, `ORGANIZATIONS.ADMIN` all the organizations, the other users their own ones only by @wloche | bug, security

## [1.0.x] - 2024-08-16 [YANKED]
[Milestone](https://github.com/wloche/team_happiness_service/milestone/70)
> - ~~Bugfixes on emails~~ => v1.1.0
> - **MySQL 5.7 to MySQL 8.0 upgrade**: This one was done on AWS only, no application updates
> - ~~PHP 7.4 to PHP 8.3~~ => v1.1.0
> - ~~PHPUnit 8 to 10.5~~ => v1.1.0
> - ~~twig/extensions: replaced by symfony/twig-bridge~~ => v1.1.0

### Added
- [#873] Investigate RDS drastic price increase by @wloche | DevOps
- [#784] Supporting (AWS Graviton) PHP 8.3 by @wloche | DevOps
- [#870] PDOException: SQLSTATE[08004] [1040] Too many connections by @wloche | bug
- [#879] `make build` is failing by @wloche | DevOps

### Fixed
- [#872] [Action required] Update Your Amazon RDS and Amazon Aurora SSL/TLS Certificates by August 22, 2024 DevOps by @wloche | DevOps
- [#867] [ 4/14] RUN pecl install xdebug: install failed @wloche | bug
- [#875] Email validation bug users by @wloche | bug users

## [0.68.x] - 2023-06-11
[Milestone](https://github.com/wloche/team_happiness_service/milestone/69)
> - Bugfix on user deletion + French localization
> - Happy BDay to me!!

### Added
- [#855] mél => Courriel by @wloche | localization
- [#859] Service not running on Apple M1 by @wloche | DevOps

### Fixed
- [#854] Cannot delete a user (PROD) by @wloche | bug, users
- [#862] User email validation: BE works but UI hangs ny @wloche | bug, users

## [0.67.x] - 2022-10-25
[Milestone](https://github.com/wloche/team_happiness_service/milestone/68)
> - Publish a chart publicly (via API only)

### Added
- [#838] [API] Publish a chart publicly by @wloche | chart, teams

## [0.66.x] - 2022-10-12
[Milestone](https://github.com/wloche/team_happiness_service/milestone/67)
> - SEO on the changelog
> - User XP updates around the survey + UI fixes
> - Celebrating 2 years at [SpotOn](https://www.spoton.com/)!

### Added
- [#827] Changelog: localize the release day by @wloche | documentation, SEO
- [#835] Changelog: Changelog: auto article:published_time by @wloche | documentation, SEO
- [#832] Save a team no longer redirect to the list by @wloche | bug, teams
- [#840] Make the survey creation/closure faster! by @wloche | Surveys
- [#842] Can re-open a survey! by @wloche | Surveys
- [#844] Discard the confirm dialog on survey closure by @wloche | Surveys

### Fixed
- [#833] Follow-up on dark/light logo @wloche | bug, UI
- [#845] Review the active team @wloche | bug, teams, UI

## [0.65.x] - 2022-09-29
[Milestone](https://github.com/wloche/team_happiness_service/milestone/66)
> - Can delete a User
> - Referenced/categorized by Zscaler
> - Mandate PHP 7.4 (Already using it for quite some time!)

### Added
- [#312] Can delete a User by @wloche | enhancement, users
- [#823] 403-Forbidden when using Zscaler security (big thanks @Jmeza081 for pinpointing it) by @Jmeza081 | security
- [#811] Mandate PHP 7.4 by @wloche | DevOps, security

### Changed
- [#809] Increase Code Coverage _(WIP)_ by @wloche | enhancement, refactoring
- [#690] Upgrade lcobucci/jwt to version 4.0.4 or later (via #811) by @wloche | DevOps, security

### Fixed
- [#820] Dark mode: logo by @wloche | bug, UI
- [#825] Cannot remove all roles on a user by @wloche | bug, users
- [#830] Production failure: cannot login by @wloche | bug, DevOps, security, users

## [0.64.x] - 2022-09-01
[Milestone](https://github.com/wloche/team_happiness_service/milestone/65)
> - Dark mode!

### Added
- [#803] Dark Mode support @wloche | enhancement, UI

### Changed
- [#807] Amazon Linux 2/3.3.13 is Deprecated by @wloche | DevOps

### Fixed
- [#812] CSS not passing with v0.64.0!! by @wloche | bug, UI
- [#814] Dark Mode support: debug on initial load by @wloche | bug, UI

## [0.63.x] - 2022-08-22
[Milestone](https://github.com/wloche/team_happiness_service/milestone/64)
> - Re-Vote!

### Added
- [#612] Generate an SVG for the happiness chart by @wloche | chart, enhancement
- [#359] Possible to "undo" a vote by @wloche | enhancement, votes

### Fixed
- [#798] Get locales no longer work by @wloche | bug, DevOps
- [#797] Change webmaster@smileagile.com by @wloche | bug, DevOps

## [0.62.x] - 2022-06-19
[Milestone](https://github.com/wloche/team_happiness_service/milestone/63)
> - Maintenance

### Changed
- [#792] Update jQuery by @wloche | DevOps
- [#794] AWS ELB error: Severe status on health by @wloche | DevOps

## [0.61.x] - 2022-06-19
[Milestone](https://github.com/wloche/team_happiness_service/milestone/62)
> - Finalize AWS Graviton
> - Instead of the open the link, copy the survey URL

### Added
- [#780] Auto schema update: get_database-version.sh by @wloche | DevOps
- [#613] Instead of the open the link, copy the survey link by @wloche | enhancement, Surveys

### Fixed
- [#789] JS Minifiy error by @wloche | bug, DevOps

## [0.60.x] - 2022-05-25
[Milestone](https://github.com/wloche/team_happiness_service/milestone/61)
> - Send messages (emails) to users
> - Forced migration to AWS Graviton!

### Added
- [#774] Create an API to store and send messages by @wloche | messages, users
- [#584] AWS: upgrade to PHP 7.4, done via #623 by @wloche | DevOps

### Fixed
- [#772] Deployment script not up to date by @wloche | bug, DevOps
- [#776] prod env screwed up :( by @wloche | bug, DevOps

## [0.59.x] - 2022-05-20
[Milestone](https://github.com/wloche/team_happiness_service/milestone/60)
> - Run on AWS Graviton platform (Prep work)

### Added
- [#623] AWS: Your environment is using a deprecated platform branch (bis!) _(WIP)_ by @wloche | DevOps, refactoring
- [#362] Service is in maintenance by @wloche | DevOps, enhancement
- [#762] UI enhancement on changelog by @wloche | documentation, UI
- [#764] CRUD on /settings by @wloche | DevOps, enhancement

## [0.58.x] - 2022-04-14
[Milestone](https://github.com/wloche/team_happiness_service/milestone/59)
> - Dev environment fully operational

### Added
- [#743] Refactor the docker compose for dev by @wloche | DevOps, onboarding
- [#745] Follow-up for dev env by @wloche | DevOps, onboarding
- [#748] Improve Test Coverage by @wloche | testing
- [#751] Add advise on email during registration by @wloche | documentation, enhancement, users

### Changed
- [#752] Update homepage wording by @wloche | documentation

## [0.57.x] - 2022-02-14
[Milestone](https://github.com/wloche/team_happiness_service/milestone/58)
> - Happy Valentines'!
> - Image for a SpotOn team
> - Docker image for UAT: 100% passing

### Added
- [#728] Make /health resilient by @wloche | bug, DevOps
- [#735] Make Tests passing in Docker by @wloche | DevOps, testing
- [#723] Add a team image by @wloche | data-set, teams

### Changed
- [#718] build a docker image for tests _(WIP)_ by @wloche | DevOps

## [0.56.x] - 2022-02-07
[Milestone](https://github.com/wloche/team_happiness_service/milestone/57)
> - Images for a SpotOn teams

### Added
- [#720] Add SpotOn team images by @wloche | data-set, teams
- [#718] build a docker image for tests _(WIP)_ by @wloche | DevOps

## [0.55.x] - 2022-02-04
[Milestone](https://github.com/wloche/team_happiness_service/milestone/56)
> - Image for a SpotOn team

### Added
- [#712] Add a team image for WCL@SpotOn by @wloche | data-set, teams
- [#708] Playing around Dockerfiles: bundle the app via a container by @wloche | DevOps

## [0.54.x] - 2022-01-06
[Milestone](https://github.com/wloche/team_happiness_service/milestone/55)
> - Add a parameter to combine orgs chars within the same/consecutive weeks

### Added
- [#702] Add a parameter to combine orgs chars within the same/consecutive weeks by @wloche | chart, enhancement, organization

### Fixed
- [#705] Organization 2 weeks aggregation: X axis is wrong by @wloche | bug, chart, organization

## [0.53.x] - 2022-01-03
[Milestone](https://github.com/wloche/team_happiness_service/milestone/54)
> - !!Happy New Year!!
> - No longer adds a note on missed podium
> - You can share your teams within your company!

### Changed
- [#691] Discard the "miss the podium" message by @wloche | votes

### Added
- [#685] Setting to allow team co-ownership within the same company by @wloche | enhancement, teams
- [#693] Add teams that are shared by teammates by @wloche | enhancement, teams

### Fixed
- [#700] (v0.53.1) My profile update error when coming from home by @wloche | bug, users

## [0.52.x] - 2021-12-13
[Milestone](https://github.com/wloche/team_happiness_service/milestone/53)
> - A user can update her/his profile.

### Added
- [#687] I can update my user profile by @wloche | enhancement, users

## [0.51.x] - 2021-12-13
[Milestone](https://github.com/wloche/team_happiness_service/milestone/52)
> - Implementing CRUD API on organizations.

### Added
- [#674] Implements `GET /api/organizations` by @wloche | enhancement, organization
- [#676] Implements `DELETE /api/organizations` by @wloche | enhancement, organization
- [#679] See my profile by @wloche | enhancement, users
- [#681] An organization owner can edit the attached teams by @wloche | enhancement, organization
- [#407] EPIC: Can manage an organization via the web site by @wloche | organization, teams

## [0.50.x] - 2021-11-12
[Milestone](https://github.com/wloche/team_happiness_service/milestone/51)
> - Explain the pricing strategy to come: propose a sponsorship. Discarding any pricing plan on user accounts.

### Changed
- [#672] Discard the step 3 from the registration by @wloche | users

## [0.49.x] - 2021-10-11
[Milestone](https://github.com/wloche/team_happiness_service/milestone/50)
> - Bug bix on favorite teams
> - Celebrating 1 year at [SpotOn](https://www.spoton.com/)!

### Fixed
- [#665] All teams are reported as "Single Owner" by @wloche | bug, teams, users
- [#666] Tagging a team as favorite not working for all users by @wloche | bug, teams, users
- [#670] Broken Javascripts by @wloche | bug, DevOps

## [0.48.x] - 2021-09-13
[Milestone](https://github.com/wloche/team_happiness_service/milestone/49)
> - Got too many teams (because of the organizations), flag your favorite ones to rank them up!

### Added
- [#626] Teams can be tagged as favorite by @wloche | enhancement, teams

### Fixed
- [#663] Be resilient on wrong JWT format by @wloche | bug, security

## [0.47.x] - 2021-09-09
[Milestone](https://github.com/wloche/team_happiness_service/milestone/48)
> - It's possible to tweak the charts: /views/teams/:team_id/chart?nb_sprints=15

### Added
- [#656] No longer hard code the last 10 sprints/surveys by @wloche | charts
- [#657] Add icon for Core team data-set teams by @wloche | data-set, teams

## [0.46.x] - 2021-09-02
[Milestone](https://github.com/wloche/team_happiness_service/milestone/47)
> - Removed the AWS registration Watch Out message
> - Expose supported languages (fixed)

### Added
- [#615] Removed the AWS registration message when signing up [#602] by @3ythan | users

### Fixed
- [#645] Cannot see errors in production by @wloche | bug
- [#629] Expose supported languages by the platform by @wloche | localization, refactoring

## [0.45.x] - 2021-08-26
[Milestone](https://github.com/wloche/team_happiness_service/milestone/46)
> - Roles and permissions refactoring, Adding ADMIN
> - Expose supported languages by the platform

### Added
- [#630] Refactor the roles as constants by @wloche | documentation, refactoring, security
- [#632] Create and expose the ADMIN role by @wloche | security, users
- [#629] Expose supported languages by the platform by @wloche | localization, refactoring
- [#170] \Auth\Acl::PRIVILEGE_GUEST as default permission by @wloche | refactoring, security
- [#634] Cleanup the logs by @wloche | refactoring
- [#639] Add icon for Omnichannel team and discard ext-exif dependency by @wloche | data-set, teams, UX

### Fixed
- [#641] PHP Deprecated after Lcobucci\JWT upgrade by @wloche | bug, refactoring

## [0.44.x] - 2021-08-19
[Milestone](https://github.com/wloche/team_happiness_service/milestone/45)
> - Follow-up on UI to create an organization
> - Prefixing the answers with the scoring (0 to 5). Thanks Michael for your feedback!

### Added
- [#622] Manage dupe errors on orgs creation by @wloche | bug, organization
- [#627] Add the scoring in front of the answers by @wloche | votes

## [0.43.x] - 2021-08-01
[Milestone](https://github.com/wloche/team_happiness_service/milestone/44)
> - Adding the UI to create an organization

### Added
- [#619] Organization creation via the UI by @wloche | enhancement, organization

## [0.42.x] - 2021-03-29
[Milestone](https://github.com/wloche/team_happiness_service/milestone/43)
> - Note on registration to make sure the newcomer already is known from AWS
> - Add a (missing!) check on team_id <> survey

### Added
- [#602] Note on registration to make sure the newcomer already is known from AWS by @3ythan | documentation, users
- [#594] Create a docker setup by @wloche | DevOps, enhancement

### Fixed
- [#597] No team_id <> survey check by @wloche | bug, security
- [#605] Fixing screenshots on the documentation by @3ythan | bug, documentation
- [#607] Docker image doesn't allow fr_FR by @wloche | locale, bug, localization
- [#592] Example teams fail by @wloche | bug, data-set
- [#590] The initial User has not enough rights by @wloche | bug, data-set
- [#588] PHP Error reported on writing coverage file by @wloche | bug
- [#586] Support XCode 3.x by @wloche | bug

## [0.41.x] - 2020-09-03
[Milestone](https://github.com/wloche/team_happiness_service/milestone/42)
> - Large rework of the teams' list.
> - Optimizations based on Lighthouse's report
> - UX and UI tweaks

### Added
- [#546] Adding E2E tests on HTML pages by @wloche | enhancement, testing
- [#552] Provide the "escape" shortcut on modals by @wloche | UX, enhancement, teams
- [#403] Make the Team screen better on small screens by @wloche | UI, enhancement, teams
- [#562] Show the # of votes on the last survey by @wloche | enhancement, teams
- [#568] Show the teams and organizations a user owns by @wloche | enhancement, organization, teams, users

### Changed
- [#543] Fixes Lighthouse's report by @wloche | DevOps, enhancement, refactoring
- [#549] Update Bulma by @wloche | UI, enhancement, refactoring
- [#555] Eliminate render-blocking resources by @wloche | UI, enhancement, refactoring
- [#556] Update documentation by @wloche | documentation

### Fixed
- [#548] UI / HTML consistency by @wloche | UI, bug, enhancement, refactoring
- [#558] Undefined index: HTTP_USER_AGENT by @wloche | DevOps, bug

## [0.40.x] - 2020-07-16
[Milestone](https://github.com/wloche/team_happiness_service/milestone/41)
> Allow deletion of a survey with no votes

### Added
- [#539] Button to export/import surveys and votes by @wloche | enhancement, teams

### Changed
- [#536] Allow deletion of a survey with no votes by @wloche | enhancement, Surveys

## [0.39.x] - 2020-07-10
[Milestone](https://github.com/wloche/team_happiness_service/milestone/40)
> Team creation debugging (Thx a lot [Phil](https://www.linkedin.com/in/philip-jones-03938190/) for that!)

### Fixed
- [#534] Cannot create a team! by @wloche | bug, teams

## [0.38.x] - 2020-07-05
[Milestone](https://github.com/wloche/team_happiness_service/milestone/39)
> Rewarding the first 3 voters

### Added
- [#523] Rewarding the first 3 voters by @wloche | UX, enhancement, votes

## [0.37.x] - 2020-07-05
[Milestone](https://github.com/wloche/team_happiness_service/milestone/38)
> "Forgot your password?" flow

### Added
- [#338] Add a link "Forgot your password?" by @wloche | UI, security

### Changed
- [#526]Tech Debt: refactoring by @wloche | refactoring

### Fixed
- [#524] French translation by @wloche | bug, documentation, translations
- [#522] JS error on MSIE 11 by @wloche | bug

## [0.36.x] - 2020-06-25
[Milestone](https://github.com/wloche/team_happiness_service/milestone/37)
> API to add an organization

### Added
- [#514] API POST /api/organizations by @wloche | enhancement, organization

### Changed
- [#492] Update the YAML extension on release by @wloche | DevOps, enhancement

### Fixed
- [#512] health endpoint by @wloche | DevOps, bug
- [#518] HTML error on MSIE 11 by @wloche | bug

## [0.35.x] - 2020-06-24
[Milestone](https://github.com/wloche/team_happiness_service/milestone/36)
> Allow multiple owners on a team

### Added
- [#169] Allow multiple team owners by @wloche | enhancement, teams
- [#479] Tests on co-owners by @wloche | enhancement
- [#482] Teams in the list are unsorted by @wloche | enhancement, organization, teams
- [#485] REST API on ownership owner to a team by @wloche | enhancement, teams
- [#485] REST API on ownership owner to a team by @wloche | enhancement, teams
- [#473] What's in it for me (thx a lot [Joel Bancroft-Connors](https://www.linkedin.com/in/joelbc) for the tip) by @wloche | enhancement, teams
- [#438] Email focus on the login page by @wloche | UX, enhancement
- [#497] Get the code coverage from Functional Tests by @wloche | enhancement, testing
- [#499] Aggregate code coverage from Functional Tests and Unit Tests by @wloche | enhancement, testing

### Fixed
- [#488] Typo on the homepage! by @wloche | bug, documentation
- [#476] Can access a protected page even after the JWT is expired by @wloche | bug, security
- [#504] Cannot deploy 0.35.0 by @wloche | bug, DevOps

## [0.34.x] - 2020-06-07
[Milestone](https://github.com/wloche/team_happiness_service/milestone/35)
> Changelog: nicer layout

### Added
- [#461] Changelog: nicer layout by @wloche | organization

## [0.33.x] - 2020-06-02
[Milestone](https://github.com/wloche/team_happiness_service/milestone/34)
> Edit an organization

### Added
- [#449] Edit an organization by @wloche | organization
- [#458] Change log by @wloche | documentation
- [#460] Discard any price information by @wloche | documentation, SEO
- [#468] Add og metas to changelog by @wloche | SEO

### Fixed
- [#451] Fail-over on team picture by @wloche | bug, teams
- [#463] Typo: Contact-me by @wloche | bug, documentation
- [#464] Wording: remove "over" in "how happy were you over the previous week?" by @wloche | bug, Surveys, documentation


## [0.32.x] - 2020-04-25
[Milestone](https://github.com/wloche/team_happiness_service/milestone/33)
> List the organizations

### Added
- [#446] [Organization] List by @wloche | organization

### Fixed
- [#410] 404 errors no longer handled properly by @wloche | bug


## [0.31.x] - 2020-04-21
[Milestone](https://github.com/wloche/team_happiness_service/milestone/32)
> Debug user registration and team creation

### Added
- [#421] [Organization] ACLs enhancement organization by @wloche | enhancement, organization

### Fixed
- [#439] User's registration is failing by @wloche | bug
- [#442] Cannot create a team by @wloche | bug, teams


## [0.30.x] - 2020-04-17 [YANKED]
[Milestone](https://github.com/wloche/team_happiness_service/milestone/31)
> Hardcoded wording based on sprints
> Mount an EFS as a shared container

### Fixed
- [#436] Hardcoded wording based on sprints (bis) by @wloche | Surveys, UI, bug


## [0.29.x] - 2020-04-17
[Milestone](https://github.com/wloche/team_happiness_service/milestone/30)
> Hardcoded wording based on sprints
> Import Data to replicate a team
> Mount an EFS as a shared container

### Added
- [#428] Import Data by @wloche | DevOps, enhancement

### Fixed
- [#425] When updating the valid_from on surveys, discrepancies appear by @wloche | Surveys, bug
- [#405] Hardcoded wording based on sprints by @wloche | Surveys, UX, enhancement


## [0.28.x] - 2020-04-08
[Milestone](https://github.com/wloche/team_happiness_service/milestone/29)
> Update name and valid_from of a survey

### Added
- [#419] Can update/patch the name of a survey by @wloche | Surveys, enhancement
- [#415] Can update/patch the valid_from of a survey by @wloche | Surveys, enhancement


## [0.27.x] - 2020-04-08
[Milestone](https://github.com/wloche/team_happiness_service/milestone/28)
> Organizations: implement the charts

### Added
- [#416] On 401 error on /apis, do not show the login page by @wloche | refactoring
- [#408] [Organization] Implement chart by @wloche | organization
- [#384] [Organization] Create the tables by @wloche | enhancement, organization, teams

### Changed
- [#416] On 401 error on /apis, do not show the login page by @wloche | refactoring

### Fixed
- [#348] PHP Warning logs in prod by @wloche | DevOps, bug
- [#142] 401 should not redirect to the view on API calls by @wloche | bug

## [0.26.x] - 2020-04-05
[Milestone](https://github.com/wloche/team_happiness_service/milestone/27)
> Ease comments export
> Debug the vote stats
> Use webmaster@smileagile.com which works

### Added
- [#398] Use eb deploy command by @wloche | DevOps

### Changed
- [#389] Refactoring of Assets by @wloche | refactoring
- [#387] Enhance the comments experience by @wloche | enhancement

### Fixed
- [#354] Stats on surveys by @wloche | bug
- [#386] Put back personal email on the footer! by @wloche | SEO, bug, documentation


## [0.25.x] - 2020-03-27
[Milestone](https://github.com/wloche/team_happiness_service/milestone/26)
> Export data

## [0.24.x] - 2020-03-26
[Milestone](https://github.com/wloche/team_happiness_service/milestone/25)
> Add an image to the teams

## [0.23.x] - 2020-02-29
[Milestone](https://github.com/wloche/team_happiness_service/milestone/24)
> Doc "step by step" for SM

## [0.22.x] - 2020-02-26
[Milestone](https://github.com/wloche/team_happiness_service/milestone/23)
> Twitter contact + Debug initial survey

## [0.21.x] - 2020-02-23
[Milestone](https://github.com/wloche/team_happiness_service/milestone/22)
> Send emails to the user to validate the email and confirm the account validation

## [0.20.x] - 2020-02-19
[Milestone](https://github.com/wloche/team_happiness_service/milestone/21)
> Unblock just registered users

## [0.19.x] - 2020-02-19 [YANKED]
[Milestone](https://github.com/wloche/team_happiness_service/milestone/20)
> Propose a simple way to change language
> UI refactoring on the Survey creation
> Use OG metas

## [0.18.x] - 2020-01-22
[Milestone](https://github.com/wloche/team_happiness_service/milestone/19)
> Token session is secured and HTTP only, use CDN again

## [0.17.x] - 2020-01-16
[Milestone](https://github.com/wloche/team_happiness_service/milestone/18)
> Minimize the JS+CSS. Add ETag and Expires and static files

## [0.16.x] - 2020-01-16
[Milestone](https://github.com/wloche/team_happiness_service/milestone/17)
> SEO optimizations

## [0.15.x] - 2020-01-09
[Milestone](https://github.com/wloche/team_happiness_service/milestone/16)
> Translations focus and auto-promotion

## [0.14.x] - 2020-01-08
[Milestone](https://github.com/wloche/team_happiness_service/milestone/15)
> See the comments on votes, Dashboard with all my teams, Documentation to prepare a launch

## [0.13.x] - 2019-12-14
[Milestone](https://github.com/wloche/team_happiness_service/milestone/14)
> Make the site back again!

## [0.12.x] - 2019-12-13 [YANKED]
[Milestone](https://github.com/wloche/team_happiness_service/milestone/13)
> Implement HTTPS

## [0.11.x] - 2019-12-11
[Milestone](https://github.com/wloche/team_happiness_service/milestone/12)
> - Permissions: authorizations, a logout button
> - HTTPS on AWS
> - Surveys: the votes count on the open ones, a better helper to create one

## [0.10.x] - 2019-12-11
[Milestone](https://github.com/wloche/team_happiness_service/milestone/11)
> Provide a helper when creating a survey

## [0.9.x] - 2019-11-06
[Milestone](https://github.com/wloche/team_happiness_service/milestone/10)
> Web View to create a survey

## [0.8.x] - 2019-11-02
[Milestone](https://github.com/wloche/team_happiness_service/milestone/9)
> Implement the translations on the Vote view (the only one so far!)

## [0.7.x] - 2019-10-29
[Milestone](https://github.com/wloche/team_happiness_service/milestone/8)
> Enhance the charts with few surveys UI Refactoring

## [0.6.x] - 2019-10-02
[Milestone](https://github.com/wloche/team_happiness_service/milestone/7)
> Provide a web page to vote!

## [0.5.x] - 2019-10-02
[Milestone](https://github.com/wloche/team_happiness_service/milestone/5)
> Refactoring the Voting endpoint (no longer use the query parameters)

## [0.4.x] - 2019-09-23
[Milestone](https://github.com/wloche/team_happiness_service/milestone/1)
> Can create a new team (w/o SQL file!!). Enforce sanitizing the data on voting

## [0.3.x] - 2019-09-23
[Milestone](https://github.com/wloche/team_happiness_service/milestone/2)
> - Make sure happiness and comment parameters are valid (INT from 0 to 5, and comment is 500 chars max)
> - Implement the Counts on Votes
> - First release to be published for a team test!! Create a new sprint Teammates can vote Close the sprint Check out the (wonderful) chart

[Unreleased]: https://github.com/wloche/team_happiness_service/compare/v1.6.2...HEAD
[1.6.x]: https://github.com/wloche/team_happiness_service/compare/v1.5.1...v1.6.2
[1.5.x]: https://github.com/wloche/team_happiness_service/compare/v1.4.3...v1.5.1
[1.4.x]: https://github.com/wloche/team_happiness_service/compare/v1.3.0...v1.4.3
[1.3.x]: https://github.com/wloche/team_happiness_service/compare/v1.2.2...v1.3.0
[1.2.x]: https://github.com/wloche/team_happiness_service/compare/v1.1.7...v1.2.2
[1.1.x]: https://github.com/wloche/team_happiness_service/compare/v1.0.0...v1.1.7
[1.0.x]: https://github.com/wloche/team_happiness_service/compare/v0.68.0...v1.0.0
[0.68.x]: https://github.com/wloche/team_happiness_service/compare/v0.67.0...v0.68.0
[0.67.x]: https://github.com/wloche/team_happiness_service/compare/v0.66.0...v0.67.0
[0.66.x]: https://github.com/wloche/team_happiness_service/compare/V0.65.0...v0.66.0
[0.65.x]: https://github.com/wloche/team_happiness_service/compare/v0.64.3...V0.65.0
[0.64.x]: https://github.com/wloche/team_happiness_service/compare/v0.63.0...v0.64.3
[0.63.x]: https://github.com/wloche/team_happiness_service/compare/v0.62.0...v0.63.0
[0.62.x]: https://github.com/wloche/team_happiness_service/compare/v0.61.1...v0.62.0
[0.61.x]: https://github.com/wloche/team_happiness_service/compare/v0.60.1...v0.61.1
[0.60.x]: https://github.com/wloche/team_happiness_service/compare/v0.59.2...v0.60.1
[0.59.x]: https://github.com/wloche/team_happiness_service/compare/v0.58.0...v0.59.2
[0.58.x]: https://github.com/wloche/team_happiness_service/compare/v0.57.1...v0.58.0
[0.57.x]: https://github.com/wloche/team_happiness_service/compare/v0.56.0...v0.57.1
[0.56.x]: https://github.com/wloche/team_happiness_service/compare/v0.55.0...v0.56.0
[0.55.x]: https://github.com/wloche/team_happiness_service/releases/tag/v0.55.0
[0.54.x]: https://github.com/wloche/team_happiness_service/milestone/55
[0.53.x]: https://github.com/wloche/team_happiness_service/milestone/54
[0.52.x]: https://github.com/wloche/team_happiness_service/milestone/53
[0.51.x]: https://github.com/wloche/team_happiness_service/milestone/52
[0.50.x]: https://github.com/wloche/team_happiness_service/milestone/51
[0.49.x]: https://github.com/wloche/team_happiness_service/milestone/50
[0.48.x]: https://github.com/wloche/team_happiness_service/milestone/49
[0.47.x]: https://github.com/wloche/team_happiness_service/milestone/48
[0.46.x]: https://github.com/wloche/team_happiness_service/milestone/47
[0.45.x]: https://github.com/wloche/team_happiness_service/milestone/46
[0.44.x]: https://github.com/wloche/team_happiness_service/milestone/45
[0.43.x]: https://github.com/wloche/team_happiness_service/milestone/44
[0.42.x]: https://github.com/wloche/team_happiness_service/milestone/43
[0.41.x]: https://github.com/wloche/team_happiness_service/compare/v0.40...v0.41
[0.40.x]: https://github.com/wloche/team_happiness_service/compare/v0.39...v0.40
[0.39.x]: https://github.com/wloche/team_happiness_service/compare/v0.38...v0.39
[0.38.x]: https://github.com/wloche/team_happiness_service/compare/v0.37...v0.38
[0.37.x]: https://github.com/wloche/team_happiness_service/compare/v0.36...v0.37
[0.36.x]: https://github.com/wloche/team_happiness_service/compare/v0.35...v0.36
[0.35.x]: https://github.com/wloche/team_happiness_service/compare/v0.34...v0.35
[0.34.x]: https://github.com/wloche/team_happiness_service/compare/v0.33...v0.34
[0.33.x]: https://github.com/wloche/team_happiness_service/compare/v0.32...v0.33
[0.32.x]: https://github.com/wloche/team_happiness_service/compare/v0.31...v0.32
[0.31.x]: https://github.com/wloche/team_happiness_service/compare/v0.30...v0.31
[0.30.x]: https://github.com/wloche/team_happiness_service/compare/v0.29...v0.30
[0.29.x]: https://github.com/wloche/team_happiness_service/compare/v0.28...v0.29
[0.28.x]: https://github.com/wloche/team_happiness_service/compare/v0.27...v0.28
[0.27.x]: https://github.com/wloche/team_happiness_service/compare/v0.26...v0.27
[0.26.x]: https://github.com/wloche/team_happiness_service/compare/v0.25...v0.26
[0.25.x]: https://github.com/wloche/team_happiness_service/compare/v0.24...v0.25
[0.24.x]: https://github.com/wloche/team_happiness_service/compare/v0.23...v0.24
[0.23.x]: https://github.com/wloche/team_happiness_service/compare/v0.22...v0.23
[0.22.x]: https://github.com/wloche/team_happiness_service/compare/v0.21...v0.22
[0.21.x]: https://github.com/wloche/team_happiness_service/compare/v0.20...v0.21
[0.20.x]: https://github.com/wloche/team_happiness_service/compare/v0.19...v0.20
[0.19.x]: https://github.com/wloche/team_happiness_service/compare/v0.18...v0.19
[0.18.x]: https://github.com/wloche/team_happiness_service/compare/v0.17...v0.18
[0.17.x]: https://github.com/wloche/team_happiness_service/compare/v0.16...v0.17
[0.16.x]: https://github.com/wloche/team_happiness_service/compare/v0.15...v0.16
[0.15.x]: https://github.com/wloche/team_happiness_service/compare/v0.14...v0.15
[0.14.x]: https://github.com/wloche/team_happiness_service/compare/v0.13...v0.14
[0.13.x]: https://github.com/wloche/team_happiness_service/compare/v0.12...v0.13
[0.12.x]: https://github.com/wloche/team_happiness_service/compare/v0.11...v0.12
[0.11.x]: https://github.com/wloche/team_happiness_service/releases/tag/v0.11
[0.10.x]: https://github.com/wloche/team_happiness_service/milestone/11
[0.9.x]: https://github.com/wloche/team_happiness_service/compare/V0.8...v0.9
[0.8.x]: https://github.com/wloche/team_happiness_service/compare/v0.7.0...V0.8
[0.7.x]: https://github.com/wloche/team_happiness_service/compare/v0.6.0...v0.7.0
[0.6.x]: https://github.com/wloche/team_happiness_service/compare/v0.5.2...v0.6.0
[0.5.x]: https://github.com/wloche/team_happiness_service/compare/v0.4.1...v0.5.2
[0.4.x]: https://github.com/wloche/team_happiness_service/compare/v0.3.63...v0.4.1
[0.3.x]: https://github.com/wloche/team_happiness_service/releases/tag/v0.3.63
[#1122]: https://github.com/wloche/team_happiness_service/issues/1122
[#1120]: https://github.com/wloche/team_happiness_service/issues/1120
[#1119]: https://github.com/wloche/team_happiness_service/issues/1119
[#1118]: https://github.com/wloche/team_happiness_service/issues/1118
[#1117]: https://github.com/wloche/team_happiness_service/issues/1117
[#1113]: https://github.com/wloche/team_happiness_service/issues/1113
[#1110]: https://github.com/wloche/team_happiness_service/issues/1110
[#1108]: https://github.com/wloche/team_happiness_service/issues/1108
[#1107]: https://github.com/wloche/team_happiness_service/issues/1107
[#1106]: https://github.com/wloche/team_happiness_service/issues/1106
[#1105]: https://github.com/wloche/team_happiness_service/issues/1105
[#1104]: https://github.com/wloche/team_happiness_service/issues/1104
[#1102]: https://github.com/wloche/team_happiness_service/issues/1102
[#1100]: https://github.com/wloche/team_happiness_service/issues/1100
[#1097]: https://github.com/wloche/team_happiness_service/issues/1097
[#1094]: https://github.com/wloche/team_happiness_service/issues/1094
[#1093]: https://github.com/wloche/team_happiness_service/issues/1093
[#1090]: https://github.com/wloche/team_happiness_service/issues/1090
[#1089]: https://github.com/wloche/team_happiness_service/issues/1089
[#1087]: https://github.com/wloche/team_happiness_service/issues/1087
[#1085]: https://github.com/wloche/team_happiness_service/issues/1085
[#1081]: https://github.com/wloche/team_happiness_service/issues/1081
[#1078]: https://github.com/wloche/team_happiness_service/issues/1078
[#1071]: https://github.com/wloche/team_happiness_service/issues/1071
[#1070]: https://github.com/wloche/team_happiness_service/issues/1070
[#1069]: https://github.com/wloche/team_happiness_service/issues/1069
[#1068]: https://github.com/wloche/team_happiness_service/issues/1068
[#1065]: https://github.com/wloche/team_happiness_service/issues/1065
[#1059]: https://github.com/wloche/team_happiness_service/issues/1059
[#1058]: https://github.com/wloche/team_happiness_service/issues/1058
[#1057]: https://github.com/wloche/team_happiness_service/issues/1057
[#1054]: https://github.com/wloche/team_happiness_service/issues/1054
[#1051]: https://github.com/wloche/team_happiness_service/issues/1051
[#1049]: https://github.com/wloche/team_happiness_service/issues/1049
[#1045]: https://github.com/wloche/team_happiness_service/issues/1045
[#1044]: https://github.com/wloche/team_happiness_service/issues/1044
[#1041]: https://github.com/wloche/team_happiness_service/issues/1041
[#1038]: https://github.com/wloche/team_happiness_service/issues/1038
[#1036]: https://github.com/wloche/team_happiness_service/issues/1036
[#1032]: https://github.com/wloche/team_happiness_service/issues/1032
[#1031]: https://github.com/wloche/team_happiness_service/issues/1031
[#1028]: https://github.com/wloche/team_happiness_service/issues/1028
[#1025]: https://github.com/wloche/team_happiness_service/issues/1025
[#1024]: https://github.com/wloche/team_happiness_service/issues/1024
[#1023]: https://github.com/wloche/team_happiness_service/issues/1023
[#1017]: https://github.com/wloche/team_happiness_service/issues/1017
[#1016]: https://github.com/wloche/team_happiness_service/issues/1016
[#1014]: https://github.com/wloche/team_happiness_service/issues/1014
[#1013]: https://github.com/wloche/team_happiness_service/issues/1013
[#1012]: https://github.com/wloche/team_happiness_service/issues/1012
[#1011]: https://github.com/wloche/team_happiness_service/issues/1011
[#1009]: https://github.com/wloche/team_happiness_service/issues/1009
[#1000]: https://github.com/wloche/team_happiness_service/issues/1000
[#997]: https://github.com/wloche/team_happiness_service/issues/997
[#996]: https://github.com/wloche/team_happiness_service/issues/996
[#995]: https://github.com/wloche/team_happiness_service/issues/995
[#994]: https://github.com/wloche/team_happiness_service/issues/994
[#993]: https://github.com/wloche/team_happiness_service/issues/993
[#992]: https://github.com/wloche/team_happiness_service/issues/992
[#991]: https://github.com/wloche/team_happiness_service/issues/991
[#990]: https://github.com/wloche/team_happiness_service/issues/990
[#985]: https://github.com/wloche/team_happiness_service/issues/985
[#984]: https://github.com/wloche/team_happiness_service/issues/984
[#983]: https://github.com/wloche/team_happiness_service/issues/983
[#981]: https://github.com/wloche/team_happiness_service/issues/981
[#978]: https://github.com/wloche/team_happiness_service/issues/978
[#977]: https://github.com/wloche/team_happiness_service/issues/977
[#974]: https://github.com/wloche/team_happiness_service/issues/974
[#968]: https://github.com/wloche/team_happiness_service/issues/968
[#967]: https://github.com/wloche/team_happiness_service/issues/967
[#966]: https://github.com/wloche/team_happiness_service/issues/966
[#965]: https://github.com/wloche/team_happiness_service/issues/965
[#964]: https://github.com/wloche/team_happiness_service/issues/964
[#954]: https://github.com/wloche/team_happiness_service/issues/954
[#951]: https://github.com/wloche/team_happiness_service/issues/951
[#949]: https://github.com/wloche/team_happiness_service/issues/949
[#948]: https://github.com/wloche/team_happiness_service/issues/948
[#942]: https://github.com/wloche/team_happiness_service/issues/942
[#935]: https://github.com/wloche/team_happiness_service/issues/935
[#932]: https://github.com/wloche/team_happiness_service/issues/932
[#929]: https://github.com/wloche/team_happiness_service/issues/929
[#928]: https://github.com/wloche/team_happiness_service/issues/928
[#927]: https://github.com/wloche/team_happiness_service/issues/927
[#926]: https://github.com/wloche/team_happiness_service/issues/926
[#925]: https://github.com/wloche/team_happiness_service/issues/925
[#924]: https://github.com/wloche/team_happiness_service/issues/924
[#923]: https://github.com/wloche/team_happiness_service/issues/923
[#922]: https://github.com/wloche/team_happiness_service/issues/922
[#921]: https://github.com/wloche/team_happiness_service/issues/921
[#920]: https://github.com/wloche/team_happiness_service/issues/920
[#919]: https://github.com/wloche/team_happiness_service/issues/919
[#916]: https://github.com/wloche/team_happiness_service/issues/916
[#913]: https://github.com/wloche/team_happiness_service/issues/913
[#910]: https://github.com/wloche/team_happiness_service/issues/910
[#908]: https://github.com/wloche/team_happiness_service/issues/908
[#906]: https://github.com/wloche/team_happiness_service/issues/906
[#904]: https://github.com/wloche/team_happiness_service/issues/904
[#902]: https://github.com/wloche/team_happiness_service/issues/902
[#900]: https://github.com/wloche/team_happiness_service/issues/900
[#897]: https://github.com/wloche/team_happiness_service/issues/897
[#893]: https://github.com/wloche/team_happiness_service/issues/893
[#890]: https://github.com/wloche/team_happiness_service/issues/890
[#888]: https://github.com/wloche/team_happiness_service/issues/888
[#887]: https://github.com/wloche/team_happiness_service/issues/887
[#884]: https://github.com/wloche/team_happiness_service/issues/884
[#879]: https://github.com/wloche/team_happiness_service/issues/879
[#875]: https://github.com/wloche/team_happiness_service/issues/875
[#873]: https://github.com/wloche/team_happiness_service/issues/873
[#872]: https://github.com/wloche/team_happiness_service/issues/872
[#870]: https://github.com/wloche/team_happiness_service/issues/870
[#867]: https://github.com/wloche/team_happiness_service/issues/867
[#865]: https://github.com/wloche/team_happiness_service/issues/865
[#862]: https://github.com/wloche/team_happiness_service/issues/862
[#859]: https://github.com/wloche/team_happiness_service/issues/859
[#855]: https://github.com/wloche/team_happiness_service/issues/855
[#854]: https://github.com/wloche/team_happiness_service/issues/854
[#845]: https://github.com/wloche/team_happiness_service/issues/845
[#844]: https://github.com/wloche/team_happiness_service/issues/844
[#842]: https://github.com/wloche/team_happiness_service/issues/842
[#840]: https://github.com/wloche/team_happiness_service/issues/840
[#838]: https://github.com/wloche/team_happiness_service/issues/838
[#835]: https://github.com/wloche/team_happiness_service/issues/835
[#833]: https://github.com/wloche/team_happiness_service/issues/833
[#832]: https://github.com/wloche/team_happiness_service/issues/832
[#830]: https://github.com/wloche/team_happiness_service/issues/830
[#827]: https://github.com/wloche/team_happiness_service/issues/827
[#825]: https://github.com/wloche/team_happiness_service/issues/825
[#823]: https://github.com/wloche/team_happiness_service/issues/823
[#820]: https://github.com/wloche/team_happiness_service/issues/820
[#814]: https://github.com/wloche/team_happiness_service/issues/814
[#812]: https://github.com/wloche/team_happiness_service/issues/812
[#811]: https://github.com/wloche/team_happiness_service/issues/811
[#809]: https://github.com/wloche/team_happiness_service/issues/809
[#807]: https://github.com/wloche/team_happiness_service/issues/807
[#803]: https://github.com/wloche/team_happiness_service/issues/803
[#798]: https://github.com/wloche/team_happiness_service/issues/798
[#797]: https://github.com/wloche/team_happiness_service/issues/797
[#794]: https://github.com/wloche/team_happiness_service/issues/794
[#792]: https://github.com/wloche/team_happiness_service/issues/792
[#789]: https://github.com/wloche/team_happiness_service/issues/789
[#784]: https://github.com/wloche/team_happiness_service/issues/784
[#780]: https://github.com/wloche/team_happiness_service/issues/780
[#776]: https://github.com/wloche/team_happiness_service/issues/776
[#774]: https://github.com/wloche/team_happiness_service/issues/774
[#772]: https://github.com/wloche/team_happiness_service/issues/772
[#764]: https://github.com/wloche/team_happiness_service/issues/764
[#762]: https://github.com/wloche/team_happiness_service/issues/762
[#752]: https://github.com/wloche/team_happiness_service/issues/752
[#751]: https://github.com/wloche/team_happiness_service/issues/751
[#748]: https://github.com/wloche/team_happiness_service/issues/748
[#745]: https://github.com/wloche/team_happiness_service/issues/745
[#743]: https://github.com/wloche/team_happiness_service/issues/743
[#735]: https://github.com/wloche/team_happiness_service/issues/735
[#728]: https://github.com/wloche/team_happiness_service/issues/728
[#723]: https://github.com/wloche/team_happiness_service/issues/723
[#720]: https://github.com/wloche/team_happiness_service/issues/720
[#718]: https://github.com/wloche/team_happiness_service/issues/718
[#712]: https://github.com/wloche/team_happiness_service/issues/712
[#708]: https://github.com/wloche/team_happiness_service/issues/708
[#705]: https://github.com/wloche/team_happiness_service/issues/705
[#702]: https://github.com/wloche/team_happiness_service/issues/702
[#700]: https://github.com/wloche/team_happiness_service/issues/700
[#693]: https://github.com/wloche/team_happiness_service/issues/693
[#691]: https://github.com/wloche/team_happiness_service/issues/691
[#690]: https://github.com/wloche/team_happiness_service/issues/690
[#687]: https://github.com/wloche/team_happiness_service/issues/687
[#685]: https://github.com/wloche/team_happiness_service/issues/685
[#681]: https://github.com/wloche/team_happiness_service/issues/681
[#679]: https://github.com/wloche/team_happiness_service/issues/679
[#676]: https://github.com/wloche/team_happiness_service/issues/676
[#674]: https://github.com/wloche/team_happiness_service/issues/674
[#672]: https://github.com/wloche/team_happiness_service/issues/672
[#670]: https://github.com/wloche/team_happiness_service/issues/670
[#666]: https://github.com/wloche/team_happiness_service/issues/666
[#665]: https://github.com/wloche/team_happiness_service/issues/665
[#663]: https://github.com/wloche/team_happiness_service/issues/663
[#657]: https://github.com/wloche/team_happiness_service/issues/657
[#656]: https://github.com/wloche/team_happiness_service/issues/656
[#645]: https://github.com/wloche/team_happiness_service/issues/645
[#641]: https://github.com/wloche/team_happiness_service/issues/641
[#639]: https://github.com/wloche/team_happiness_service/issues/639
[#634]: https://github.com/wloche/team_happiness_service/issues/634
[#632]: https://github.com/wloche/team_happiness_service/issues/632
[#630]: https://github.com/wloche/team_happiness_service/issues/630
[#629]: https://github.com/wloche/team_happiness_service/issues/629
[#627]: https://github.com/wloche/team_happiness_service/issues/627
[#626]: https://github.com/wloche/team_happiness_service/issues/626
[#623]: https://github.com/wloche/team_happiness_service/issues/623
[#622]: https://github.com/wloche/team_happiness_service/issues/622
[#619]: https://github.com/wloche/team_happiness_service/issues/619
[#615]: https://github.com/wloche/team_happiness_service/issues/615
[#613]: https://github.com/wloche/team_happiness_service/issues/613
[#612]: https://github.com/wloche/team_happiness_service/issues/612
[#607]: https://github.com/wloche/team_happiness_service/issues/607
[#605]: https://github.com/wloche/team_happiness_service/issues/605
[#602]: https://github.com/wloche/team_happiness_service/issues/602
[#597]: https://github.com/wloche/team_happiness_service/issues/597
[#594]: https://github.com/wloche/team_happiness_service/issues/594
[#592]: https://github.com/wloche/team_happiness_service/issues/592
[#590]: https://github.com/wloche/team_happiness_service/issues/590
[#588]: https://github.com/wloche/team_happiness_service/issues/588
[#586]: https://github.com/wloche/team_happiness_service/issues/586
[#584]: https://github.com/wloche/team_happiness_service/issues/584
[#568]: https://github.com/wloche/team_happiness_service/issues/568
[#562]: https://github.com/wloche/team_happiness_service/issues/562
[#558]: https://github.com/wloche/team_happiness_service/issues/558
[#556]: https://github.com/wloche/team_happiness_service/issues/556
[#555]: https://github.com/wloche/team_happiness_service/issues/555
[#552]: https://github.com/wloche/team_happiness_service/issues/552
[#549]: https://github.com/wloche/team_happiness_service/issues/549
[#548]: https://github.com/wloche/team_happiness_service/issues/548
[#546]: https://github.com/wloche/team_happiness_service/issues/546
[#543]: https://github.com/wloche/team_happiness_service/issues/543
[#539]: https://github.com/wloche/team_happiness_service/issues/539
[#536]: https://github.com/wloche/team_happiness_service/issues/536
[#534]: https://github.com/wloche/team_happiness_service/issues/534
[#526]: https://github.com/wloche/team_happiness_service/issues/526
[#524]: https://github.com/wloche/team_happiness_service/issues/524
[#523]: https://github.com/wloche/team_happiness_service/issues/523
[#522]: https://github.com/wloche/team_happiness_service/issues/522
[#518]: https://github.com/wloche/team_happiness_service/issues/518
[#514]: https://github.com/wloche/team_happiness_service/issues/514
[#512]: https://github.com/wloche/team_happiness_service/issues/512
[#504]: https://github.com/wloche/team_happiness_service/issues/504
[#499]: https://github.com/wloche/team_happiness_service/issues/499
[#497]: https://github.com/wloche/team_happiness_service/issues/497
[#492]: https://github.com/wloche/team_happiness_service/issues/492
[#488]: https://github.com/wloche/team_happiness_service/issues/488
[#485]: https://github.com/wloche/team_happiness_service/issues/485
[#482]: https://github.com/wloche/team_happiness_service/issues/482
[#479]: https://github.com/wloche/team_happiness_service/issues/479
[#476]: https://github.com/wloche/team_happiness_service/issues/476
[#473]: https://github.com/wloche/team_happiness_service/issues/473
[#468]: https://github.com/wloche/team_happiness_service/issues/468
[#464]: https://github.com/wloche/team_happiness_service/issues/464
[#463]: https://github.com/wloche/team_happiness_service/issues/463
[#461]: https://github.com/wloche/team_happiness_service/issues/461
[#460]: https://github.com/wloche/team_happiness_service/issues/460
[#458]: https://github.com/wloche/team_happiness_service/issues/458
[#451]: https://github.com/wloche/team_happiness_service/issues/451
[#449]: https://github.com/wloche/team_happiness_service/issues/449
[#446]: https://github.com/wloche/team_happiness_service/issues/446
[#442]: https://github.com/wloche/team_happiness_service/issues/442
[#439]: https://github.com/wloche/team_happiness_service/issues/439
[#438]: https://github.com/wloche/team_happiness_service/issues/438
[#437]: https://github.com/wloche/team_happiness_service/issues/437
[#436]: https://github.com/wloche/team_happiness_service/issues/436
[#428]: https://github.com/wloche/team_happiness_service/issues/428
[#425]: https://github.com/wloche/team_happiness_service/issues/425
[#421]: https://github.com/wloche/team_happiness_service/issues/421
[#419]: https://github.com/wloche/team_happiness_service/issues/419
[#416]: https://github.com/wloche/team_happiness_service/issues/416
[#415]: https://github.com/wloche/team_happiness_service/issues/415
[#410]: https://github.com/wloche/team_happiness_service/issues/410
[#408]: https://github.com/wloche/team_happiness_service/issues/408
[#407]: https://github.com/wloche/team_happiness_service/issues/407
[#405]: https://github.com/wloche/team_happiness_service/issues/405
[#403]: https://github.com/wloche/team_happiness_service/issues/403
[#398]: https://github.com/wloche/team_happiness_service/issues/398
[#389]: https://github.com/wloche/team_happiness_service/issues/389
[#387]: https://github.com/wloche/team_happiness_service/issues/387
[#386]: https://github.com/wloche/team_happiness_service/issues/386
[#384]: https://github.com/wloche/team_happiness_service/issues/384
[#383]: https://github.com/wloche/team_happiness_service/issues/383
[#362]: https://github.com/wloche/team_happiness_service/issues/362
[#359]: https://github.com/wloche/team_happiness_service/issues/359
[#354]: https://github.com/wloche/team_happiness_service/issues/354
[#348]: https://github.com/wloche/team_happiness_service/issues/348
[#338]: https://github.com/wloche/team_happiness_service/issues/338
[#312]: https://github.com/wloche/team_happiness_service/issues/312
[#170]: https://github.com/wloche/team_happiness_service/issues/170
[#169]: https://github.com/wloche/team_happiness_service/issues/169
[#142]: https://github.com/wloche/team_happiness_service/issues/142
