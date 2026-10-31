<?php
/**
 * Class ViewsController
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

use Core\Exception\NotFound as NotFoundException;
use Core\Locale;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Users\Entity as User;

/**
 * Class ViewsController
 *
 * Sign in, sign up, or link a provider's account (Google...) with OpenID Connect:
 * - `GET /views/users/auth/{provider}`: to the provider, with a transaction cookie ({@see Transaction});
 *   `?mode=link` from My Profile, `?back_uri=` where to go once signed in
 * - `GET|POST /views/users/auth/{provider}/callback`: back from the provider, the ID token validated ({@see OidcClient})
 *
 * Unlink: {@see ApiController}.
 *
 * Who signed in is the provider's subject (`sub`), never the email. The email only links an existing account when the
 * provider asserts it is verified, or signs up a new one. A new account waits for an admin's activation, as with a
 * password; linking a provider emails the user, so that an unexpected link doesn't go unnoticed.
 *
 * @package SocialLogin
 */
class ViewsController extends \Core\Controller\Views
{

    /** @var string[] The sign-in pages: never a back_uri (the only list: the sign in page drops such a back_uri) */
    public const SIGN_IN_PAGES = [
        '/views/users/auth',
        '/views/users/signup',
        '/views/users/account-workflow',
        '/views/users/forgotten-password',
        '/views/users/reset-password',
    ];

    /** @var string Where to go once signed in, without back_uri */
    public const LANDING = '/views/teams';
    /** @var string My Profile, the connected accounts */
    public const PROFILE = '/views/users/current';

    /**
     * GET /views/users/auth/{provider}: to the provider's sign in page
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Core\Exception\Env
     * @throws \Random\RandomException
     */
    public function start(Request $request, Response $response, array $args): Response
    {
        $provider = $this->provider($request, $args);
        $params = $request->getQueryParams();

        $userId = null;
        $mode = ($params['mode'] ?? '') === Transaction::MODE_LINK ? Transaction::MODE_LINK : Transaction::MODE_SIGNIN;
        if ($mode === Transaction::MODE_LINK) {
            //--- A navigation from My Profile: the SameSite=strict login cookie is sent
            $userId = \Auth\Jwt::loggedUserId($request);
            if ($userId !== null && !(new \Users\Mapper($this->getModule('db')))->isActive($userId)) {
                $userId = null;
            }
            if ($userId === null) {
                return $response->withHeader('Location', '/views/users/auth?back_uri=' . rawurlencode(self::PROFILE))->withStatus(302);
            }
        }

        $transaction = Transaction::start($provider->getName(), $mode, $userId, self::backUri($params['back_uri'] ?? null));
        $base = \Core\Request::baseUrl($request);
        $url = (new OidcClient($provider))->getAuthorizationUrl($base, self::redirectUri($base, $provider), $transaction);

        return $transaction->toCookie()->addToResponse($response)
            ->withHeader('Location', $url)
            ->withHeader('Cache-Control', 'no-store')
            ->withStatus(302);
    }

