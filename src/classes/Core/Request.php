<?php
/**
 * Class Request
 *
 * @package Core
 */

namespace Core;

use Psr\Http\Message\ServerRequestInterface;
use Fig\Http\Message\RequestMethodInterface;
use Slim\Exception\HttpBadRequestException;

/**
 * Class Request
 *
 * @package Core
 */
class Request
{

    /**
     * Get a specific parameter from @link ServerRequestInterface
     *
     * @param ServerRequestInterface $request
     * @param string $param
     * @param mixed $default
     * @return mixed|null
     */
    public static function getQueryParam(ServerRequestInterface $request, string $param, $default = null)
    {
        $queryParams = $request->getQueryParams();
        if (array_key_exists($param, $queryParams)) {
            return $queryParams[$param];
        }
        return $default;
    }

    /**
     *
     * @param ServerRequestInterface $request
     *
     * @return null|array|object|Patches The deserialized body parameters, if any.
     *     These will typically be an array or object.
     *
     * @throws HttpBadRequestException
     */
    public static function getParsedBody(ServerRequestInterface $request)
    {
        $header = $request->getHeader('Content-type');
        if (count($header) !== 1) {
            throw new BadHeaderException("'Content-type' header must be present", 500);
        }

        switch ($request->getMethod()) {
            case RequestMethodInterface::METHOD_PATCH:
                $body = file_get_contents('php://input');

                if ($header[0] == 'application/json') {
                    $arr = @json_decode($body, true);
                    if (json_last_error() != JSON_ERROR_NONE) {
                        throw new HttpBadRequestException($request, 'JSON Body expected: ' . json_last_error_msg());
                    }

                    $patches = new Patches($arr);

                    return $patches;
                }
                break;
            default:
                return $request->getParsedBody();
        }
    }
}