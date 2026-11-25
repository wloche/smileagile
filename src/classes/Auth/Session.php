<?php
/**
 * Class Session
 *
 * @package Auth
 */
declare(strict_types=1);

namespace Auth;

use Core\Env;
use Core\Exception\Runtime as RuntimeException;
use Core\Locale;
use Core\Middleware\Localization;
use Core\Settings;
use HansOtt\PSR7Cookies\InvalidArgumentException;
use HansOtt\PSR7Cookies\SetCookie;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Session
 *
 * Signs a user in, whatever the way in (password, social login): the login cookie (our JWT, SameSite=strict), the
 * user's language, their theme (a pick made signed out first: {@see THEME_GUEST}), `connected_on`.
 *
 * The caller checks first that the user may sign in: email validated, account active.
 *
 * @package Auth
 */
final class Session
{

    /** A theme picked signed out: its marker, so that a sign-in tells it from a cookie left by a signed-out user */
    public const string THEME_GUEST = 'theme_guest';

    /**
     * Sign the user in
     *
     * @param Request $request
     * @param Response $response
     * @param \Users\Entity $user
     * @param \PDO $db
     *
     * @return Response With the cookies
     *
     * @throws RuntimeException
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Range
     */
    public static function start(Request $request, Response $response, \Users\Entity $user, \PDO $db): Response
    {
        (new \Users\Mapper($db))->updateConnectedOn($user);

        $jwt = (new Jwt($request))->withUser($user);

        try {
            $cookie = new SetCookie(
                'token',
                (string) $jwt,
                time() + Settings::getInstance()->jwt->expiration,
                '/',
                '',
                Env::isProd(),
                true,
                'strict'
            );
            $response = $cookie->addToResponse($response);

            //--- The user's language, for this request and the next ones
            Locale::setLocale(Locale::parseHttpAcceptLanguage($user->getLanguage()));
            $response = Localization::setCookie($user->getLanguage())->addToResponse($response);

            //--- The theme: a pick made signed out (its marker) wins, saved into the profile (no flip at the sign-in);
            //--- else the profile's, picked in another browser, System (none) clearing a cookie left here
            $cookies = $request->getCookieParams();
            if (isset($cookies[self::THEME_GUEST])) {
                (new \Users\Mapper($db))->updateTheme($user->setTheme((string) ($cookies['theme'] ?? '')));
                $response = self::expire(self::THEME_GUEST)->addToResponse($response);
            } elseif ($user->getTheme() !== null) {
                $response = (new SetCookie(
                    'theme',
                    $user->getTheme(),
                    time() + Settings::getInstance()->jwt->expiration,
                    '/',
                    '',
                    Env::isProd(),
                    true,
                    'strict'
                ))->addToResponse($response);
            } else {
                $response = self::expire('theme')->addToResponse($response);
            }
        } catch (InvalidArgumentException $e) {
            throw new RuntimeException('Cannot set the cookie: ' . $e->getMessage());
        }

        return $response;
    }

    /**
     * Sign the user out: the login cookie cleared (the language one is kept)
     *
     * @param Response $response
     *
     * @return Response
     */
    public static function clear(Response $response): Response
    {
        return self::expire('token')->addToResponse($response);
    }

    /**
     * A cookie removed (expired)
     *
     * @param string $name
     *
     * @return SetCookie
     */
    public static function expire(string $name): SetCookie
    {
        return new SetCookie($name, 'deleted', 1, '/', '', Env::isProd(), true, 'strict');
    }

}
