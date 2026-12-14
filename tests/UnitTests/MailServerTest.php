<?php
/**
 * Class MailServerTest
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Settings;
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * The emails' server (Core\Settings::setMailServer()): Amazon SES, logged in; with SMTP_HOST (the dev, CI and UAT
 * stacks), their mail catcher, without a login nor TLS
 *
 * @package Tests\UnitTests
 */
final class MailServerTest extends UnitTest
{
    /** @var array<string, mixed> The server's variables, restored after each test */
    private array $server;

    /** @var string|false The container's SMTP_HOST, restored after each test */
    private string|false $env;

    #[Before]
    public function keepServer(): void
    {
        $this->server = $_SERVER;
        $this->env = getenv('SMTP_HOST');
        putenv('SMTP_HOST');
        unset($_SERVER['SMTP_HOST'], $_SERVER['SMTP_PORT']);
    }

    #[After]
    public function restoreServer(): void
    {
        $_SERVER = $this->server;
        putenv($this->env === false ? 'SMTP_HOST' : 'SMTP_HOST=' . $this->env);
    }

    /**
     * No SMTP_HOST (production): SES, port 587, logged in, STARTTLS
     */
    #[Test]
    public function sesWithoutAMailCatcher(): void
    {
        $_SERVER['SMTP_USERNAME'] = 'ses-user';
        $_SERVER['SMTP_PASSWORD'] = 'ses-password';
        $mail = new PHPMailer(true);
        Settings::setMailServer($mail);

        $this->assertFalse(Settings::hasMailCatcher());
        $this->assertSame('email-smtp.us-east-1.amazonaws.com', $mail->Host);
        $this->assertSame(587, $mail->Port);
        $this->assertTrue($mail->SMTPAuth);
        $this->assertSame('ses-user', $mail->Username);
        $this->assertSame(PHPMailer::ENCRYPTION_STARTTLS, $mail->SMTPSecure);
        $this->assertSame('no-reply@smileagile.io', $mail->From);
    }

    /**
     * SMTP_HOST, from the server or the container's environment: its catcher, no login, no TLS, the same sender
     */
    #[Test]
    public function theMailCatcherWithSmtpHost(): void
    {
        $_SERVER['SMTP_HOST'] = 'smileagile-mail-test';
        $_SERVER['SMTP_PORT'] = '2525';
        $mail = new PHPMailer(true);
        Settings::setMailServer($mail);

        $this->assertTrue(Settings::hasMailCatcher());
        $this->assertSame('smileagile-mail-test', $mail->Host);
        $this->assertSame(2525, $mail->Port);
        $this->assertFalse($mail->SMTPAuth);
        $this->assertSame('', $mail->SMTPSecure);
        $this->assertFalse($mail->SMTPAutoTLS);
        $this->assertSame('no-reply@smileagile.io', $mail->From);

        //--- The container's environment (Apache's mod_php), its port by default
        unset($_SERVER['SMTP_HOST'], $_SERVER['SMTP_PORT']);
        putenv('SMTP_HOST=smileagile-mail-env');
        $mail = new PHPMailer(true);
        Settings::setMailServer($mail);
        $this->assertSame('smileagile-mail-env', $mail->Host);
        $this->assertSame(1025, $mail->Port);
    }
}