    /**
     * GET|POST /views/users/auth/{provider}/callback: back from the provider
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function callback(Request $request, Response $response, array $args): Response
    {
        $provider = $this->provider($request, $args);
        $response = Transaction::clearCookie()->addToResponse($response)->withHeader('Cache-Control', 'no-store');
        $params = $request->getMethod() === 'POST' ? (array) $request->getParsedBody() : $request->getQueryParams();

        $mode = Transaction::MODE_SIGNIN;
        try {
            try {
                $transaction = Transaction::fromRequest($request);
                $mode = $transaction->mode;
            } catch (Exception $e) {
                $transaction = $e;
            }

            //--- Cancelled at the provider: said so, even if the transaction expired or was replaced (another tab);
            // nobody signs in anyway
            if (isset($params['error'])) {
                $reason = $params['error'] === 'access_denied' ? Exception::CANCELLED : Exception::FAILED;
                throw new Exception($reason, 'Provider error: ' . substr((string) $params['error'], 0, 100));
            }

            if ($transaction instanceof Exception) {
                throw $transaction;
            }
            if ($transaction->provider !== $provider->getName() || !hash_equals($transaction->state, (string) ($params['state'] ?? ''))) {
                throw new Exception(Exception::FAILED, 'State not matching');
            }
            $code = $params['code'] ?? null;
            if (!is_string($code) || $code === '') {
                throw new Exception(Exception::FAILED, 'No code');
            }

            $base = \Core\Request::baseUrl($request);
            $claims = (new OidcClient($provider))->getClaims($code, self::redirectUri($base, $provider), $transaction);

            return $mode === Transaction::MODE_LINK
                ? $this->link($request, $response, $provider, $claims, (int) $transaction->userId)
                : $this->signIn($request, $response, $provider, $claims, $transaction->backUri);
        } catch (Exception $e) {
            $this->getModule('logger')->warning("Social login ({$provider->getName()}, $mode): {$e->getReason()}: {$e->getMessage()}");

            return $mode === Transaction::MODE_LINK
                ? self::bounce($response, self::PROFILE . '?social_error=' . $e->getReason() . '&provider=' . $provider->getName() . '#connected-accounts')
                : $response->withHeader('Location', '/views/users/auth?social_error=' . $e->getReason() . '&provider=' . $provider->getName())->withStatus(302);
        }
    }

    /**
     * Sign in, or up, with a provider's account
     *
     * @param Request $request
     * @param Response $response
     * @param Provider $provider
     * @param array $claims Validated
     * @param string|null $backUri
     *
     * @return Response
     *
     * @throws Exception
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    private function signIn(Request $request, Response $response, Provider $provider, array $claims, ?string $backUri): Response
    {
        $db = $this->getModule('db');
        $users = new \Users\Mapper($db);
        $mapper = new Mapper($db);
        $email = self::email($claims);

        $identity = $mapper->getByProviderSubject($provider->getName(), $claims['sub']);
        if ($identity !== null) {
            $user = $users->getById($identity['user_id']);
            $mapper->touch($identity['user_identity_id'], $email);
        } else {
            if ($email === null) {
                throw new Exception(Exception::EMAIL_MISSING, 'No email in the ID token');
            }
            $verified = $provider->isEmailVerified($claims);

            try {
                $user = $users->getByEmail($email);
            } catch (NotFoundException $e) {
                $user = null;
            }

            if ($user !== null) {
                //--- An existing account: only when the provider asserts the email, else the user proves it (password)
                if (!$verified) {
                    throw new Exception(Exception::ACCOUNT_EXISTS, "User #{$user->getId()}: email not verified by the provider");
                }
                $this->createIdentity($user, $provider, $claims['sub'], $email);
                if (!$user->getIsEmailValidated()) {
                    //--- Its email validated by the provider: a password sign-up now awaiting the activation
                    $users->setIsEmailValidated($user, true);
                    $user = $users->getById($user->getId());
                    (new \Users\NewAccountNotice($db, $this->getModule('logger')))
                        ->send($request, $user, \Core\Message\NewAccount::KIND_AWAITING, \Core\Message\NewAccount::METHOD_EMAIL);
                }
                $this->notifyLinked($request, $user, $provider);
            } else {
                if (!$verified) {
                    throw new Exception(Exception::EMAIL_UNVERIFIED, 'Sign up refused: email not verified by the provider');
                }
                $user = $this->signUp($claims, $email);
                $this->createIdentity($user, $provider, $claims['sub'], $email);
                $this->getModule('logger')->info("User #{$user->getId()} signed up with {$provider->getName()}");

                //--- A Google Workspace account, or from an AI assistant's connection: active at once, unless a surge
                //--- of sign-ups (Users\Activation)
                $activation = new \Users\Activation($db);
                $workspace = \Users\Activation::isWorkspaceAccount($claims, $email);
                $assistant = \Users\Activation::isAiAssistantSignUp($backUri);
                $surge = false;
                if ($workspace || $assistant) {
                    $surge = $activation->isSurging();
                    if ($surge) {
                        $this->getModule('logger')->warning("User #{$user->getId()}: not auto-activated, too many auto-activations in the last hour");
                    } else {
                        $user = $activation->autoActivate($user);
                        $why = $workspace ? "hosted domain {$claims['hd']}" : "an AI assistant's connection";
                        $this->getModule('logger')->info("User #{$user->getId()} auto-activated ($why)");
                    }
                }

                //--- The administrators told: to activate it, or activated at once (to confirm)
                (new \Users\NewAccountNotice($db, $this->getModule('logger')))->send(
                    $request,
                    $user,
                    $user->getAutoActivatedOn() !== null ? \Core\Message\NewAccount::KIND_AUTO_ACTIVATED : \Core\Message\NewAccount::KIND_AWAITING,
                    $workspace ? \Core\Message\NewAccount::METHOD_WORKSPACE : \Core\Message\NewAccount::METHOD_GOOGLE,
                    $surge,
                    $assistant
                );
            }
        }

        //--- Not active yet: an administrator activates the account (all but the auto-activated ones), as with a password
        if (!$user->getIsEmailValidated() || !$user->getIsActive()) {
            return $response->withHeader('Location', '/views/users/account-workflow/' . $user->getUuid())->withStatus(302);
        }

        $response = \Auth\Session::start($request, $response, $user, $db);
        $this->getModule('logger')->info("User #{$user->getId()} signed in with {$provider->getName()}");

        return self::bounce($response, $backUri ?? self::LANDING);
    }

    /**
     * Link a provider's account to the logged in user (My Profile)
     *
     * @param Request $request
     * @param Response $response
     * @param Provider $provider
     * @param array $claims Validated
     * @param int $userId
     *
     * @return Response
     *
     * @throws Exception
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    private function link(Request $request, Response $response, Provider $provider, array $claims, int $userId): Response
    {
        $db = $this->getModule('db');
        $identity = (new Mapper($db))->getByProviderSubject($provider->getName(), $claims['sub']);

        if ($identity === null) {
            $user = (new \Users\Mapper($db))->getById($userId);
            $this->createIdentity($user, $provider, $claims['sub'], self::email($claims));
            $this->notifyLinked($request, $user, $provider);
        } elseif ($identity['user_id'] !== $userId) {
            throw new Exception(Exception::LINKED_ELSEWHERE, "Linked to user #{$identity['user_id']}, not #$userId");
        }

        return self::bounce($response, self::PROFILE . '?social_linked=' . $provider->getName() . '#connected-accounts');
    }

    /**
     * A new account, from the ID token: its email validated by the provider, waiting for an admin's activation, no
     * password (Forgotten password sets one)
     *
     * @param array $claims
     * @param string $email
     *
     * @return User
     *
     * @throws \Core\Exception\Runtime
     */
    private function signUp(array $claims, string $email): User
    {
        $firstname = trim((string) ($claims['given_name'] ?? ''));
        $lastname = trim((string) ($claims['family_name'] ?? ''));
        if ($firstname === '' && $lastname === '') {
            $names = preg_split('/\s+/', trim((string) ($claims['name'] ?? '')), 2);
            $firstname = $names[0] !== '' ? $names[0] : strstr($email, '@', true);
            $lastname = $names[1] ?? '';
        }

        $user = new User([
            'email'              => $email,
            'firstname'          => mb_substr($firstname, 0, 255),
            'lastname'           => mb_substr($lastname, 0, 255),
            'language'           => Locale::getHtmlLocale(),
            'is_email_validated' => 1,
            'is_active'          => 0,
            'hash'               => '',
        ]);

        return (new \Users\Mapper($this->getModule('db')))->save($user);
    }

