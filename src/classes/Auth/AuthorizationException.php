<?php
/**
 * Class AuthorizationException
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

/**
 * Class AuthorizationException
 *
 * Not signed in: no login token, or not a valid one ({@see JwtAuthentication}), a personal access token unknown
 * ({@see McpAccessTokenMiddleware}), an account no longer active ({@see AclMiddleware}). Core\App answers a 401 (an API,
 * /mcp) or the sign-in page, the login cookie cleared
 *
 * @package Auth
 */
class AuthorizationException extends \RuntimeException
{
}
