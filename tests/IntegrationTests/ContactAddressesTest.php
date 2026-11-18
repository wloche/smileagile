<?php
/**
 * Class ContactAddressesTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Message\Transport\Mail;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class ContactAddressesTest
 *
 * The domain's addresses (received and answered through SES: aws-deployment.md, step 11), never a personal one:
 * - contact@: "Contact me" (the footer, the contact page, About), the terms, the privacy policy, the emails' footer
 * - support@: "Report an issue" (the footer, the FAQ, the contact page); the Reply-To of the app's emails, sent from
 *   no-reply@ (which receives nothing)
 *
 * @package Tests\IntegrationTests
 */
class ContactAddressesTest extends IntegrationTest
{

    /** @var string The feedback, the legal pages, the emails' footer */
    private const CONTACT = 'contact@smileagile.io';

    /** @var string The bug reports, the answers to the app's emails */
    private const SUPPORT = 'support@smileagile.io';

    /** @var string A personal address, f.e. the former contact */
    private const PERSONAL = '/[a-z0-9.+_-]+@(gmail|hotmail|outlook|yahoo|icloud)\.[a-z]+/i';

    /**
     * The settings
     */
    #[Test]
    public function settings(): void
    {
        $this->assertEquals(self::CONTACT, Env::getFeedbackEmail());
        $this->assertEquals(self::SUPPORT, Env::getSupportEmail());
        $this->assertEquals(self::CONTACT, Env::getAdminEmail());
    }

    /**
     * @return array [page, the addresses its links write to]
     */
    public static function pagesProvider(): array
    {
        return [
            'Home (the footer)' => ['/', [self::CONTACT, self::SUPPORT]],
            'Contact'           => ['/views/guest/contact', [self::CONTACT, self::SUPPORT]],
            'FAQ'               => ['/views/guest/faq', [self::SUPPORT]],
            'Privacy policy'    => ['/views/guest/privacy', [self::CONTACT]],
            'Terms'             => ['/views/guest/terms', [self::CONTACT]],
            'Privacy, French'   => ['/views/guest/privacy?lang=fr', [self::CONTACT]],
        ];
    }

    /**
     * The pages: their links to the domain's addresses, no personal address
     *
     * @param string $page
     * @param string[] $addresses
     */
    #[Test]
    #[DataProvider('pagesProvider')]
    public function pages(string $page, array $addresses): void
    {
        $response = (new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->get($page);
        $this->assertEquals(200, $response->getStatusCode(), $page);
        $body = (string) $response->getBody();

        foreach ($addresses as $address) {
            $this->assertStringContainsString('href="mailto:' . $address . '?subject=', $body, $address);
        }
        $this->assertDoesNotMatchRegularExpression(self::PERSONAL, $body, 'No personal address');
    }

    /**
     * An app's email: answered to support@, its footer to contact@, no personal address (built, not sent)
     */
    #[Test]
    public function email(): void
    {
        $mail = (new Mail())
            ->setToUSer(new \Users\Entity(['email' => 'ada@acme.example', 'firstname' => 'Ada', 'lastname' => 'Lovelace']))
            ->setSubject('SmileAgile: Account has been activated')
            ->setTemplate('emails/users.activated-account', ['login_link' => 'http://localhost:8080/views/users/auth'])
            ->compose();

        $this->assertEquals([self::SUPPORT], array_column(array_values($mail->getReplyToAddresses()), 0), 'Reply-To');
        $this->assertEquals([['ada@acme.example', 'Ada Lovelace']], $mail->getToAddresses());
        $this->assertStringContainsString('href="mailto:' . self::CONTACT . '?subject=', $mail->Body, 'The footer');
        $this->assertStringContainsString(self::CONTACT, $mail->AltBody, 'The text footer');
        $this->assertDoesNotMatchRegularExpression(self::PERSONAL, $mail->Body . $mail->AltBody, 'No personal address');
    }

}
