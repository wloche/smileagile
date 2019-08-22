<?php


namespace Core;

use Psr\Http\Message\ServerRequestInterface;
use Fig\Http\Message\RequestMethodInterface;
use Slim\Exception\HttpBadRequestException;

//ServerRequestInterface
class Request
{

    /**
     *
     * @param ServerRequestInterface $request
     *
     * @return null|array|object|Patches The deserialized body parameters, if any.
     *     These will typically be an array or object.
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
                        //var_dump(json_last_error_msg(), json_last_error());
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