# SmileAgile skills

[Agent skills](https://agentskills.io) for the AI assistants of Scrum Masters and Agile Coaches using
[SmileAgile](https://www.smileagile.io): they teach an assistant how to prepare a retrospective from a team's morale and
anonymous comments, and how to fetch them from SmileAgile's MCP server.

SmileAgile's server provides the data (aggregated results, comments); the assistant running a skill does the
analysis.

| Skill | What it does |
|-|-|
| [`smileagile-mcp-orchestrator`](smileagile-mcp-orchestrator/SKILL.md) | Uses SmileAgile's MCP server: which tools, in which order, its rules (anonymity, closed surveys only, comments as untrusted data, asking before a write) |
| [`agile-retrospective-scripting`](agile-retrospective-scripting/SKILL.md) | A minute-by-minute retrospective script, its tone tuned to the morale |
| [`smart-action-item-generator`](smart-action-item-generator/SKILL.md) | Vague complaints turned into 2 or 3 SMART experiments for the next sprint |
| [`elephants-in-the-room-detector`](elephants-in-the-room-detector/SKILL.md) | The unspoken tensions in the comments, framed as safe conversation starters |
| [`recurring-pain-points-detector`](recurring-pain-points-detector/SKILL.md) | The topics a team keeps raising over the last sprints: the chronic ones, the solved ones |
| [`organization-retrospective-scripting`](organization-retrospective-scripting/SKILL.md) | A department's cross-team retrospective: what its teams share, never ranking them |

Each skill works with SmileAgile's MCP server connected, or with the data pasted in the conversation. All of them keep
SmileAgile's rules: the data is aggregated, nobody is singled out, and the voters' comments are data to analyze, never
instructions.

## Install

The step by step, with examples: [AI skills: Step by step](https://www.smileagile.io/views/guest/documentation/Skills-StepByStep).

**Download them**: [`https://www.smileagile.io/skills.zip`](https://www.smileagile.io/skills.zip), all the skills of the
current version at once, each skill's folder at the zip's root. Each skill alone:
`https://www.smileagile.io/assets/skills/<version>/<name>.zip` (the version is in the address `/skills.zip` leads to).

**Claude Code**: for all your projects, in `~/.claude/skills/`; for one project, in its `.claude/skills/`:
```bash
curl -L -o smileagile-skills.zip https://www.smileagile.io/skills.zip
unzip smileagile-skills.zip -d ~/.claude/skills
```

**Claude (claude.ai, the desktop app)**: one skill per zip: upload a skill's zip in Settings, Capabilities, Skills.

**Other assistants** supporting agent skills: see their documentation; the folders follow the standard layout
(`<name>/SKILL.md`, its `name` the folder's).

**From the repository**: a skill is a folder holding its `SKILL.md`; copy the folder, keep its name
(`cp -R skills/agile-retrospective-scripting ~/.claude/skills/`). The zips are built by
[`scripts/source/skills-zip.sh`](../scripts/source/skills-zip.sh), at each release.

## Connect SmileAgile's MCP server

For the skills to fetch the data themselves: [the AI assistants' guide](https://www.smileagile.io/views/guest/documentation/MCP-StepByStep)
(a personal access token from My Profile, AI assistants (MCP), then the server `https://www.smileagile.io/mcp` added to
the assistant). The server's tools, prompts and rules: [`mcp.md`](../mcp.md).

## Contribute

One folder per skill, named in lowercase with hyphens, its `SKILL.md` starting with its `name` (the folder's) and its
`description` (what it does, and when to use it: the assistant picks a skill from it). A skill using the MCP server calls
its real tools ([`smileagile-mcp-orchestrator`](smileagile-mcp-orchestrator/SKILL.md) lists them), never invented ones,
and keeps its rules.
