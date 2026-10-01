<?php
/**
 * Class Controller
 *
 * @package McpServer
 */

namespace McpServer;

use Core\Env;
use Core\Exception\NotFound;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server;
use Mcp\Server\Session\FileSessionStore;
use Mcp\Server\Transport\Http\Middleware\CorsMiddleware;
use Mcp\Server\Transport\Http\Middleware\DnsRebindingProtectionMiddleware;
use Mcp\Server\Transport\StreamableHttpTransport;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\StreamFactory;

/**
 * Class Controller
 *
 * MCP server (Streamable HTTP), SPIKE #920: one read-only tool, authenticated with the existing JWT.
 *
 * @see https://github.com/wloche/team_happiness_service/issues/920
 *
 * @package McpServer
 */
class Controller extends \Core\Controller
{

    /** @var string Folder of the MCP sessions (the handshake era keeps a session between requests) */
    private const SESSIONS_FOLDER = 'smileagile-mcp-sessions';

    /**
     * Handles any MCP request on /mcp (POST messages, GET, DELETE session)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function handle(Request $request, Response $response, array $args): Response
    {
        // Set by Auth\AclMiddleware from the verified JWT
        $userId = (int) $request->getAttribute('loggedUserId');

        $server = Server::builder()
            ->setServerInfo(Env::getName(), Env::getVersion())
            ->setSession(new FileSessionStore(sys_get_temp_dir() . DIRECTORY_SEPARATOR . self::SESSIONS_FOLDER))
            ->addTool(
                fn (): array => $this->listTeams($userId),
                'list_teams',
                'List my teams',
                'Lists the teams the logged in user owns: team ID and name.',
                new ToolAnnotations(readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
            )
            ->build();

        $responseFactory = new ResponseFactory();
        $streamFactory = new StreamFactory();
        $transport = new StreamableHttpTransport(
            $request,
            $responseFactory,
            $streamFactory,
            null,
            [
                new CorsMiddleware(),
                // Default allow list is localhost only: same hosts as the JWT middleware (incl. www.smileagile.io)
                new DnsRebindingProtectionMiddleware(Env::getRelaxedHosts(), $responseFactory, $streamFactory),
            ]
        );

        return $server->run($transport);
    }

    /**
     * Teams owned by the user (never Teams\Mapper::get(): it returns the teams of all users)
     *
     * @param int $userId
     *
     * @return array<int, array{team_id: int, name: string}>
     */
    private function listTeams(int $userId): array
    {
        $mapper = new \Teams\Mapper($this->getModule('db'));

        try {
            $teams = $mapper->getByUserId($userId);
        } catch (NotFound $e) {
            return [];
        }

        $result = [];
        /* @var $team \Teams\Entity */
        foreach ($teams as $team) {
            $result[] = ['team_id' => $team->getId(), 'name' => $team->getName()];
        }

        return $result;
    }

}
