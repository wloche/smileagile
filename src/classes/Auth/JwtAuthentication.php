<?php
/**
 * Class JwtAuthentication
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use DateTimeImmutable;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class JwtAuthentication
 *
 * The login token checked on the protected routes ({@see RequestAclRule}): from the `Authorization: Bearer` header or
 * the `token` cookie, over HTTPS (but on the relaxed hosts), signed by us ({@see Jwt::parse()}), within its dates
 * (issued, not before, not expired) and issued for this host. Its claims then in the `token` attribute (f.e.
 * `user-id`); anything else an {@see AuthorizationException} (Core\App: a 401, the sign-in page)
 *
 * @package Auth
 */
final class JwtAuthentication implements MiddlewareInterface
{

    /** The request's attribute holding the token's claims */
    public const string ATTRIBUTE = 'token';

    /** The cookie holding the login token */
    private const string COOKIE = 'token';

    /** The `Authorization` header's token */
    private const string BEARER = '/Bearer\s+(.*)$/i';

    /**
     * @param string[] $relaxedHosts Allowed over HTTP (f.e. localhost)
     * @param callable(ServerRequestInterface): bool $shouldAuthenticate F.e. {@see RequestAclRule}
     */
    public function __construct(private readonly array $relaxedHosts, private readonly mixed $shouldAuthenticate)
    {
    }

    /**
     * @inheritDoc
     *
     * @throws AuthorizationException No token, or not a valid one
     * @throws \RuntimeException Over HTTP, not a relaxed host
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        //--- A guest route, or one authenticated otherwise (f.e. /mcp): nothing to check
        if (!($this->shouldAuthenticate)($request)) {
            return $handler->handle($request);
        }

        $uri = $request->getUri();
        if ($uri->getScheme() !== 'https' && !in_array($uri->getHost(), $this->relaxedHosts, true)) {
            throw new \RuntimeException('Insecure use of middleware over ' . strtoupper($uri->getScheme()) . ' denied by configuration.');
        }

        try {
            $token = Jwt::parse(self::fetch($request));
        } catch (\Lcobucci\JWT\Exception $e) {
            throw new AuthorizationException('Not a valid login token', 0, $e);
        }

        $now = new DateTimeImmutable();
        if ($token->isExpired($now) || !$token->isMinimumTimeBefore($now) || !$token->hasBeenIssuedBefore($now)) {
            throw new AuthorizationException('The login token is expired, or not valid yet');
        }
        if (!$token->hasBeenIssuedBy($uri->getHost())) {
            throw new AuthorizationException('The login token was issued for another host');
        }

        return $handler->handle($request->withAttribute(self::ATTRIBUTE, $token->claims()->all()));
    }

    /**
     * The login token: the `Authorization: Bearer` header's, else the cookie's
     *
     * @throws AuthorizationException None
     */
    private static function fetch(ServerRequestInterface $request): string
    {
        if (preg_match(self::BEARER, $request->getHeaderLine('Authorization'), $matches)) {
            return $matches[1];
        }

        $cookie = $request->getCookieParams()[self::COOKIE] ?? null;
        if (is_string($cookie) && $cookie !== '') {
            return preg_match(self::BEARER, $cookie, $matches) ? $matches[1] : $cookie;
        }

        throw new AuthorizationException('Token not found.');
    }

}
