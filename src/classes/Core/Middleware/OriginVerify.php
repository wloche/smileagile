<?php
/**
 * Class OriginVerify
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

use Auth\LocalhostAssertion;
use Core\Env;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory as SlimPsr7ResponseFactory;

/**
 * Class OriginVerify
 *
 * In production, only the requests coming through CloudFront: it sends a secret header to the origin
 * (`X-Origin-Verify`, `Env::getOriginSecrets()`), a request without it is refused (403). A request made straight to the
 * instance would choose the headers the app trusts (`Host`, `X-Forwarded-Proto`, `X-Forwarded-For`).
 *
 * - The machine itself (the loopback peer) => proceed
 * - No secret set => proceed, the site in maintenance (@see \Core\Settings::isOriginSecretMissing()), an error logged
 * - The header removed before the app: never logged nor shown
 *
 * The first middleware (added last).
 *
 * @package Core\Middleware
 */
class OriginVerify implements MiddlewareInterface
{

    /** The header CloudFront sends to the origin (distribution → Origins → custom headers) */
    public const string HEADER = 'X-Origin-Verify';

    /**
     * @param bool $enforced In production
     * @param string[] $secrets The accepted values
     */
    public function __construct(private readonly bool $enforced, #[\SensitiveParameter] private readonly array $secrets)
    {
    }

    /**
     * From the environment: enforced in production, the secrets from its variables
     *
     * @return self
     */
    public static function fromEnv(): self
    {
        return new self(Env::isProd(), Env::getOriginSecrets());
    }

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->enforced || LocalhostAssertion::isLoopback($request->getServerParams()['REMOTE_ADDR'] ?? null)) {
            return $handler->handle($request->withoutHeader(self::HEADER));
        }
        if (!$this->secrets) {
            trigger_error('ORIGIN_VERIFY_SECRET is not set: the site is in maintenance, the origin open', E_USER_WARNING);
            return $handler->handle($request->withoutHeader(self::HEADER));
        }

        //--- Every secret compared, in constant time
        $value = $request->getHeaderLine(self::HEADER);
        $valid = false;
        foreach ($this->secrets as $secret) {
            $valid = hash_equals($secret, $value) || $valid;
        }
        if ($valid) {
            return $handler->handle($request->withoutHeader(self::HEADER));
        }

        $response = (new SlimPsr7ResponseFactory)->createResponse(StatusCodeInterface::STATUS_FORBIDDEN);
        $response->getBody()->write('Forbidden');
        return $response->withHeader('Content-Type', 'text/plain');
    }

}
