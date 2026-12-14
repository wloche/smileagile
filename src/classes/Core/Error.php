<?php
/**
 * Class Error
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Auth\Session;
use Slim\App;
use PDOException;
use Slim\Exception\HttpException;
use Slim\Exception\HttpNotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Class Error
 *
 * @package Core
 */
class Error
{

    /**
     * Define Custom Error Handler
     *
     * @param ServerRequestInterface $request
     * @param Throwable $exception
     * @param bool $displayErrorDetails
     * @param bool $logErrors
     * @param bool $logErrorDetails
     * @param App $app
     *
     * @return ResponseInterface
     */
    public static function error(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails,
        App $app
    ): ResponseInterface
    {
        switch (true) {
            case $exception instanceof \Lcobucci\JWT\Exception:
                //--- A login cookie that isn't ours: not a JWT, not decodable, not signed by us. Cleared as a sign-out
                //--- does (its path, its flags), back to the home page
                $response = $app->getResponseFactory()->createResponse();
                return Session::clear($response->withHeader('Location', '/')->withStatus(307 /*STATUS_TEMPORARY_REDIRECT*/));

            case is_a($exception, PDOException::class):
                $payload = ['error' => 'Database error'];
                $code = 500;
                break;

            case is_a($exception, Exception::class):
            case is_a($exception, HttpException::class):
                $payload = ['error' => $exception->getMessage()];
                $code = $exception->getCode();
                break;

            default:
                $payload = ['error' => get_class($exception) . ': Internal Server Error'];
                $code = 500;
        }

        if ($logErrors || $logErrorDetails) {
            $message = $payload['error']
                . '.' . get_class($exception)
                . ': ' . $exception->getMessage();
            $app->getContainer()->get('logger')->error($message);
            trigger_error($message, E_USER_WARNING);

            if (is_a($exception, HttpNotFoundException::class)) {
                trigger_error(
                    '[HttpNotFoundException]'
                    . ' Path: ' . $request->getUri()->getPath()
                    . ', Referer: ' . implode('|', $request->getHeader('Referer'))
                    . ', User-Agent: ' . implode('|', $request->getHeader('User-Agent'))
                    . ', Accept-Language: ' . implode('|', $request->getHeader('Accept-Language')),
                    E_USER_WARNING
                );
            }
        }

        if ($displayErrorDetails && $logErrorDetails) {
            $payload['backtrace'] = \debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 10);
            $payload['file'] = $exception->getFile();
            $payload['line'] = $exception->getLine();
            $payload['message'] = $exception->getMessage();
        }

        $response = $app->getResponseFactory()->createResponse();

        if (strpos($request->getUri()->getPath(), '/views') === 0) {
            //--- a Web View/HTML

            $app->getContainer()->get('view')->render($response, 'error.html', [
                'page_title' => 'Error',
                'error' => $payload,
                'code' => $code
            ]);

            return $response->withStatus($code);
        }

        //--- Not a Web View/HTML => Default to JSON
        $json = @json_encode($payload, JSON_UNESCAPED_UNICODE);
        if (false === $json) {
            if ($_SERVER['DISPLAY_DEBUG_DETAILS'] ?? false) {
                print_r($payload);
            }
            $response->getBody()->write(
                (string) json_encode([ 'error' => 'JSON Payload is not valid!' ])
            );
        } else {
            $response->getBody()->write($json);
        }

        //--- A limit's wait (f.e. the sign-in's failed attempts)
        if ($exception instanceof \Core\Exception\TooManyRequests && $exception->getRetryAfter() > 0) {
            $response = $response->withHeader('Retry-After', (string) $exception->getRetryAfter());
        }

        return $response->withStatus($code)
            ->withHeader('Content-Type', 'application/json');
    }

}
