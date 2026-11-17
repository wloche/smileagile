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

use Core\Settings;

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

    /** @var string */
    private const PARAM_NAME = 'lang';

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
        $lang = \Core\Request::getCookieParam($request, self::PARAM_NAME);
        $queryLang = \Core\Request::getQueryParam($request, self::PARAM_NAME);

        $cookie = null;
        $setLanguage = ($queryLang && $queryLang !== $lang);
        if ($setLanguage) {
            $lang = $queryLang;
        } elseif (!$lang && array_key_exists('HTTP_ACCEPT_LANGUAGE', $_SERVER)) {
            //--- Most likely coming from POSTMAN of XHR: don't need any translations
            $lang = $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        }

        //--- None (no cookie, parameter nor header, f.e. curl): the default locale
        $locales = Locale::parseHttpAcceptLanguage((string) $lang);
        $locale = Locale::setLocale($locales);

        if ($setLanguage) {
            $this->_container->get('logger')->info('Set to ' . $locale);

            //--- Set the lang cookie, server side
            $request = $request->withAttribute('userLanguage', $locale);
            $cookie = self::setCookie($locale);

            return $cookie->addToResponse($handler->handle($request));
        } else {
            return $handler->handle($request);
        }
    }

    /**
     * Unset the 'lang' cookie
     *
     * Somehow, SetCookie::thatDeletesCookie() Doesn't work
     *
     * @return SetCookie
     * @throws Runtime
     */
    public static function unsetCookie(): SetCookie
    {
        try {
            $cookie = new SetCookie(
                self::PARAM_NAME,
                'deleted',
                1,
                '/',
                '',
                Env::isProd(),
                true,
                'strict'
            );
        } catch (InvalidArgumentException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new Runtime('Cannot unset the lang cookie');
        }

        return $cookie;
    }

    /**
     * Set the 'lang' cookie
     *
     * @param string $locale F.e. fr-FR
     * @return SetCookie
     * @throws Runtime
     * @throws \DI\DependencyException
     * @throws \DI\NotFoundException
     */
    public static function setCookie(string $locale): SetCookie
    {
        try {
            $cookie = new SetCookie(
                self::PARAM_NAME,
                $locale,
                time() + Settings::getInstance()->jwt->expiration + 10,
                '/',
                '',
                Env::isProd(),
                true,
                'strict'
            );
        } catch (InvalidArgumentException $e) {
//            $this->_container->get('logger')->error($e->getMessage());
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new Runtime('Cannot set the lang cookie');
        }
        return $cookie;
    }
}