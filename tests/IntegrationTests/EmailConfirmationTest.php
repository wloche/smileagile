<?php
/**
 * Class EmailConfirmationTest
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;
use Users\EmailConfirmation;
use Users\Entity;

/**
 * The email confirmation (Users\EmailConfirmation): a link per sending, single use, a week; Resend (a new link, one
 * every 5 minutes); the account workflow page: the form from the link, else the email sent and Resend
 *
 * @package Tests\IntegrationTests
 */
final class EmailConfirmationTest extends IntegrationTest
{
    private const string EMAIL = 'email-confirmation-test@example.com';

    private const string PASSWORD = 'c0nf1rm-me-pwd';

    /** The account, its email not confirmed (no link sent yet) */
    private Entity $user;

    /**
     * A new account each test: no link sent, its email not confirmed
     */
    #[Before]
    public function createAccount(): void
    {
        self::deleteAccount();
        $mapper = new \Users\Mapper(Env::getDb());
        $user = $mapper->save(new Entity(['email' => self::EMAIL, 'firstname' => 'Confirm', 'lastname' => 'Me', 'middlename' => '']));
        $user->computeHash(self::PASSWORD);
        $this->user = $mapper->updatePassword($user);
    }

    /**
     * Delete the account (its link with it)
     */
    #[AfterClass]
    public static function deleteAccount(): void
    {
        Env::getDb()->exec("DELETE FROM user WHERE email = '" . self::EMAIL . "'");
    }

    /**
     * The latest link only, once: an older one, another value, refused
     */
    #[Test]
    public function onlyTheLatestLinkConfirms(): void
    {
        $confirmation = new EmailConfirmation(Env::getDb());
        $old = $confirmation->issue($this->user->getId());
        $latest = $confirmation->issue($this->user->getId());

        $this->assertSame(404, self::confirm($old)->getStatusCode(), 'An older link');
        $this->assertSame(404, self::confirm($this->user->getUuid())->getStatusCode(), 'Not a link');
        $this->assertSame(404, self::confirm('')->getStatusCode(), 'No link');
        $this->assertFalse($this->isConfirmed());

        $this->assertSame(204, self::confirm($latest)->getStatusCode(), 'The latest link');
        $this->assertTrue($this->isConfirmed());
        $this->assertSame(404, self::confirm($latest)->getStatusCode(), 'Used once');
    }

    /**
     * A link a week old: refused, the page says it (Resend)
     */
    #[Test]
    public function aLinkExpiresAfterAWeek(): void
    {
        $token = (new EmailConfirmation(Env::getDb()))->issue($this->user->getId());
        Env::getDb()->exec('UPDATE email_confirmation SET sent_on = NOW() - INTERVAL ' . (EmailConfirmation::DAYS + 1) . ' DAY WHERE user_id = ' . $this->user->getId());

        $this->assertSame(404, self::confirm($token)->getStatusCode());
        $page = $this->page('?token=' . $token);
        $this->assertStringContainsString('id="confirmation-expired"', $page);
        $this->assertStringContainsString('id="button-resend"', $page);
        $this->assertStringNotContainsString('name="token"', $page, 'No form');
    }

    /**
     * A link sent before the tokens (the account's UUID): valid a week after the account's creation, while no token
     * was sent
     */
    #[Test]
    public function aLinkSentBeforeTheTokens(): void
    {
        $confirmation = new EmailConfirmation(Env::getDb());
        $this->assertTrue($confirmation->isLegacy($this->user));
        $this->assertStringContainsString('name="token" id="token" value="' . $this->user->getUuid() . '"', $this->page(''), 'Its form');

        Env::getDb()->exec('UPDATE user SET created_on = NOW() - INTERVAL ' . (EmailConfirmation::DAYS + 1) . ' DAY WHERE user_id = ' . $this->user->getId());
        $this->assertSame(404, self::confirm($this->user->getUuid())->getStatusCode(), 'A week later');

        Env::getDb()->exec('UPDATE user SET created_on = NOW() WHERE user_id = ' . $this->user->getId());
        $confirmation->issue($this->user->getId());
        $this->assertSame(404, self::confirm($this->user->getUuid())->getStatusCode(), 'A token sent since');
        $this->assertStringContainsString('id="confirmation-sent"', $this->page(''));
    }