    /**
     * Link, unless the user has another account of this provider linked already
     *
     * @param User $user
     * @param Provider $provider
     * @param string $subject
     * @param string|null $email
     *
     * @throws Exception
     */
    private function createIdentity(User $user, Provider $provider, string $subject, ?string $email): void
    {
        $mapper = new Mapper($this->getModule('db'));
        if (isset($mapper->getByUserId($user->getId())[$provider->getName()])) {
            throw new Exception(Exception::ALREADY_LINKED, "User #{$user->getId()} has another {$provider->getName()} account linked");
        }

        try {
            $mapper->create($user->getId(), $provider->getName(), $subject, $email);
        } catch (\PDOException $e) {
            //--- Linked meanwhile (a double click)
            throw new Exception(Exception::FAILED, 'Cannot link: ' . $e->getMessage(), $e);
        }
        $this->getModule('logger')->info("User #{$user->getId()} linked {$provider->getName()}");
    }

    /**
     * Tell the user a provider was linked: if it wasn't them, they know
     *
     * @param Request $request
     * @param User $user
     * @param Provider $provider
     */
    private function notifyLinked(Request $request, User $user, Provider $provider): void
    {
        try {
            (new \Core\Message\IdentityLinked($request, \Core\Message\IdentityLinked::TRANSPORT_EMAIL))
                ->setProvider($provider->getLabel())
                ->setToUSer($user)
                ->send();
        } catch (\Core\Exception\Runtime $e) {
            trigger_error(__METHOD__ . "(user #{$user->getId()}): " . $e->getMessage(), E_USER_WARNING);
        }
    }

