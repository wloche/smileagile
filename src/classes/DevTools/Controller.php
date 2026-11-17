<?php
/**
 * Class Controller
 *
 * @package DevTools
 */

declare(strict_types=1);

namespace DevTools;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

/**
 * Class Controller
 *
 * Chrome DevTools "Automatic workspace folders", DEV only.
 *
 * @see https://chromium.googlesource.com/devtools/devtools-frontend/+/main/docs/ecosystem/automatic_workspace_folders.md
 *
 * @package DevTools
 */
class Controller extends \Core\Controller
{

    /** @var string Project folder on the host (not in the container), set by docker-compose-dev.yml */
    private const string HOST_ROOT_DIR = 'HOST_ROOT_DIR';

    /**
     * Chrome DevTools workspace: /.well-known/appspecific/com.chrome.devtools.json
     *
     * Lets DevTools map the served files to the project folder, and save the changes made in the Sources panel.
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws HttpNotFoundException When the host folder is unknown, f.e. not started with `make dev`
     */
    public function workspace(Request $request, Response $response, array $args): Response
    {
        $root = getenv(self::HOST_ROOT_DIR);
        if (!$root) {
            throw new HttpNotFoundException($request, self::HOST_ROOT_DIR . ' is not set');
        }

        $message = [
            'workspace' => [
                'root' => $root,
                'uuid' => self::getUuid($root),
            ]
        ];

        $response->getBody()->write((string) json_encode($message, JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Stable UUID (v4 format) for a given folder, so DevTools keeps the same workspace between requests
     *
     * @param string $root
     *
     * @return string f.e. 3f2b8c1e-9a4d-4e7f-b1c2-0d9e8f7a6b5c
     */
    private static function getUuid(string $root): string
    {
        $hash = md5($root);

        return sprintf('%s-%s-4%s-%x%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            (hexdec($hash[16]) & 0x3) | 0x8,
            substr($hash, 17, 3),
            substr($hash, 20, 12)
        );
    }

}
