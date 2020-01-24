<?php
/**
 * Class Localization
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

use Core\Exception\Runtime;
use Core\Locale;
use Core\Env;
use HansOtt\PSR7Cookies\InvalidArgumentException;
use HansOtt\PSR7Cookies\SetCookie;
use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class Localization
 *
 * @package Core\Middleware
 */
class Localization implements MiddlewareInterface
{

    /** @var Container */
    private $_container;

    /**
     * ResourcesMiddleware constructor
     *
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->_container = $container;
    }

    /**
     * Setting the language based on:
     * - parameter
     * - cookie
     * - HTTP_ACCEPT_LANGUAGE
     *
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $lang = \Core\Request::getCookieParam($request, 'lang');
        $queryLang = \Core\Request::getQueryParam($request, 'lang');

        $cookie = null;

        if ($queryLang && $queryLang !== $lang) {
            //--- Set the lang cookie, server side
            try {
                $cookie = new SetCookie(
                    'lang',
                    $queryLang,
                    time() + 3600*24*500,
                    '/',
                    '',
                    !Env::isDev(),
                    true,
                    'strict'
                );
                $lang = $queryLang;
            } catch (InvalidArgumentException $e) {
                $this->getModule('logger')->addError($e->getMessage());
                throw new Runtime('Cannot set the lang cookie');
            }
        }

        if (!$lang && array_key_exists('HTTP_ACCEPT_LANGUAGE', $_SERVER)) {
            //--- Most likely coming from POSTMAN of XHR: don't need any translations
            $lang = $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        }

        $locales = Locale::parseHttpAcceptLanguage($lang);

        Locale::setLocale($locales);

        if ($cookie) {
            return $cookie->addToResponse($handler->handle($request));
        } else {
            return $handler->handle($request);
        }
    }

}