    /**
     * The configured provider of the route, else 404
     *
     * A known provider missing its settings (f.e. Google without its client ID or secret): the sign in is refused, and
     * an error logged, so that the misconfiguration doesn't go unnoticed.
     *
     * @param Request $request
     * @param array $args
     *
     * @return Provider
     */
    private function provider(Request $request, array $args): Provider
    {
        $name = (string) ($args['provider'] ?? '');
        $provider = Providers::get($name);
        if ($provider !== null) {
            return $provider;
        }

        $missing = Providers::known($name)?->getMissingSettings() ?? [];
        if ($missing) {
            $this->getModule('logger')->error("Social login: $name sign in refused, not configured: " . implode(', ', $missing) . ' empty (see aws-deployment.md, section 9)');
        }

        throw new HttpNotFoundException($request);
    }

    /**
     * The callback, as registered at the provider
     *
     * @param string $base
     * @param Provider $provider
     *
     * @return string
     */
    private static function redirectUri(string $base, Provider $provider): string
    {
        return $base . '/views/users/auth/' . $provider->getName() . '/callback';
    }

    /**
     * The email of the claims, if any
     *
     * @param array $claims
     *
     * @return string|null
     */
    private static function email(array $claims): ?string
    {
        $email = trim((string) ($claims['email'] ?? ''));

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * back_uri, only a path on this site (no open redirect), not a sign-in page (SIGN_IN_PAGES), and a page the site
     * has (its route found, as a GET): once signed in, the user lands on My teams rather than back on a sign-in page
     * (f.e. the account workflow's "Your account is already active") or on an error. A page answering 404 by itself
     * (f.e. a deleted team's) can't be told without running it: it stays
     *
     * @param mixed $backUri
     *
     * @return string|null
     */
    public static function backUri(mixed $backUri): ?string
    {
        if (!is_string($backUri) || !str_starts_with($backUri, '/') || str_starts_with($backUri, '//')
            || str_contains($backUri, '\\') || preg_match('/[\x00-\x1F\x7F]/', $backUri) || strlen($backUri) > 2000) {
            return null;
        }
        foreach (self::SIGN_IN_PAGES as $page) {
            if ($backUri === $page || str_starts_with($backUri, $page . '/') || str_starts_with($backUri, $page . '?')) {
                return null;
            }
        }

        //--- A page the site has: the router finds its route (as Slim does, the path decoded)
        $path = (string) parse_url($backUri, PHP_URL_PATH);
        $routing = \Core\App::getInstance()->getRouteResolver()->computeRoutingResults(rawurldecode($path), 'GET');
        if ($routing->getRouteStatus() !== \Slim\Routing\RoutingResults::FOUND) {
            return null;
        }

        return $backUri;
    }

}
