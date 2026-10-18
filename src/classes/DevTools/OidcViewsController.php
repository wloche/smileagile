<?php
/**
 * Class OidcViewsController
 *
 * @package DevTools
 */
declare(strict_types=1);

namespace DevTools;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use SocialLogin\Providers\Dev;

/**
 * Class OidcViewsController
 *
 * The fake OpenID Connect provider's sign in page, DEV only ({@see Dev}): the social login without a real provider,
 * for the integration tests and to try it locally.
 * - `GET /dev/oidc/authorize`: a form to pick who signs in (email, names, subject, email verified or not)
 * - `POST /dev/oidc/authorize`: back to the callback with a code ({@see OidcKeys::code()}), or `error=access_denied`
 *   (Cancel)
 *
 * The token and the keys: {@see OidcApiController}.
 *
 * @package DevTools
 */
class OidcViewsController extends \Core\Controller\Views
{

    /**
     * GET|POST /dev/oidc/authorize
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Core\Exception\Env
     */
    public function authorize(Request $request, Response $response, array $args): Response
    {
        $params = $request->getMethod() === 'POST' ? (array) $request->getParsedBody() : $request->getQueryParams();

        $redirectUri = (string) ($params['redirect_uri'] ?? '');
        if (($params['client_id'] ?? null) !== Dev::CLIENT_ID || !str_ends_with((string) parse_url($redirectUri, PHP_URL_PATH), '/views/users/auth/dev/callback')) {
            $response->getBody()->write('Unknown client or redirect URI');
            return $response->withStatus(400);
        }

        if ($request->getMethod() === 'GET') {
            //--- The sign in form, keeping the authorization request
            $hidden = [];
            foreach (['client_id', 'redirect_uri', 'state', 'nonce', 'code_challenge'] as $name) {
                $hidden[$name] = (string) ($params[$name] ?? '');
            }
            $this->getModule('view')->render($response, 'dev.oidc-authorize.html', ['hidden' => $hidden]);

            return $response;
        }

        $query = ['state' => (string) ($params['state'] ?? '')];
        if (($params['action'] ?? '') === 'cancel') {
            $query['error'] = 'access_denied';
        } else {
            $email = trim((string) ($params['email'] ?? ''));
            $claims = array_filter([
                'sub'            => trim((string) ($params['sub'] ?? '')) ?: 'dev|' . strtolower($email),
                'email'          => $email,
                'email_verified' => ($params['email_verified'] ?? '') === '1',
                'given_name'     => trim((string) ($params['given_name'] ?? '')),
                'family_name'    => trim((string) ($params['family_name'] ?? '')),
                'hd'             => trim((string) ($params['hd'] ?? '')),
                'nonce'          => (string) ($params['nonce'] ?? ''),
            ], static fn ($value) => $value !== '');

            $query['code'] = OidcKeys::code([
                'claims'         => $claims,
                'redirect_uri'   => $redirectUri,
                'code_challenge' => (string) ($params['code_challenge'] ?? ''),
            ]);
        }

        return $response
            ->withHeader('Location', $redirectUri . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986))
            ->withStatus(302);
    }

}
