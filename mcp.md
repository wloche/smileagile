# MCP server
SmileAgile exposes an [MCP](https://modelcontextprotocol.io) server, so an AI assistant (Claude Code, Claude Desktop, Cursor…) can read the morale data of the user's teams.

> Status: dev only. Done: the spike ([#920](https://github.com/wloche/team_happiness_service/issues/920)) and the personal access tokens ([#921](https://github.com/wloche/team_happiness_service/issues/921)). The plan, phase by phase, is in the epic [#919](https://github.com/wloche/team_happiness_service/issues/919).

## Overview
| | |
|---|---|
| Endpoint | `/mcp` (`POST`, `GET`, `DELETE`), f.e. `http://localhost:8080/mcp` in dev |
| Transport | Streamable HTTP, plain JSON responses (no long-lived streams) |
| Protocol | `2025-11-25` (`initialize` handshake) and the stateless `2026-07-28` revision |
| Authentication | `Authorization: Bearer sa_…`: a [personal access token](#personal-access-tokens), and only that (not the login JWT, nor the `token` cookie) |
| Library | Official PHP SDK [`mcp/sdk`](https://github.com/modelcontextprotocol/php-sdk) `^0.8.1` (PHP Foundation + Symfony) |

### Tools
| Tool | Description | Hints |
|---|---|---|
| `list_teams` | The teams the logged in user owns: team ID and name | read-only, idempotent |

## Personal access tokens
A user creates them in **My Profile → AI assistants (MCP)** (`/views/users/current`): name, access (read only, or read and write), expiration (30 days, 90 days by default, 1 year). The token is shown **once**, right after its creation; the list then shows its first characters only (f.e. `sa_AbCd…`), its status, and when it was last used. A token can be revoked at any time.

| API (logged in user) | |
|---|---|
| `GET /api/users/current/tokens` | The user's tokens, never their value |
| `POST /api/users/current/tokens` | Create one: `{"name": "…", "scope": "read"\|"write", "expires_in_days": 1…365}`; the value is in the response (`token`), and only there. `422` with 10 active tokens already |
| `DELETE /api/users/current/tokens/{id}` | Revoke it (`404` if unknown, already revoked, or another user's) |

## Testing
### With Claude Code
Against the dev environment (`make dev`): create a personal access token for user `1`, then give it to Claude Code.

```shell
# In your host
jwt=`docker exec -w /var/www/src smileagile-web-dev php scripts/source/mint-jwt.php 1`
token=`curl -s -X POST -H "Content-Type: application/json" -H "Authorization: Bearer $jwt" -d '{"name":"Claude Code (dev)"}' http://localhost:8080/api/users/current/tokens | grep -o '"token":"[^"]*"' | cut -d'"' -f4`
claude mcp remove smileagile-dev
claude mcp add --transport http smileagile-dev http://localhost:8080/mcp --header "Authorization: Bearer $token"
```

- `scripts/source/mint-jwt.php <user_id>` prints a login JWT for that user (1 hour), only to call the tokens API here. **DEV only**: it refuses to run unless `\Core\Env::isDev()` is true.
- Or create the token in the browser: My Profile → AI assistants (MCP).
- The personal access token lasts 90 days. `claude mcp remove` fails harmlessly if `smileagile-dev` isn't configured yet.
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
# $token: a personal access token, created as above
docker run --rm --network container:smileagile-web-dev node:current npx -y @modelcontextprotocol/inspector --cli http://localhost/mcp --transport http --header "Authorization: Bearer $token" --method tools/list
```
`--method tools/call --tool-name list_teams` calls the tool.

## How it works
- **`McpServer\Controller`** builds the MCP server for each request and hands it the PSR-7 request (`StreamableHttpTransport`). The namespace isn't `Mcp`: it's the SDK's own.
- **Sessions**: the `initialize` handshake keeps a session between requests, stored in files (`FileSessionStore`, in the system temp folder). Lost when the instance is replaced: the client then starts a new session.
- **Tools** call the mappers directly and only return what the user may see: `list_teams` uses `Teams\Mapper::getByUserId()` (see [#929](https://github.com/wloche/team_happiness_service/issues/929)).
- **Route**: `Core\Routes\Root`, permission `mcp.canUse`.
- **`Auth\McpAccessTokenMiddleware`** authenticates the `mcp.canUse` routes with a personal access token, before the JWT middleware (`Auth\RequestAclRule` then steps aside). It sets the request's `token` attribute as the JWT middleware does, so `Auth\AclMiddleware` applies the same ACL. Module `ApiTokens` (`Entity`, `Mapper`, `ApiController`, `Routes`), table `api_token` (database version 15).

## Security
- **ACL**: the `mcp.canUse` privilege, granted to `TEAMS.OWNER` and `ORGANIZATIONS.OWNER` on the `null` resource (route level, as `locales.canRead`): a user without these roles gets a `403`. The tools then check the ownership of what they read.
- **No valid token**: `401` JSON (not the redirect to the login page of the views).
- **DNS rebinding / CORS**: the SDK middlewares, the allowed hosts are `Env::getRelaxedHosts()` (incl. `www.smileagile.io`; the SDK default is localhost only). A foreign `Origin` gets a `403`.
- **Personal access tokens only** on `/mcp`: the login JWT and the `token` cookie get a `401`.
- **Only the SHA-256 hash** of a token is stored (`api_token.token_hash`), plus its first characters to recognize it. Tokens start with `sa_`.
- **Checked on every request**: unknown, revoked or expired → `401`. The expiration is compared in the database (`NOW()`, UTC); the dates shown in the profile are UTC.
- **Rate limit**: 120 requests per token and per minute, then `429` with `Retry-After: 60`.
- **Scope**: `read` or `write`, on the request (`apiToken` attribute) for the write tools of phase 4 ([#925](https://github.com/wloche/team_happiness_service/issues/925)).
- At most 10 active tokens per user; a user's tokens are deleted with the user.
- **Deliberately not exposed**: voting, account administration, settings, messages, deleting teams or organizations, who voted what (results are aggregated). See the epic [#919](https://github.com/wloche/team_happiness_service/issues/919).

## Roadmap
| Phase | Issue |
|---|---|
| 0. Spike, go/no-go ✅ | [#920](https://github.com/wloche/team_happiness_service/issues/920) |
| 1. Personal access tokens ✅ | [#921](https://github.com/wloche/team_happiness_service/issues/921) |
| 2. Read-only tools | [#922](https://github.com/wloche/team_happiness_service/issues/922) |
| 2. Comments tool (untrusted text, access log) | [#923](https://github.com/wloche/team_happiness_service/issues/923) |
| 3. Resources and prompts | [#924](https://github.com/wloche/team_happiness_service/issues/924) |
| 4. Write tools | [#925](https://github.com/wloche/team_happiness_service/issues/925) |
| 5. OAuth 2.1 (on demand) | [#926](https://github.com/wloche/team_happiness_service/issues/926) |
| 6. Documentation and release | [#927](https://github.com/wloche/team_happiness_service/issues/927) |
