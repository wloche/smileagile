<?php
/**
 * Class Request
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Psr\Http\Message\ServerRequestInterface;
use Fig\Http\Message\RequestMethodInterface;
use Core\Exception\BadRequest;

/**
 * Class Request
 *
 * @package Core
 */
class Request
{

    /** Boolean type */
    public const string TYPE_BOOL = 'bool';
    /** Integer type */
    public const string TYPE_INT = 'int';
    /** String type */
    public const string TYPE_STRING = 'string';

    /**
     * Get a specific parameter from @link ServerRequestInterface
     *
     * @param ServerRequestInterface $request
     * @param string $param
     * @param string $type One of the TYPE_ constants
     * @param mixed $default When the parameter is missing
     *
     * @return bool|string|int|null null: not of the type (f.e. a list, ?x[]=1)
     *
     * @throws \OutOfRangeException
     */
    public static function getQueryParam(ServerRequestInterface $request, string $param, string $type = self::TYPE_STRING, mixed $default = null): mixed
    {
        $queryParams = $request->getQueryParams();
        if (array_key_exists($param, $queryParams)) {
            return self::setType($queryParams[$param], $type);
        }
        return $default;
    }

    /**
     * Get a specific cookie from @link ServerRequestInterface
     *
     * @param ServerRequestInterface $request
     * @param string $param
     * @param string $type One of the TYPE_ constants
     * @param mixed $default When the cookie is missing
     *
     * @return bool|string|int|null null: not of the type
     *
     * @throws \OutOfRangeException
     */
    public static function getCookieParam(ServerRequestInterface $request, string $param, string $type = self::TYPE_STRING, mixed $default = null): mixed
    {
        $queryParams = $request->getCookieParams();
        if (array_key_exists($param, $queryParams)) {
            return self::setType($queryParams[$param], $type);
        }
        return $default;
    }

    /**
     * Set a given type to a variable
     *
     * @param mixed $value A query parameter or a cookie: a text, or a list (f.e. ?x[]=1)
     * @param string $type One of the TYPE_ constants
     *
     * @return bool|string|int|null null: not of the type, a list
     *
     * @throws \OutOfRangeException
     */
    private static function setType(mixed $value, string $type): bool|string|int|null
    {
        //--- A list (f.e. ?x[]=1) is none of the types (a text would be "Array")
        if (!is_scalar($value)) {
            return null;
        }

        switch ($type) {
            case self::TYPE_BOOL:
                switch ($value) {
                    case 'true':
                    case '1':
                        return true;

                    case 'false':
                    case '0':
                        return false;
                }
                return null;

            case self::TYPE_INT:
                $v = $value;
                if (!settype($v, 'int')) {
                    return null;
                }
                return $v;

            case self::TYPE_STRING:
                return (string) $value;

            default:
                throw new \OutOfRangeException(__CLASS__ . '::' . __METHOD__ . '(): Type must be one the defined constants');
        }
    }

    /**
     * The body of a request: a JSON one's (POST, PUT, PATCH), the parsed one otherwise
     *
     * @param ServerRequestInterface $request
     *
     * @return mixed The deserialized body parameters, if any: typically an array, Patches for a PATCH
     *
     * @throws BadRequest Not a JSON body; a PATCH's not a list of operations
     */
    public static function getParsedBody(ServerRequestInterface $request): mixed
    {
        $header = $request->getHeader('Content-type');
        if (count($header) !== 1) {
            throw new BadRequest("'Content-type' header must be present");
        }

        switch ($request->getMethod()) {
            case RequestMethodInterface::METHOD_PATCH:
            case RequestMethodInterface::METHOD_POST:
            case RequestMethodInterface::METHOD_PUT:
                $body = (string) file_get_contents('php://input');

                if (strpos($header[0], 'application/json') === false) {
                    throw new BadRequest('Content-type must be "application/json", "' . $header[0] . '"" provided');
                }

                $json = @json_decode($body, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new BadRequest('JSON Body expected: ' . json_last_error_msg());
                }

                if ($request->getMethod() === RequestMethodInterface::METHOD_PATCH) {
                    if (!is_array($json)) {
                        throw new BadRequest('A JSON list of operations is expected');
                    }
                    return new Patches($json);
                }
                return $json;

            default:
                return $request->getParsedBody();
        }
    }

    /**
     * The body of a JSON request (POST, PUT) as an array: an object's fields; a text, a number, a boolean or null refused
     *
     * @param ServerRequestInterface $request
     *
     * @return array
     *
     * @throws BadRequest Not a JSON body, or not an object
     */
    public static function getParsedObject(ServerRequestInterface $request): array
    {
        $parsedBody = self::getParsedBody($request);
        if (!is_array($parsedBody)) {
            throw new BadRequest('A JSON object is expected');
        }

        return $parsedBody;
    }

    /**
     * Scheme, host and port of the request, f.e. https://www.smileagile.io, or http://localhost:8080 in dev
     *
     * The links built with it point to the environment serving the request. Behind CloudFront, the scheme comes from
     * `X-Forwarded-Proto` (set from `CloudFront-Forwarded-Proto` by `.platform/httpd/conf.d/cloudfront.conf`), and the
     * host is the forwarded `Host` header: `www.smileagile.io` in production.
     *
     * @param ServerRequestInterface $request
     *
     * @return string
     */
    public static function baseUrl(ServerRequestInterface $request): string
    {
        $uri = $request->getUri();
        $scheme = $request->getHeaderLine('X-Forwarded-Proto') ?: $uri->getScheme();

        return $scheme . '://' . $uri->getHost() . ($uri->getPort() ? ':' . $uri->getPort() : '');
    }

    /**
     * An IPv4 range's first and last addresses, f.e. 160.79.104.0/21 => 160.79.104.0, 160.79.111.255 (as integers)
     *
     * @param string $cidr
     *
     * @return array{int, int}
     */
    public static function ipv4Range(string $cidr): array
    {
        [$network, $bits] = explode('/', $cidr) + [1 => '32'];
        $mask = $bits === '0' ? 0 : (~0 << (32 - (int) $bits)) & 0xFFFFFFFF;
        $first = ip2long($network) & $mask;

        return [$first, $first | (~$mask & 0xFFFFFFFF)];
    }

    /**
     * The client's IP: the last X-Forwarded-For hop (the viewer's address, added by CloudFront), else the connection's
     *
     * @param ServerRequestInterface $request
     *
     * @return string|null
     */
    public static function clientIp(ServerRequestInterface $request): ?string
    {
        $forwarded = array_filter(array_map('trim', explode(',', $request->getHeaderLine('X-Forwarded-For'))));
        $ip = $forwarded ? end($forwarded) : ($request->getServerParams()['REMOTE_ADDR'] ?? null);

        return $ip === null ? null : substr($ip, 0, 45);
    }

    /**
     * Is an IPv4 address in a range? An IPv6 address, or none, isn't
     *
     * @param string|null $ip
     * @param string $cidr F.e. 160.79.104.0/21
     *
     * @return bool
     */
    public static function ipInRange(?string $ip, string $cidr): bool
    {
        $long = $ip === null ? false : ip2long($ip);
        if ($long === false) {
            return false;
        }
        [$first, $last] = self::ipv4Range($cidr);

        return $long >= $first && $long <= $last;
    }

}
