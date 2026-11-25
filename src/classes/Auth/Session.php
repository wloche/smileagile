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
 * user's language, their theme (if they picked one), `connected_on`.
 *
 * The caller checks first that the user may sign in: email validated, account active.
 *
 * @package Auth
 */
final class Session
{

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

            //--- The theme kept in their profile, picked in another browser; none: this browser's, if any
            if ($user->getTheme() !== null) {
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
        return (new SetCookie('token', 'deleted', 1, '/', '', Env::isProd(), true, 'strict'))->addToResponse($response);
    }

}
