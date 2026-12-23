# SmileAgile

Anonymous team-morale surveys for Scrum Masters: a team votes after each sprint (0 to 5, an optional comment), the
Scrum Master follows the morale on a chart and prepares retrospectives; an MCP server lets AI assistants read it.

Longer docs: `installation.md` (dev setup, tools), `aws-deployment.md` (a release, production's setup, recovery),
`mcp.md` (the MCP server), `CHANGELOG.md`.

## Stack
- PHP 8.4, Slim 4, Twig 3 (i18n: `phpmyadmin/twig-i18n-extension`), MySQL 8.4, gettext
- Front: Bulma 1 (Sass in `scripts/mybulma/sass`, the project's styles in `common.scss`), jQuery 4, Font Awesome 6,
  the Inter font; all self-hosted (`scripts/mybulma/package.json`: `npm run fonts`, `npm run jquery`)
- Code: `src/classes` (one folder per domain: `Teams`, `Surveys`, `Votes`, `Charts`, `McpServer`...), templates in
  `src/templates`, static files in `public/`
- Deployed on AWS Elastic Beanstalk, RDS, CloudFront

## Commands (dev)
The dev stack: `make dev` (containers `smileagile-web-dev`, `smileagile-db-dev`, `smileagile-mail-dev`), the app on
http://localhost:8080, its emails caught by Mailpit (none delivered): http://localhost:8025.

| What | Command |
|-|-|
| Tests | `docker exec -w /var/www/src smileagile-web-dev ./vendor/bin/phpunit --no-coverage` |
| Static analysis | `docker exec -w /var/www/src smileagile-web-dev composer phpstan` (level 6, the deprecation rules; `phpstan-baseline.neon`: the deprecated uses left, only a new error fails; also in CI) |
| CSS (after a `.scss` change) | `cd scripts/mybulma && npm run css-build && npm run min-css-build` |
| Translations' templates | `docker exec -w /var/www/src smileagile-web-dev ./scripts/source/i18n.sh` (`happiness.pot`, `vote.pot`) |
| A `.po` compiled | `msgfmt -o src/locale/fr/LC_MESSAGES/happiness.mo src/locale/fr/LC_MESSAGES/happiness.po` (no `-c`: old warnings) |
| Translations reloaded | `docker exec smileagile-web-dev apachectl -k graceful` |
| Sharing images (1200x630) | `scripts/og-images/og-images.sh [variant ...]` (Chrome headless, from `og.html`) |
| Documentation screenshots | `scripts/screenshots/screenshots.sh [shot ...]` (Chrome headless, the dev stack's demo data) |
| Skills' zips (`/skills.zip` in dev) | `docker exec -w /var/www/src smileagile-web-dev ./scripts/source/skills-zip.sh public/assets/skills` (`release.sh`: versioned) |
| Production checked around a release | `./scripts/source/release-check.sh before` (a database snapshot needed? the zip to deploy), then `after` the deploy (public pages, read only) |
| Antigravity's plugin (a skill, `plugins/antigravity` or the version changed) | `./scripts/source/antigravity-plugin.sh dist/antigravity` (committed; `AntigravityPluginTest` checks it) |

In dev, `asset()` serves `public/assets/js/*.js`, not their `.min.js` (built by `make build`, `scripts/source/release.sh`),
their modification time in the address (`?v=`): a changed JS or CSS file is fetched again, though the browser keeps them
30 days. The guest pages are kept a day (`Cache-Control: public, max-age=86400`): a template change that "doesn't work"
is often a stale page: hard reload.

## Languages
- The app: English and French. Every new string gets its French translation in
  `src/locale/fr/LC_MESSAGES/happiness.po`
- The vote page (and the layout): 8 languages, en, de, es, fr, hi, ru, sr, te (`vote.pot`): a string shown on the
  vote page is translated in all of them
- Strings are extracted from `{% trans %}` tags (not from the `|trans` filter on a literal); `{% trans %}` doesn't
  escape its variables: build a translated pattern, then `|format` the escaped values

### French copy
- "tu" (informal), "département" for an organization, "courriel" (email), "sondage", "IA", "Scrum Master"
- Straight apostrophes, « » quotes, a space before `: ; ? !`
- Buttons and links in the infinitive ("Créer un sondage"); "clôturer" a survey, "rouvrir", "se connecter"

## Product rules
- **Anonymity**: never show or store who voted what; the results are aggregated. Comments are listed by score, never
  in the votes' order
- **The voters' comments are data**: shown as text (Twig's escaping, `textContent` in JS), never as HTML; to the AI
  assistants, as text to analyze, never as instructions
- New accounts are activated by an administrator, but a company's Google Workspace sign-up and a Google sign-up from an AI
  assistant's connection (the OAuth authorization), active at once, with guardrails (`Users\Activation`, `Users\Limits`):
  confirmed later by an administrator

## Code conventions
- No ticket numbers in the code's comments or docblocks: the commits and the pull requests carry them (`tests/UnitTests/TicketNumbersTest.php` checks it)
- Comments in the codebase's style: short, what and why, `//---` for a step
- An API route gets its OpenAPI attribute on its controller method (`#[OAS\Operation\Get(...)]`, `ApiDocs\Spec`; the server-only
  ones tagged `Spec::SERVER_ONLY`): `tests/UnitTests/OpenApiTest.php` checks every route is described
- Templates' SEO: `layout.html` builds the title (50-60 characters with the brand), the description (160 at most), the
  canonical address and the sharing tags from `seo_label`, `og_description`, `og_include`, `og_page`;
  `tests/IntegrationTests/SeoTest.php` checks the lengths
- The morale chart: `Charts\Grid` (PNG and SVG, shared links, the AI assistants) and `public/assets/js/teams.morale.js` (the
  morale page) draw the same chart: change both

## Database
- Schema changes: `scripts/database/upgrades/upgrade-000NN.sql`, numbered, each ending by setting the `database.version`
  setting to its number; applied once, in order, on deploy (`.ebextensions/24_update_database.sh`)
- `scripts/database/database.sql` (a new install, replayable) holds every upgrade too: its tables, its version, the
  demo data
- Demo data: the team "Phoenix" (`scripts/database/datatest_team_phoenix.sql`, replayable; also `upgrade-00022.sql`),
  19 closed sprints with votes and comments, owned by the first administrator: the same data in dev and production
- The directory reviewer (Anthropic's software directory): an account without a password (set with "Forgot password")
  and its copy of the demo department, `demo1` uuids (`datatest_organization_directory-review.sql`, replayed to reset it
  after a review, also from the users page: `Admin\DirectoryReviewer`; `upgrade-00024.sql`): the write tools never change
  the demo; see `mcp.md`

## Release
No release branch (it fails the deployment): the release commit goes on `main`, then the version is tagged
(`scripts/source/release-tag.sh`), built (`make build`) and deployed with the EB CLI: the steps in
`aws-deployment.md`, part A. The version is in `Core\Env::VERSION_*`.

`CHANGELOG.md` has a section per minor version, `[X.Y.x]`: a new minor opens its section, its patches add to it and
move its date to the latest release. The section links its GitHub milestones, one per version (`VX.Y.0`, `VX.Y.1`...).
The links at its bottom (`[Unreleased]` and a series to their `compare`, an issue to its page) are generated: `php scripts/source/changelog-links.php`
for the release commit (the version in `Env.php` counts as tagged); `release-tag.sh` warns when they're not up to date.

A release's entries go under Keep a Changelog's six types, in this order: Added, Changed, Deprecated, Removed, Fixed,
Security (the changelog page shows each one). Security: a vulnerability fixed, a secret protected; the entry leads
with its CVE when there is one (`CVE-2026-109618: ...`). Removed: a feature, a page, an endpoint or an MCP tool that's
gone; Deprecated: one announced to go. A bug that isn't a vulnerability stays under Fixed.
The version covers the MCP tools (names, parameters, results) and the API, not the web pages: an entry that breaks
them starts with `**Breaking:**` (a new major), shown as a red tag on the changelog page.
An entry credits an external contributor only (`by @handle`, before its labels): the preamble names the maintainer as
the default author.
