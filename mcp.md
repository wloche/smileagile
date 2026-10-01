# MCP server
SmileAgile exposes an [MCP](https://modelcontextprotocol.io) server, so an AI assistant (Claude Code, Claude Desktop, Cursor…) can read the morale data of the user's teams.

> Status: **spike** ([#920](https://github.com/wloche/team_happiness_service/issues/920)), dev only. The plan, phase by phase, is in the epic [#919](https://github.com/wloche/team_happiness_service/issues/919).

## Overview
| | |
|---|---|
| Endpoint | `/mcp` (`POST`, `GET`, `DELETE`), f.e. `http://localhost:8080/mcp` in dev |
| Transport | Streamable HTTP, plain JSON responses (no long-lived streams) |
| Protocol | `2025-11-25` (`initialize` handshake) and the stateless `2026-07-28` revision |
| Authentication | `Authorization: Bearer <JWT>`, the same JWT as the login (spike only, see [Security](#security)) |
| Library | Official PHP SDK [`mcp/sdk`](https://github.com/modelcontextprotocol/php-sdk) `^0.8.1` (PHP Foundation + Symfony) |

### Tools
| Tool | Description | Hints |
|---|---|---|
| `list_teams` | The teams the logged in user owns: team ID and name | read-only, idempotent |

## Testing
### With Claude Code
Against the dev environment (`make dev`):

```shell
# In your host
claude mcp remove smileagile-dev
token=`docker exec -w /var/www/src smileagile-web-dev php scripts/source/mint-jwt.php 1`
claude mcp add --transport http smileagile-dev http://localhost:8080/mcp --header "Authorization: Bearer $token"
```

- `scripts/source/mint-jwt.php <user_id>` prints a JWT for that user, built as the login does. **DEV only**: it refuses to run unless `\Core\Env::isDev()` is true.
- The token expires after 1 hour, as the login one: run the 3 commands again when `/mcp` gets a `401`. The first one fails harmlessly if `smileagile-dev` isn't configured yet.
- `1` is the user ID: the tools answer as this user (f.e. `list_teams` only lists the teams this user owns).

Then, in a new Claude Code session:
1. `/mcp` to check the MCP server: `smileagile-dev` should be connected
2. Ask in a normal message, f.e. `List my SmileAgile teams`: Claude calls `smileagile-dev`

```
❯ List my SmileAgile teams

  Called smileagile-dev

● Your SmileAgile teams (from the dev server) are:
  | ID | Name           |
  | 1  | Test k*9()     |
  | 4  | UnitTest-Token |
```

### With the MCP Inspector
Without Claude Code, with the [MCP Inspector](https://github.com/modelcontextprotocol/inspector) (Node.js in a container, sharing the web container's network, so `localhost` is the app):
```shell
token=`docker exec -w /var/www/src smileagile-web-dev php scripts/source/mint-jwt.php 1`
docker run --rm --network container:smileagile-web-dev node:current npx -y @modelcontextprotocol/inspector --cli http://localhost/mcp --transport http --header "Authorization: Bearer $token" --method tools/list
```
`--method tools/call --tool-name list_teams` calls the tool.

## How it works
- **`McpServer\Controller`** builds the MCP server for each request and hands it the PSR-7 request (`StreamableHttpTransport`). The namespace isn't `Mcp`: it's the SDK's own.
- **Sessions**: the `initialize` handshake keeps a session between requests, stored in files (`FileSessionStore`, in the system temp folder). Lost when the instance is replaced: the client then starts a new session.
- **Tools** call the mappers directly and only return what the user may see: `list_teams` uses `Teams\Mapper::getByUserId()` (see [#929](https://github.com/wloche/team_happiness_service/issues/929)).
- **Route**: `Core\Routes\Root`, permission `Acl::PRIVILEGE_MCP` (`mcp.canUse`).

## Security
- **ACL**: the `mcp` resource (route level) and the `mcp.canUse` privilege, granted to `TEAMS.OWNER` and `ORGANIZATIONS.OWNER`. `Auth\AclMiddleware` gives `/mcp` this resource, as it does `null` for `/backdoor/*`. The tools then check the ownership of what they read.
- **No valid token**: `401` JSON (not the redirect to the login page of the views).
- **DNS rebinding / CORS**: the SDK middlewares, the allowed hosts are `Env::getRelaxedHosts()` (incl. `www.smileagile.io`; the SDK default is localhost only). A foreign `Origin` gets a `403`.
- **Spike only**: `/mcp` accepts the login JWT (header or `token` cookie). Phase 1 ([#921](https://github.com/wloche/team_happiness_service/issues/921)) replaces it with personal access tokens, and `/mcp` should then accept them only.
- **Deliberately not exposed**: voting, account administration, settings, messages, deleting teams or organizations, who voted what (results are aggregated). See the epic [#919](https://github.com/wloche/team_happiness_service/issues/919).

## Roadmap
| Phase | Issue |
|---|---|
| 0. Spike, go/no-go | [#920](https://github.com/wloche/team_happiness_service/issues/920) |
| 1. Personal access tokens | [#921](https://github.com/wloche/team_happiness_service/issues/921) |
| 2. Read-only tools | [#922](https://github.com/wloche/team_happiness_service/issues/922) |
| 2. Comments tool (untrusted text, access log) | [#923](https://github.com/wloche/team_happiness_service/issues/923) |
| 3. Resources and prompts | [#924](https://github.com/wloche/team_happiness_service/issues/924) |
| 4. Write tools | [#925](https://github.com/wloche/team_happiness_service/issues/925) |
| 5. OAuth 2.1 (on demand) | [#926](https://github.com/wloche/team_happiness_service/issues/926) |
| 6. Documentation and release | [#927](https://github.com/wloche/team_happiness_service/issues/927) |
