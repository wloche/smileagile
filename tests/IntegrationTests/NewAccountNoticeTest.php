<?php
/**
 * Class NewAccountNoticeTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Locale;
use Core\Message\NewAccount;
use Core\Message\Transport\Mail;
use GuzzleHttp\Psr7\ServerRequest;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;
use Users\NewAccountNotice;

/**
 * Class NewAccountNoticeTest
 *
 * The users' administrators told about a new account (Users\NewAccountNotice, Core\Message\NewAccount); when they are
 * told: SocialLoginTest, UserTest.
 * - the recipients: the active USERS.ADMIN, not an inactive one, not another role
 * - the email: who, how, when, the link to the user's page; the kind (awaiting, activated at once), the surge; in the
 *   recipient's language; nothing secret
 * - never blocking: a failed send, no administrator: logged
 *
 * Fixtures: the users with a `new-account-notice-test-` email, deleted before and after.
 *
 * @package Tests\IntegrationTests
 */
class NewAccountNoticeTest extends IntegrationTest
{

    /** @var string Prefix of the fixtures' emails */
    private const EMAIL = 'new-account-notice-test-';

    /**
     * Delete the fixtures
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
     * The active users' administrators; not an inactive one, not a Scrum Master
     */
    #[Test]
    public function recipients(): void
    {
        $inactive = self::createUser('inactive-admin', false, \Auth\Acl::ROLE_USERS_ADMIN);
        $owner = self::createUser('owner', true, \Auth\Acl::ROLE_TEAMS_OWNER);

        $ids = array_map(fn (\Users\Entity $user) => $user->getId(), self::notice()->getRecipients());
        $this->assertContains(1, $ids, 'The first administrator');
        $this->assertNotContains($inactive->getId(), $ids);
        $this->assertNotContains($owner->getId(), $ids);

        $stmt = Env::getDb()->query("SELECT u.user_id FROM user u JOIN role r USING (user_id) WHERE r.role = 'USERS.ADMIN' AND u.is_active = 1");
        $this->assertEqualsCanonicalizing(array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN)), $ids);
    }

    /**
     * @return array [kind, method, surge, language, expected in the subject and the bodies, not expected, from an AI
     *               assistant's connection]
     */
    public static function emailsProvider(): array
    {
        return [
            'Awaiting, a password sign-up' => [NewAccount::KIND_AWAITING, NewAccount::METHOD_EMAIL, false, 'en_US',
                ['a new account awaits your activation', 'an email and a password', "a company's domain", 'Activate the account', 'Make sure it\'s a real person'],
                ['activated at once', 'many accounts were activated']],
            'Awaiting, the surge' => [NewAccount::KIND_AWAITING, NewAccount::METHOD_WORKSPACE, true, 'en_US',
                ['a new account awaits your activation', "a company's Google Workspace account", 'many accounts were activated in the last hour'],
                ['Confirm the account']],
            'Activated at once' => [NewAccount::KIND_AUTO_ACTIVATED, NewAccount::METHOD_WORKSPACE, false, 'en_US',
                ['a new account was activated at once', 'with 3 teams at most until you confirm it', 'Confirm the account'],
                ['Activate the account', 'many accounts were activated']],
            'Activated at once, in French' => [NewAccount::KIND_AUTO_ACTIVATED, NewAccount::METHOD_WORKSPACE, false, 'fr_FR',
                ['un nouveau compte a été activé immédiatement', 'avec 3 équipes au plus', 'Confirmer le compte', 'Courriel :'],
                ['Confirm the account']],
            'Awaiting, Google, in French' => [NewAccount::KIND_AWAITING, NewAccount::METHOD_GOOGLE, false, 'fr_FR',
                ['un nouveau compte attend ton activation', 'un compte Google', 'Activer le compte'],
                ['Activate the account', 'assistant IA']],
            'Activated at once, an AI assistant' => [NewAccount::KIND_AUTO_ACTIVATED, NewAccount::METHOD_GOOGLE, false, 'en_US',
                ['a new account was activated at once', "a Google account, from an AI assistant's connection",
                    "Signed up from an AI assistant's connection: it's active already", 'with 3 teams at most until you confirm it'],
                ["A company's Google account", 'Activate the account'], true],
            'Awaiting, the surge, an AI assistant' => [NewAccount::KIND_AWAITING, NewAccount::METHOD_GOOGLE, true, 'en_US',
                ['a new account awaits your activation', "Signed up from an AI assistant's connection, not activated at once"],
                ["A company's Google Workspace account, not activated"], true],
            'Activated at once, an AI assistant, in French' => [NewAccount::KIND_AUTO_ACTIVATED, NewAccount::METHOD_GOOGLE, false, 'fr_FR',
                ["un compte Google, depuis la connexion d'un assistant IA", "Inscrit depuis la connexion d'un assistant IA : il est déjà actif"],
                ['Signed up from', "Un compte Google d'entreprise"], true],
        ];
    }

    /**
     * The email: its subject, its HTML and text bodies, in the recipient's language
     *
     * @param string $kind
     * @param string $method
     * @param bool $surge
     * @param string $language
     * @param string[] $expected
     * @param string[] $notExpected
     * @param bool $assistant
     */
    #[Test]
    #[DataProvider('emailsProvider')]
    public function email(string $kind, string $method, bool $surge, string $language, array $expected, array $notExpected, bool $assistant = false): void
    {
        $account = self::createUser('email-' . md5($kind . $method . $language), false, null, 'Ada <b>Lovelace</b>');
        $message = new class(new ServerRequest('GET', 'http://localhost:8080/views/users/auth/dev/callback'), NewAccount::TRANSPORT_EMAIL) extends NewAccount {
            public function subject(): string { return $this->getSubject(); }
            public function context(): array { return $this->getContext(); }
        };
        $message->setAccount($account, $kind, $method, $surge, $assistant);

        $current = Locale::getLocale();
        Locale::setLocale(Locale::parseHttpAcceptLanguage($language));
        try {
            $subject = $message->subject();
            $context = $message->context();
            $html = Mail::render('emails/users.new-account', Mail::HTML_BODY, $context);
            $text = Mail::render('emails/users.new-account', Mail::TXT_BODY, $context);
            $date = Locale::longDate(date('Y-m-d'));
        } finally {
            Locale::setLocale(Locale::parseHttpAcceptLanguage($current));
        }

        $all = $subject . "\n" . $html . "\n" . $text;
        foreach ($expected as $string) {
            $this->assertStringContainsString(htmlspecialchars($string, ENT_QUOTES), str_replace("'", '&#039;', $all), $string);
        }
        foreach ($notExpected as $string) {
            $this->assertStringNotContainsString($string, $all, $string);
        }

        //--- Who, when, where: the user's page; the name as text
        $this->assertStringContainsString('http://localhost:8080/views/users/' . $account->getId(), $html);
        $this->assertStringContainsString('http://localhost:8080/views/users/' . $account->getId(), $text);
        $this->assertStringContainsString($account->getEmail(), $html);
        $this->assertStringContainsString('Ada &lt;b&gt;Lovelace&lt;/b&gt;', $html, 'Escaped');
        $this->assertStringContainsString($date, $text, 'In the language');
        $this->assertStringNotContainsString('<b>Lovelace', $html);

        //--- Nothing secret
        foreach ([$account->getUuid(), 'password-hash'] as $secret) {
            $this->assertStringNotContainsString($secret, $all);
        }
    }

    /**
     * Never blocking the sign-up: a failed send (a mail server that refuses the connection), no administrator: logged,
     * nothing thrown
     */
    #[Test]
    public function neverBlocking(): void
    {
        $account = self::createUser('never-blocking', false);
        $handler = new TestHandler();
        //--- One connection: the notice sees the transaction below
        $db = Env::getDb();
        $notice = new NewAccountNotice($db, new Logger('test', [$handler]));
        $request = new ServerRequest('GET', 'http://localhost:8080/');

        //--- The send fails (a closed port, not the stack's mail catcher): each administrator's failure logged (the
        // transport's own warning muted)
        $server = $_SERVER;
        $_SERVER['SMTP_HOST'] = '127.0.0.1';
        $_SERVER['SMTP_PORT'] = '1';
        set_error_handler(static fn () => true, E_USER_WARNING);
        try {
            $sent = $notice->send($request, $account, NewAccount::KIND_AWAITING, NewAccount::METHOD_EMAIL);
        } finally {
            restore_error_handler();
            $_SERVER = $server;
        }
        $this->assertEquals(0, $sent);
        $this->assertTrue($handler->hasWarningThatContains("User #{$account->getId()}: new account (awaiting, email), the email to administrator #1 failed"));
        $this->assertTrue($handler->hasInfoThatContains("User #{$account->getId()}: new account (awaiting, email), 0 of "));

        //--- No administrator (all deactivated, then rolled back)
        $db->beginTransaction();
        try {
            $db->exec("UPDATE user u JOIN role r USING (user_id) SET u.is_active = 0 WHERE r.role = 'USERS.ADMIN'");
            $this->assertEquals(0, $notice->send($request, $account, NewAccount::KIND_AUTO_ACTIVATED, NewAccount::METHOD_WORKSPACE));
        } finally {
            $db->rollBack();
        }
        $this->assertTrue($handler->hasWarningThatContains("User #{$account->getId()}: new account (auto-activated, google-workspace), no administrator to email"));
    }

    /**
     * @return NewAccountNotice
     */
    private static function notice(): NewAccountNotice
    {
        return new NewAccountNotice(Env::getDb(), new Logger('test', [new TestHandler()]));
    }

    /**
     * A user (its email validated), with a role or none
     *
     * @param string $name
     * @param bool $active
     * @param string|null $role
     * @param string $firstname
     *
     * @return \Users\Entity
     */
    private static function createUser(string $name, bool $active, ?string $role = null, string $firstname = 'Notice'): \Users\Entity
    {
        $db = Env::getDb();
        $user = (new \Users\Mapper($db))->save(new \Users\Entity([
            'email'              => self::EMAIL . $name . '@acme.example',
            'firstname'          => $firstname,
            'lastname'           => $name,
            'is_email_validated' => 1,
            'is_active'          => (int) $active,
            'hash'               => 'password-hash',
        ]));
        if ($role !== null) {
            $db->prepare('INSERT INTO role (user_id, role) VALUES (?, ?)')->execute([$user->getId(), $role]);
        }

        return (new \Users\Mapper($db))->getById($user->getId());
    }

}
