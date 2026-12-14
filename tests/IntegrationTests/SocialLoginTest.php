<?php
/**
 * Class SocialLoginTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use SocialLogin\Transaction;
use Tests\Core\IntegrationTest;

/**
 * Class SocialLoginTest
 *
 * The social login, the whole flow as a browser does it, with the DEV fake provider (`/dev/oidc`): to the provider,
 * sign in there, back to the callback with the transaction cookie.
 * - sign up: a new account, its email validated, waiting for an admin's activation; then sign in once active
 * - sign up with a Google Workspace account, or from an AI assistant's connection: active at once, unless a surge;
 *   the sign in page, connecting an AI assistant: how
 * - the administrators told once: a new account awaiting the activation, or activated at once
 * - an existing account: linked when the provider asserts the email, refused otherwise
 * - My Profile: link (and not someone else's provider account), unlink (not the last way to sign in)
 * - the transaction: cancelled, replayed, or with another state: refused
 *
 * Fixtures: the users with a `social-login-test-` email, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class SocialLoginTest extends IntegrationTest
{
    /** The administrators told about a new account */
    use NewAccountLogTrait;

    /** @var string Prefix of the fixtures' emails */
    private const EMAIL = 'social-login-test-';

    /** @var string An AI assistant's connection: the OAuth authorization, where the sign in goes back to */
    private const AUTHORIZATION = '/oauth/authorize?response_type=code&client_id=test&redirect_uri=https%3A%2F%2Fexample.com%2Fcb&state=s&code_challenge=c&code_challenge_method=S256';

    /**
     * The fake provider: dev only (a UAT or production build has none)
     */
    #[Before]
    public function devOnly(): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Dev only: the fake provider (/dev/oidc)');
        }
    }

    /**
     * Delete the fixtures (identities: on cascade)
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        $db->exec("DELETE r FROM role r JOIN user u USING (user_id) WHERE u.email LIKE '" . self::EMAIL . "%'");
        $db->exec("DELETE FROM user WHERE email LIKE '" . self::EMAIL . "%'");
    }

    /**
     * Sign up: a new account, its email validated (the provider asserts it), no password, inactive: the account
     * workflow page, not signed in. Once activated by an admin: signed in, back to back_uri (a page the site has)
     */
    #[Test]
    public function signUpThenSignIn(): void
    {
        $email = self::EMAIL . 'new@example.com';
        $size = self::logSize();
        $response = $this->flow(['email' => $email, 'given_name' => 'Amélie', 'family_name' => 'Test', 'sub' => 'new-1']);

        $user = self::user($email);
        $this->assertEquals(['(awaiting, google)'], self::newAccountNotices($size, $user['user_id']), 'The administrators told');
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/views/users/account-workflow/' . $user['uuid'], $response->getHeaderLine('Location'));
        $this->assertNull(self::cookie($response, 'token'), 'Not signed in');
        $this->assertEquals(['Amélie', 'Test', 1, 0, ''], [$user['firstname'], $user['lastname'], $user['is_email_validated'], $user['is_active'], $user['hash']]);
        $this->assertEquals('new-1', self::identities($user['user_id'])['dev']['subject']);

        //--- Activated: signed in, back to back_uri
        Env::getDb()->exec('UPDATE user SET is_active = 1 WHERE user_id = ' . $user['user_id']);
        $size = self::logSize();
        $response = $this->flow(['email' => $email, 'sub' => 'new-1'], '/views/users/auth/dev?back_uri=' . rawurlencode('/views/guest/faq?x=1'));
        $this->assertEquals([], self::newAccountNotices($size, $user['user_id']), 'Not again at a sign-in');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('content="0;url=/views/guest/faq?x=1"', (string) $response->getBody());
        $this->assertNotEmpty(self::cookie($response, 'token'), 'Signed in');
        $this->assertNotNull(self::user($email)['connected_on']);
        $this->assertNotNull(self::identities($user['user_id'])['dev']['last_used_on']);
    }

    /**
     * Signing in from the account workflow page (its navbar's Log in keeps it as back_uri): My teams, not back on the
     * workflow page; without a team, a welcome and the way to start. Signed in, the workflow page sends to My teams
     */
    #[Test]
    public function signInFromTheAccountWorkflow(): void
    {
        $email = self::EMAIL . 'workflow@example.com';
        $this->flow(['email' => $email, 'given_name' => 'Workflow', 'family_name' => 'Test', 'sub' => 'workflow-1']);
        $user = self::user($email);
        //--- Activated by an administrator, as a Scrum Master
        Env::getDb()->exec('UPDATE user SET is_active = 1 WHERE user_id = ' . $user['user_id']);
        Env::getDb()->prepare("INSERT INTO role (user_id, role) VALUES (:id, 'TEAMS.OWNER')")->execute(['id' => $user['user_id']]);
        $workflow = '/views/users/account-workflow/' . $user['uuid'];

        //--- The sign in page drops such a back_uri from its address (the password sign in reads it there), its buttons
        //--- don't carry it; an unknown page's too
        foreach ([$workflow, '/views/users/account-workfl'] as $backUri) {
            $response = self::guest()->get('/views/users/auth?back_uri=' . rawurlencode($backUri), ['allow_redirects' => false]);
            $this->assertEquals(302, $response->getStatusCode(), $backUri);
            $this->assertEquals('/views/users/auth', $response->getHeaderLine('Location'), $backUri);
        }
        $page = (string) self::guest()->get('/views/users/auth')->getBody();
        $this->assertStringContainsString('href="/views/users/auth/dev"', $page);

        //--- Signed in with it anyway (an old link): My teams
        $response = $this->flow(['email' => $email, 'sub' => 'workflow-1'], '/views/users/auth/dev?back_uri=' . rawurlencode($workflow));
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('content="0;url=/views/teams"', (string) $response->getBody());
        $token = self::cookie($response, 'token');
        $this->assertNotEmpty($token, 'Signed in');

        //--- No team yet: the welcome, the guide, the documentation
        $teams = (string) self::guest()->get('/views/teams', ['headers' => ['Cookie' => 'token=' . $token]])->getBody();
        $this->assertStringContainsString('Welcome to SmileAgile!', $teams);
        $this->assertStringContainsString('href="/views/guest/documentation/ScrumMaster-StepByStep#add-team"', $teams, 'The guide at its next step');
        //--- The guide's step: signed in, straight to the new team; signed out, no such button
        $step = '#<section class="box docs-section" id="add-team">.*?href="/views/teams/new".*?</section>#s';
        $guide = self::guest()->get('/views/guest/documentation/ScrumMaster-StepByStep', ['headers' => ['Cookie' => 'token=' . $token]]);
        $this->assertMatchesRegularExpression($step, (string) $guide->getBody(), 'Signed in: step 2 links to the new team');
        $this->assertStringContainsString('no-store', $guide->getHeaderLine('Cache-Control'), 'Signed in: not cached');
        $guide = self::guest()->get('/views/guest/documentation/ScrumMaster-StepByStep');
        $this->assertDoesNotMatchRegularExpression($step, (string) $guide->getBody(), 'Signed out: no button');
        $this->assertStringContainsString('Cookie', $guide->getHeaderLine('Vary'), 'Signed out: cached apart');
        $this->assertStringContainsString('href="/views/guest/documentation"', $teams);

        //--- The workflow page, its address an old one (a new uuid at the sign-in): signed in, My teams; signed out,
        //--- no longer valid
        $this->assertNotSame($user['uuid'], self::user($email)['uuid'], 'A new uuid at the sign-in');
        $response = self::guest()->get($workflow, ['headers' => ['Cookie' => 'token=' . $token], 'allow_redirects' => false]);
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/views/teams', $response->getHeaderLine('Location'));
        $this->assertEquals(200, self::guest()->get($workflow, ['allow_redirects' => false])->getStatusCode());
    }

    /**
     * Sign up with a Google Workspace account (the hosted domain is the email's): active at once, a Scrum Master,
     * awaiting an administrator's confirmation; signed in, My teams
     */
    #[Test]
    public function signUpWorkspaceAccount(): void
    {
        $email = self::EMAIL . 'workspace@acme.example';
        $size = self::logSize();
        $response = $this->flow(['email' => $email, 'given_name' => 'Work', 'family_name' => 'Space', 'sub' => 'workspace-1', 'hd' => 'acme.example']);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('content="0;url=/views/teams"', (string) $response->getBody());
        $this->assertNotEmpty(self::cookie($response, 'token'), 'Signed in');

        $user = self::user($email);
        $this->assertEquals([1, 1], [$user['is_email_validated'], $user['is_active']]);
        $this->assertNotNull($user['auto_activated_on']);
        $this->assertNull($user['confirmed_on']);
        $this->assertEquals([\Auth\Acl::ROLE_TEAMS_OWNER], (new \Roles\Mapper(Env::getDb()))->getByUserId($user['user_id'])->getRoles());
        $this->assertTrue((new \Users\Mapper(Env::getDb()))->getById($user['user_id'])->isAwaitingConfirmation());
        $this->assertEquals(['(auto-activated, google-workspace)'], self::newAccountNotices($size, $user['user_id']), 'The administrators told');
    }

    /**
     * Not a company's account: another hosted domain than the email's, a public domain: waiting for an administrator
     */
    #[Test]
    public function signUpNotWorkspaceAccount(): void
    {
        foreach (['other-domain@acme.example' => 'other.example', 'public@gmail.com' => 'gmail.com'] as $name => $hostedDomain) {
            $email = self::EMAIL . $name;
            $size = self::logSize();
            $response = $this->flow(['email' => $email, 'sub' => 'not-workspace-' . $name, 'hd' => $hostedDomain]);

            $user = self::user($email);
            $this->assertEquals('/views/users/account-workflow/' . $user['uuid'], $response->getHeaderLine('Location'), $name);
            $this->assertNull(self::cookie($response, 'token'), $name);
            $this->assertEquals([0, null], [$user['is_active'], $user['auto_activated_on']], $name);
            $this->assertEquals(['(awaiting, google)'], self::newAccountNotices($size, $user['user_id']), $name);
        }
    }

    /**
     * A surge of Workspace sign-ups (Users\Activation::MAX_PER_HOUR in the last hour): the next ones wait for an
     * administrator
     */
    #[Test]
    public function signUpWorkspaceAccountSurge(): void
    {
        self::duringASurge(function (): void {
            $email = self::EMAIL . 'surge-next@acme.example';
            $size = self::logSize();
            $response = $this->flow(['email' => $email, 'sub' => 'surge-next', 'hd' => 'acme.example']);

            $user = self::user($email);
            $this->assertEquals('/views/users/account-workflow/' . $user['uuid'], $response->getHeaderLine('Location'));
            $this->assertEquals([0, null], [$user['is_active'], $user['auto_activated_on']]);
            $this->assertEquals(['(awaiting, google-workspace, surge)'], self::newAccountNotices($size, $user['user_id']), 'The surge said');
        });
    }

    /**
     * Sign up from an AI assistant's connection (back to the OAuth authorization), any Google account: active at once,
     * a Scrum Master, awaiting an administrator's confirmation; signed in, back to the authorization
     */
    #[Test]
    public function signUpFromAnAiAssistant(): void
    {
        $email = self::EMAIL . 'assistant@gmail.com';
        $size = self::logSize();
        $response = $this->flow(['email' => $email, 'sub' => 'assistant-1'], '/views/users/auth/dev?back_uri=' . rawurlencode(self::AUTHORIZATION));

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('content="0;url=/oauth/authorize?', (string) $response->getBody(), 'Back to the authorization');
        $this->assertNotEmpty(self::cookie($response, 'token'), 'Signed in');

        $user = self::user($email);
        $this->assertEquals([1, 1], [$user['is_email_validated'], $user['is_active']]);
        $this->assertNotNull($user['auto_activated_on']);
        $this->assertNull($user['confirmed_on']);
        $this->assertEquals([\Auth\Acl::ROLE_TEAMS_OWNER], (new \Roles\Mapper(Env::getDb()))->getByUserId($user['user_id'])->getRoles());
        $this->assertEquals(['(auto-activated, google, ai-assistant)'], self::newAccountNotices($size, $user['user_id']), 'The administrators told');
    }

    /**
     * A surge of sign-ups: from an AI assistant's connection too, the next ones wait for an administrator
     */
    #[Test]
    public function signUpFromAnAiAssistantSurge(): void
    {
        self::duringASurge(function (): void {
            $email = self::EMAIL . 'surge-assistant@gmail.com';
            $size = self::logSize();
            $response = $this->flow(['email' => $email, 'sub' => 'surge-assistant'], '/views/users/auth/dev?back_uri=' . rawurlencode(self::AUTHORIZATION));

            $user = self::user($email);
            $this->assertEquals('/views/users/account-workflow/' . $user['uuid'], $response->getHeaderLine('Location'));
            $this->assertEquals([0, null], [$user['is_active'], $user['auto_activated_on']]);
            $this->assertEquals(['(awaiting, google, ai-assistant, surge)'], self::newAccountNotices($size, $user['user_id']), 'The surge said');
        });
    }

    /**
     * The sign in page, connecting an AI assistant (back to the OAuth authorization): how to sign up and use it at
     * once; not for another page
     */
    #[Test]
    public function signInPageForAnAiAssistant(): void
    {
        $page = (string) self::guest()->get('/views/users/auth?back_uri=' . rawurlencode(self::AUTHORIZATION))->getBody();
        $this->assertStringContainsString('id="ai-assistant-sign-in"', $page);
        $this->assertStringContainsString('Continue with Google: your account is active at once', $page);
        $this->assertStringContainsString('/views/users/auth/dev?back_uri=' . rawurlencode(self::AUTHORIZATION), $page, 'Its sign up goes back to it');

        foreach (['/views/users/auth', '/views/users/auth?back_uri=%2Fviews%2Fteams'] as $uri) {
            $this->assertStringNotContainsString('id="ai-assistant-sign-in"', (string) self::guest()->get($uri)->getBody(), $uri);
        }
    }

    /**
     * Sign up refused when the provider doesn't assert the email
     */
    #[Test]
    public function signUpUnverifiedEmail(): void
    {
        $email = self::EMAIL . 'unverified@example.com';
        $response = $this->flow(['email' => $email, 'email_verified' => '0']);

        $this->assertEquals('/views/users/auth?social_error=email_unverified&provider=dev', $response->getHeaderLine('Location'));
        $this->assertNull(self::user($email));
    }

    /**
     * An existing account with the email: linked when the provider asserts it (and the user emailed), then signed in
     */
    #[Test]
    public function existingAccountVerified(): void
    {
        $user = self::createUser('existing');
        $size = self::logSize();
        $response = $this->flow(['email' => $user['email'], 'sub' => 'existing-1']);
        $this->assertEquals([], self::newAccountNotices($size, $user['user_id']), 'Not a new account');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotEmpty(self::cookie($response, 'token'), 'Signed in');
        $this->assertEquals('existing-1', self::identities($user['user_id'])['dev']['subject']);
        $this->assertNotEmpty(self::user($user['email'])['hash'], 'The password is kept');
    }

    /**
     * An existing account with the email, not asserted by the provider: refused, the user links it from My Profile
     */
    #[Test]
    public function existingAccountUnverified(): void
    {
        $user = self::createUser('unverified-existing');
        $response = $this->flow(['email' => $user['email'], 'email_verified' => '0', 'sub' => 'attacker-1']);

        $this->assertEquals('/views/users/auth?social_error=account_exists&provider=dev', $response->getHeaderLine('Location'));
        $this->assertNull(self::cookie($response, 'token'));
        $this->assertEquals([], self::identities($user['user_id']));
    }

    /**
     * An existing account whose email wasn't validated yet: the provider validates it, still waiting for the activation:
     * the administrators told
     */
    #[Test]
    public function existingAccountNotValidated(): void
    {
        $user = self::createUser('not-validated', false);
        $size = self::logSize();
        $response = $this->flow(['email' => $user['email'], 'sub' => 'not-validated-1']);

        $this->assertEquals('/views/users/account-workflow/' . $user['uuid'], $response->getHeaderLine('Location'));
        $this->assertEquals([1, 0], [self::user($user['email'])['is_email_validated'], self::user($user['email'])['is_active']]);
        $this->assertEquals(['(awaiting, email)'], self::newAccountNotices($size, $user['user_id']), 'Now awaiting the activation: told');
    }

    /**
     * Cancelled at the provider, another state, a replayed callback: refused
     */
    #[Test]
    public function refusedFlows(): void
    {
        $email = self::EMAIL . 'refused@example.com';

        $cancelled = $this->flow(['email' => $email, 'action' => 'cancel']);
        $this->assertEquals('/views/users/auth?social_error=cancelled&provider=dev', $cancelled->getHeaderLine('Location'));

        //--- Cancelled after the transaction expired, or was replaced by another tab's: still cancelled, not failed
        $this->flow(['email' => $email, 'action' => 'cancel'], '/views/users/auth/dev', null, null, function (string $callback) use (&$cancelledLate) {
            $cancelledLate = self::guest()->get($callback);
        });
        $this->assertEquals('/views/users/auth?social_error=cancelled&provider=dev', $cancelledLate->getHeaderLine('Location'));

        $otherState = $this->flow(['email' => $email], '/views/users/auth/dev', null, static fn (string $url) => preg_replace('/state=[^&]+/', 'state=another', $url));
        $this->assertEquals('/views/users/auth?social_error=failed&provider=dev', $otherState->getHeaderLine('Location'));
        $this->assertNull(self::user($email));

        //--- Replayed: the transaction cookie is used once
        $replayed = null;
        $this->flow(['email' => $email], '/views/users/auth/dev', null, null, function (string $callback, string $cookie) use (&$replayed) {
            $replayed = [$callback, $cookie];
        });
        $first = self::guest()->get($replayed[0], ['headers' => ['Cookie' => Transaction::COOKIE . '=' . $replayed[1]]]);
        $this->assertEquals(Transaction::COOKIE . '=deleted', explode(';', $first->getHeaderLine('Set-Cookie'))[0], 'Cleared');
        $second = self::guest()->get($replayed[0]);
        $this->assertEquals('/views/users/auth?social_error=failed&provider=dev', $second->getHeaderLine('Location'));

        $this->assertEquals(404, self::guest()->get('/views/users/auth/unknown')->getStatusCode());

        //--- Google without its client ID and secret (as in DEV): refused, and an error logged
        $logFile = \Core\Logger::file();
        $size = is_file($logFile) ? filesize($logFile) : 0;
        $this->assertEquals(404, self::guest()->get('/views/users/auth/google')->getStatusCode());
        $this->assertEquals(404, self::guest()->get('/views/users/auth/google/callback?code=x&state=y')->getStatusCode());
        clearstatcache();
        $logged = (string) file_get_contents($logFile, false, null, $size);
        $this->assertEquals(2, substr_count($logged, 'ERROR: Social login: google sign in refused, not configured: GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET empty'), $logged);
    }

    /**
     * My Profile: link a provider's account (any email), not one linked to someone else; unlink it, but not the last
     * way to sign in
     */
    #[Test]
    public function linkAndUnlink(): void
    {
        $user = self::createUser('link');
        $other = self::createUser('link-other');
        $jwt = self::jwt($user);

        //--- Not logged in: the login page first
        $start = self::guest()->get('/views/users/auth/dev?mode=link');
        $this->assertEquals('/views/users/auth?back_uri=%2Fviews%2Fusers%2Fcurrent', $start->getHeaderLine('Location'));

        $linked = $this->flow(['email' => 'another-address@example.com', 'email_verified' => '0', 'sub' => 'link-1'], '/views/users/auth/dev?mode=link', $jwt);
        $this->assertStringContainsString('url=/views/users/current?social_linked=dev#connected-accounts', (string) $linked->getBody());
        $this->assertEquals(['link-1', 'another-address@example.com'], [self::identities($user['user_id'])['dev']['subject'], self::identities($user['user_id'])['dev']['email']]);

        //--- Linked to someone else already
        $elsewhere = $this->flow(['email' => $other['email'], 'sub' => 'link-1'], '/views/users/auth/dev?mode=link', self::jwt($other));
        $this->assertStringContainsString('social_error=linked_elsewhere', (string) $elsewhere->getBody());
        $this->assertEquals([], self::identities($other['user_id']));

        //--- My Profile shows it
        $profile = (string) self::guest()->get('/views/users/current', ['headers' => ['Cookie' => 'token=' . $jwt]])->getBody();
        $this->assertStringContainsString('data-provider="dev"', $profile);
        $this->assertStringContainsString('href="/views/guest/privacy#social-login"', $profile, 'What the providers share');

        //--- Unlink: with a password, fine; a second time, not linked
        $this->assertEquals(204, self::guest()->delete('/api/users/current/identities/dev', ['headers' => ['Cookie' => 'token=' . $jwt]])->getStatusCode());
        $this->assertEquals([], self::identities($user['user_id']));
        $this->assertEquals(404, self::guest()->delete('/api/users/current/identities/dev', ['headers' => ['Cookie' => 'token=' . $jwt]])->getStatusCode());

        //--- The last way to sign in: refused
        Env::getDb()->exec("UPDATE user SET hash = '' WHERE user_id = " . $user['user_id']);
        $this->flow(['email' => 'another-address@example.com', 'sub' => 'link-2'], '/views/users/auth/dev?mode=link', $jwt);
        $this->assertEquals(409, self::guest()->delete('/api/users/current/identities/dev', ['headers' => ['Cookie' => 'token=' . $jwt]])->getStatusCode());
        $this->assertArrayHasKey('dev', self::identities($user['user_id']));
    }

    /**
     * Run $test during a surge of sign-ups: Users\Activation::MAX_PER_HOUR accounts auto-activated in the last hour
     *
     * @param callable $test
     */
    private static function duringASurge(callable $test): void
    {
        $db = Env::getDb();
        try {
            for ($i = 0; $i < \Users\Activation::MAX_PER_HOUR; $i++) {
                $id = (new \Users\Mapper($db))->save(new \Users\Entity([
                    'email' => self::EMAIL . "surge-$i@acme.example", 'firstname' => 'Surge', 'lastname' => (string) $i,
                ]))->getId();
                $db->exec('UPDATE user SET is_email_validated = 1, is_active = 1, auto_activated_on = NOW() WHERE user_id = ' . (int) $id);
            }
            $test();
        } finally {
            //--- Not counted by the next tests' sign-ups; the next surge's accounts created again
            $db->exec("DELETE r FROM role r JOIN user u USING (user_id) WHERE u.email LIKE '" . self::EMAIL . "surge-%'");
            $db->exec("DELETE FROM user WHERE email LIKE '" . self::EMAIL . "surge-%'");
        }
    }

    /**
     * The flow: start, sign in at the fake provider, the callback with the transaction cookie
     *
     * @param array $identity At the provider: email, given_name, family_name, sub, email_verified (default 1), action
     * @param string $start
     * @param string|null $jwt The login cookie (link from My Profile)
     * @param callable|null $alterCallback Changes the callback URL
     * @param callable|null $instead Called with the callback URL and the cookie instead of calling it
     *
     * @return ResponseInterface|null The callback's response
     */
    private function flow(array $identity, string $start = '/views/users/auth/dev', ?string $jwt = null, ?callable $alterCallback = null, ?callable $instead = null): ?ResponseInterface
    {
        $http = self::guest();

        $response = $http->get($start, $jwt !== null ? ['headers' => ['Cookie' => 'token=' . $jwt]] : []);
        $this->assertEquals(302, $response->getStatusCode(), 'Start');
        $cookie = self::cookie($response, Transaction::COOKIE);
        $this->assertNotEmpty($cookie);
        parse_str((string) parse_url($response->getHeaderLine('Location'), PHP_URL_QUERY), $authorization);
        $this->assertEquals('S256', $authorization['code_challenge_method']);

        $response = $http->post('/dev/oidc/authorize', ['form_params' => $identity + [
            'client_id'      => $authorization['client_id'],
            'redirect_uri'   => $authorization['redirect_uri'],
            'state'          => $authorization['state'],
            'nonce'          => $authorization['nonce'],
            'code_challenge' => $authorization['code_challenge'],
            'email_verified' => '1',
            'action'         => 'signin',
        ]]);
        $this->assertEquals(302, $response->getStatusCode(), 'At the provider');

        $callback = $response->getHeaderLine('Location');
        if ($alterCallback !== null) {
            $callback = $alterCallback($callback);
        }
        if ($instead !== null) {
            $instead($callback, $cookie);
            return null;
        }

        $headers = ['Cookie' => Transaction::COOKIE . '=' . $cookie . ($jwt !== null ? '; token=' . $jwt : '')];

        return $http->get($callback, ['headers' => $headers]);
    }

    /**
     * A user with a password, active (or not validated, inactive), and the TEAMS.OWNER role
     *
     * @param string $name
     * @param bool $active
     *
     * @return array
     */
    private static function createUser(string $name, bool $active = true): array
    {
        $user = new \Users\Entity([
            'email'              => self::EMAIL . $name . '@example.com',
            'firstname'          => 'Social',
            'lastname'           => $name,
            'is_email_validated' => (int) $active,
            'is_active'          => (int) $active,
        ]);
        $user->computeHash('a password');
        $user = (new \Users\Mapper(Env::getDb()))->save($user);
        Env::getDb()->prepare("INSERT INTO role (user_id, role) VALUES (:id, 'TEAMS.OWNER')")->execute(['id' => $user->getId()]);

        return self::user($user->getEmail());
    }

    /**
     * The login cookie of a user
     *
     * @param array $user
     *
     * @return string
     */
    private static function jwt(array $user): string
    {
        $request = new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/');

        return (string) (new \Auth\Jwt($request))->withUser((new \Users\Mapper(Env::getDb()))->getById($user['user_id']));
    }

    /**
     * @param string $email
     *
     * @return array|null
     */
    private static function user(string $email): ?array
    {
        $stmt = Env::getDb()->prepare('SELECT * FROM user WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /**
     * @param int|string $userId
     *
     * @return array By provider
     */
    private static function identities(int|string $userId): array
    {
        return (new \SocialLogin\Mapper(Env::getDb()))->getByUserId((int) $userId);
    }

    /**
     * The value of a cookie set by the response, if any (not a deletion)
     *
     * @param ResponseInterface $response
     * @param string $name
     *
     * @return string|null
     */
    private static function cookie(ResponseInterface $response, string $name): ?string
    {
        foreach ($response->getHeader('Set-Cookie') as $header) {
            [$pair] = explode(';', $header);
            [$cookie, $value] = array_pad(explode('=', $pair, 2), 2, '');
            if ($cookie === $name && $value !== 'deleted') {
                return $value;
            }
        }

        return null;
    }

    /**
     * A client without cookies nor redirects: the cookies are sent explicitly
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);
    }

}
