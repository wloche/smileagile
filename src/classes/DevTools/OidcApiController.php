<?php
/**
 * Class OidcApiController
 *
 * @package DevTools
 */
declare(strict_types=1);

namespace DevTools;

use Firebase\JWT\JWT;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use SocialLogin\Providers\Dev;

/**
 * Class OidcApiController
 *
 * The fake OpenID Connect provider's endpoints called by this server, DEV only ({@see Dev}):
 * - `POST /dev/oidc/token`: the code (client secret, PKCE verifier) for an ID token, signed RS256
 * - `GET /dev/oidc/jwks`: the public key
 *
 * The sign in page: {@see OidcViewsController}.
 *
 * @package DevTools
 */
class OidcApiController extends \Core\Controller\Api
{

    /**
     * POST /dev/oidc/token
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Core\Exception\Env
     */
    public function token(Request $request, Response $response, array $args): Response
    {
        $params = (array) $request->getParsedBody();

        if (($params['client_id'] ?? null) !== Dev::CLIENT_ID || !hash_equals((new Dev())->getClientSecret(), (string) ($params['client_secret'] ?? ''))) {
            return self::json($response, ['error' => 'invalid_client'], 401);
        }

        $code = OidcKeys::fromCode((string) ($params['code'] ?? ''));
        $verifier = (string) ($params['code_verifier'] ?? '');
        if ($code === null || ($code['redirect_uri'] ?? null) !== ($params['redirect_uri'] ?? null)
            || !hash_equals((string) $code['code_challenge'], JWT::urlsafeB64Encode(hash('sha256', $verifier, true)))) {
            return self::json($response, ['error' => 'invalid_grant'], 400);
        }

        $now = time();
        $idToken = JWT::encode(
            ['iss' => Dev::ISSUER, 'aud' => Dev::CLIENT_ID, 'iat' => $now, 'exp' => $now + OidcKeys::TTL] + $code['claims'],
            OidcKeys::privateKey(),
            'RS256',
            OidcKeys::KID
        );

        return self::json($response, ['id_token' => $idToken, 'access_token' => 'dev', 'token_type' => 'Bearer', 'expires_in' => OidcKeys::TTL]);
    }

    /**
     * GET /dev/oidc/jwks
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function jwks(Request $request, Response $response, array $args): Response
    {
        return self::json($response, ['keys' => [OidcKeys::publicJwk()]]);
    }

    /**
     * @param Response $response
     * @param array $data
     * @param int $status
     *
     * @return Response
     */
    private static function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_SLASHES));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }

}
