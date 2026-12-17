# SmileAgile

[![Tests](https://github.com/wloche/smileagile/actions/workflows/tests.yml/badge.svg)](https://github.com/wloche/smileagile/actions/workflows/tests.yml)
[![Version](https://img.shields.io/github/v/tag/wloche/smileagile?sort=semver&label=version)](CHANGELOG.md)
[![License: ISC](https://img.shields.io/github/license/wloche/smileagile)](LICENSE)
[![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)](installation.md)
[![MCP server](https://img.shields.io/badge/MCP-server-4f46e5?logo=modelcontextprotocol&logoColor=white)](mcp.md)

Anonymous team-morale surveys for Scrum Masters: after each sprint, the team votes from 0 to 5, with an optional
comment; the Scrum Master follows the morale sprint after sprint and prepares the retrospectives.
[www.smileagile.io](https://www.smileagile.io)

## Features
* **Anonymous votes**: a vote link per survey, no account nor sign-in; a score from 0 to 5 and an optional comment, the
  vote page in 8 languages. The results are aggregated, never who voted what
* **A team's morale**: its sprints' votes and average, its usual range, the comments listed by score, the chart to
  download or to share as a public link (revocable)
* **Departments**: teams combined, their morale by periods of 1 to 3 weeks; a period or a team with fewer than 3 votes
  is hidden
* **Sign-up with Google or an email**: a company's Google Workspace account, or a Google account connecting an AI
  assistant, is active at once; the others are activated by an administrator
* **AI assistants**: an [MCP server](mcp.md) (a personal access token, or an OAuth connector for Claude, ChatGPT,
  Cursor...) reads the morale, the trends and the anonymous comments, and, with the user's approval, starts or closes
  a survey; [step by step](https://www.smileagile.io/views/guest/documentation/MCP-StepByStep)
* **Skills**: [agent skills](skills/README.md) for a retrospective script, SMART action items, the tensions nobody
  names; [step by step](https://www.smileagile.io/views/guest/documentation/Skills-StepByStep)
* **English and French**, a team exported and imported with its surveys and votes

See the [documentation](https://www.smileagile.io/views/guest/documentation).

## Some background
As a scrum master, I'm very aware of the teams' satisfaction. A team that is unhappy directly impacts its velocity but
more importantly the team members are more likely to quit.

I identified this trend, I alerted my management. I received an evasive question in return:
> Do you have any data to confirm your gut feelings?

Well... I showed my Excel charts and I had a victory feeling :).

Being French, my scale starts at 0. For 2 reasons:
* 1 star at the Michelin Guide is already something!!
* Starting at 0, my teammates have to choose between 2 which is below the average and 3, above it.

## Examples
The demo team Phoenix, as in the [documentation](https://www.smileagile.io/views/guest/documentation#how-it-works).

### The vote
![The vote page](public/assets/images/documentation/product-vote-v2.gif)

### A team's morale, sprint after sprint
![A team's morale, sprint after sprint](public/assets/images/documentation/product-morale-v1.4-en.webp)

### All the comments of a team
![All the comments of a team](public/assets/images/documentation/product-comments-v1.4-en.webp)

### A department's morale, period after period
![A department's morale, period after period](public/assets/images/documentation/product-department-v1.4-en.webp)

## Documentation
* [Installation](installation.md): the development setup, the tools
* [AWS deployment](aws-deployment.md): the production
* [Migration](migration.md): PHP 8.4
* [Database schema](scripts/database/schema.md)
* [MCP server](mcp.md): the tools, OAuth, the security
* [Skills](skills/README.md): for the assistants of Scrum Masters and Agile Coaches, f.e. a retrospective script from a
  team's morale and comments, with SmileAgile's MCP server
* [Changelog](CHANGELOG.md), also [on the site](https://www.smileagile.io/views/guest/changelog)
* [CLAUDE.md](CLAUDE.md): the project's conventions, for AI coding assistants

## Stack
PHP 8.4, Slim 4, Twig 3, MySQL 8.4, Bulma 1, jQuery 4; deployed on AWS Elastic Beanstalk, RDS, CloudFront.

## Contributing
An issue first, then a pull request: [CONTRIBUTING.md](CONTRIBUTING.md), with the [code of conduct](CODE_OF_CONDUCT.md).
A vulnerability: never in a public issue, see [SECURITY.md](SECURITY.md).

## License
[ISC](LICENSE)
