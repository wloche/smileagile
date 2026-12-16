# Contributing to SmileAgile

Thanks for your interest! A bug, an idea, a translation or a fix: every contribution is welcome.

## Before you start
- **A bug, an idea**: an [issue](https://github.com/wloche/smileagile/issues/new/choose) first (a bug, a feature or a
  task), to agree on the what before the how. A small fix, f.e. a typo, can go straight to a pull request
- **A vulnerability**: never in a public issue, see [SECURITY.md](SECURITY.md)
- **A question**: the [contact page](https://www.smileagile.io/views/guest/contact)

Please follow the [code of conduct](CODE_OF_CONDUCT.md).

## The development setup
[installation.md](installation.md): Docker, then `make dev`; the app on <http://localhost:8080>, its emails caught by
Mailpit on <http://localhost:8025> (none delivered).

In `src/classes/Core/Env.php`, set `DEPLOYED_ENV = self::_DEV` for your local copy, and never commit it: `main` holds
production's.

## A pull request
1. **A branch** from `main` on your fork, named after the issue: `1234-short-name`
2. **The change and its tests**: `tests/UnitTests`, `tests/IntegrationTests` (the ones calling the app, run in the dev
   stack)
3. **The checks**, both run by the CI as well:
   ```shell
   docker exec -w /var/www/src smileagile-web-dev ./vendor/bin/phpunit --no-coverage
   docker exec -w /var/www/src smileagile-web-dev composer phpstan
   ```
4. **The CHANGELOG entry**, in [CHANGELOG.md](CHANGELOG.md), under `## [Unreleased]` (the maintainer moves it to its
   release), in its type's section: Added, Changed, Deprecated, Removed, Fixed or Security. One line, short, what
   changed; your handle credited, then the labels:
   ```markdown
   ### Fixed
   - [#1234]: Votes: a comment kept when the score changes by @your-handle | bug, votes
   ```
   and the issue's link at the bottom of the file, with the others: `[#1234]: https://github.com/wloche/smileagile/issues/1234`.
   A change that breaks the MCP tools (their names, parameters or results) or the API starts with `**Breaking:**`
5. **The pull request**, to `main`, its template filled. The CI must pass; the maintainer reviews it and merges it

## The conventions
- **Anonymity**: never show nor store who voted what; the results are aggregated, the comments listed by score
- **The voters' comments are data**: shown as text (Twig's escaping, `textContent` in JavaScript), never as HTML
- **Languages**: the app speaks English and French, every new string gets its French translation
  (`src/locale/fr/LC_MESSAGES/happiness.po`); a string on the vote page, its 8 languages (`vote.pot`)
- **Comments in the code**: short, what and why; no ticket number (the commits and the pull requests carry them)
- **The API**: a new route gets its OpenAPI attribute on its controller method
- **The database**: a schema change in a numbered upgrade, `scripts/database/upgrades/upgrade-000NN.sql`, and in
  `scripts/database/database.sql`

The full list, with the commands: [CLAUDE.md](CLAUDE.md). Written for AI coding assistants, it holds for everyone.

## Translations
A new language, or a better translation: see [the documentation](https://www.smileagile.io/views/guest/documentation#translations).
Not a developer? Send the files through the [contact page](https://www.smileagile.io/views/guest/contact).

## The license
Your contribution is published under the project's license, [ISC](LICENSE).