    /**
     * A page loaded before the tokens: its `uuid` field, the old link's
     */
    #[Test]
    public function aPageLoadedBeforeTheTokens(): void
    {
        $response = self::client()->post('/api/users/email-validation', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD, 'uuid' => $this->user->getUuid()]]);

        $this->assertSame(204, $response->getStatusCode());
        $this->assertTrue($this->isConfirmed());
    }

    /**
     * The email sent (Resend), caught by the dev and CI stacks' Mailpit: its link confirms
     */
    #[Test]
    public function theEmailsLinkConfirms(): void
    {
        $mailpit = (string) getenv('MAILPIT_URL');
        if ($mailpit === '') {
            $this->markTestSkipped('No mail catcher (MAILPIT_URL, the dev and CI stacks)');
        }
        $inbox = new Client(['base_uri' => $mailpit, 'http_errors' => false]);
        $query = ['query' => ['query' => 'to:' . self::EMAIL]];
        $inbox->delete('/api/v1/search', $query);

        $this->assertSame(204, $this->resendFor($this->user->getUuid())->getStatusCode());

        $found = json_decode((string) $inbox->get('/api/v1/search', $query)->getBody(), true);
        $this->assertSame(1, $found['messages_count'] ?? null, 'One email caught');
        $email = json_decode((string) $inbox->get('/api/v1/message/' . $found['messages'][0]['ID'])->getBody(), true);
        $this->assertMatchesRegularExpression(
            '#/views/users/account-workflow/' . $this->user->getUuid() . '\?token=([0-9a-f]{64})#',
            $email['Text'],
            'Its link'
        );
        preg_match('#\?token=([0-9a-f]{64})#', $email['Text'], $link);

        $this->assertSame(204, self::confirm($link[1])->getStatusCode());
        $this->assertTrue($this->isConfirmed());
        $inbox->delete('/api/v1/search', $query);
    }

    /**
     * Resend: a new link (the previous one no longer valid), one every 5 minutes; the email confirmed, an unknown
     * account: refused
     */
    #[Test]
    public function resend(): void
    {
        $first = (new EmailConfirmation(Env::getDb()))->issue($this->user->getId());
        Env::getDb()->exec('UPDATE email_confirmation SET sent_on = NOW() - INTERVAL ' . EmailConfirmation::RESEND_DELAY . ' SECOND WHERE user_id = ' . $this->user->getId());

        $this->assertSame(204, $this->resendFor($this->user->getUuid())->getStatusCode());
        $this->assertSame(404, self::confirm($first)->getStatusCode(), 'The previous link');

        $again = $this->resendFor($this->user->getUuid());
        $this->assertSame(429, $again->getStatusCode(), 'Too soon');
        $this->assertGreaterThan(EmailConfirmation::RESEND_DELAY - 60, (int) $again->getHeaderLine('Retry-After'));

        $this->assertSame(404, $this->resendFor('not-an-account')->getStatusCode());

        Env::getDb()->exec('UPDATE user SET is_email_validated = 1 WHERE user_id = ' . $this->user->getId());
        $this->assertSame(409, $this->resendFor($this->user->getUuid())->getStatusCode(), 'Already confirmed');
    }

    /**
     * The page from the sign-in, the sign-up: the email sent (masked), Resend, no form; never in a shared cache.
     * From the link: the form, its token
     */
    #[Test]
    public function thePage(): void
    {
        $token = (new EmailConfirmation(Env::getDb()))->issue($this->user->getId());

        $response = self::client()->get('/views/users/account-workflow/' . $this->user->getUuid());
        $this->assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        $page = (string) $response->getBody();
        $this->assertStringContainsString('id="confirmation-sent"', $page);
        $this->assertStringContainsString('<strong>e***@example.com</strong>', $page, 'The email, masked');
        $this->assertStringNotContainsString(self::EMAIL, $page);
        $this->assertStringContainsString('id="button-resend" data-uuid="' . $this->user->getUuid() . '"', $page);
        $this->assertStringNotContainsString('name="token"', $page, 'No form');
        preg_match_all('#<span class="wait is-hidden" data-minutes="(\\d+)">([^<]*)</span>#', $page, $waits);
        $this->assertSame(range(1, intdiv(EmailConfirmation::RESEND_DELAY, 60)), array_map('intval', $waits[1]), "Resend's wait: a text per minute");
        $this->assertSame('A link was sent less than 5 minutes ago: ask again in 1 minute.', $waits[2][0]);
        $this->assertSame('A link was sent less than 5 minutes ago: ask again in 2 minutes.', $waits[2][1]);
        preg_match_all('#<span class="wait is-hidden" data-minutes="\\d+">([^<]*)</span>#', $this->page('?lang=fr'), $french);
        $this->assertSame('Un lien est parti il y a moins de 5 minutes : redemande dans 1 minute.', $french[1][0], 'French: the singular for 1, its number kept');
        $this->assertSame('Un lien est parti il y a moins de 5 minutes : redemande dans 2 minutes.', $french[1][1]);

        $page = $this->page('?token=' . $token);
        $this->assertStringContainsString('name="token" id="token" value="' . $token . '"', $page, 'The form, its token');
        $this->assertMatchesRegularExpression('#<span class="wait is-hidden" data-minutes="' . intdiv(\Users\SignInAttempts::WINDOW, 60) . '">Too many failed attempts: try again in \\d+ minutes\\.</span>#', $page, "The form: the sign-in's wait texts, up to the window");
        $this->assertStringNotContainsString('id="button-resend"', $page);
    }

    /**
     * The email confirmed with a link's token, the account's email and password
     *
     * @param string $token
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private static function confirm(string $token): \Psr\Http\Message\ResponseInterface
    {
        return self::client()->post('/api/users/email-validation', ['json' => ['email' => self::EMAIL, 'password' => self::PASSWORD, 'token' => $token]]);
    }

    /**
     * @param string $uuid
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private function resendFor(string $uuid): \Psr\Http\Message\ResponseInterface
    {
        return self::client()->post('/api/users/email-validation/resend', ['json' => ['uuid' => $uuid]]);
    }

    /**
     * The account workflow page, as a guest
     *
     * @param string $query
     *
     * @return string
     */
    private function page(string $query): string
    {
        $response = self::client()->get('/views/users/account-workflow/' . $this->user->getUuid() . $query);
        $this->assertSame(200, $response->getStatusCode());

        return (string) $response->getBody();
    }

    /**
     * @return bool Is the account's email confirmed?
     */
    private function isConfirmed(): bool
    {
        return (bool) (new \Users\Mapper(Env::getDb()))->getById($this->user->getId())->getIsEmailValidated();
    }

    /**
     * A guest's client: no cookie, the errors as responses
     *
     * @return Client
     */
    private static function client(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);
    }
}
