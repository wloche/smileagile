<?php
/**
 * Class Error
 *
 * @package Core
 */

namespace Core;

use Slim\App;
use PDOException;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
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
     * @return mixed
     */
    public static function error(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails,
        App $app
    )
    {
        switch (true) {
            case is_a($exception, PDOException::class):
                $payload = ['error' => 'Database error'];
                $code = 500;
                break;

            case is_a($exception, Exception::class):
            case is_a($exception, HttpNotFoundException::class):
//            case is_a($exception, HttpInternalServerErrorException::class):
            case is_a($exception, HttpMethodNotAllowedException::class):
                $payload = ['error' => $exception->getMessage()];
                $code = $exception->getCode();
                break;

            default:
                $payload = ['error' => get_class($exception) . ': Internal Server Error'];
                $code = 500;
        }

        if ($logErrors || $logErrorDetails) {
            $app->getContainer()->get('logger')->error(
                $payload['error']
                . '.' . get_class($exception)
                . ': ' . $exception->getMessage());
        }

        if ($displayErrorDetails && Env::isDev()) {
            $payload['backtrace'] = $exception->getTrace();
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
        $response->getBody()->write(
            json_encode($payload, JSON_UNESCAPED_UNICODE)
        );
        return $response->withStatus($code)
            ->withHeader('Content-Type', 'application/json');
    }

}
