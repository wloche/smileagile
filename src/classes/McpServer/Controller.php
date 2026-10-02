<?php
/**
 * Class Controller
 *
 * @package McpServer
 */

namespace McpServer;

use Core\Env;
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
 * MCP server (Streamable HTTP): the server and its transport; the tools are in {@see ReadOnlyTools} and {@see WriteTools},
 * the resources in {@see Resources}, the prompts in {@see Prompts}.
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
        // Set by Auth\AclMiddleware, from the personal access token (Auth\McpAccessTokenMiddleware)
        $userId = (int) $request->getAttribute('loggedUserId');
        $apiToken = $request->getAttribute(\Auth\McpAccessTokenMiddleware::ATTRIBUTE);

        $builder = Server::builder()
            ->setServerInfo(Env::getName(), Env::getVersion())
            ->setSession(new FileSessionStore(sys_get_temp_dir() . DIRECTORY_SEPARATOR . self::SESSIONS_FOLDER));
        $db = $this->getModule('db');
        $access = new Access($db, $userId);
        (new ReadOnlyTools($db, $userId, $apiToken instanceof \ApiTokens\Entity ? $apiToken->getId() : null))->register($builder);
        if ($apiToken instanceof \ApiTokens\Entity) {
            // Only listed for a `write` token
            (new WriteTools($db, $access, $apiToken->getId(), $apiToken->getScope(), $request))->register($builder);
        }
        (new Resources($db, $access, $this->getModule('view')))->register($builder);
        (new Prompts($access))->register($builder);
        $server = $builder->build();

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


}
