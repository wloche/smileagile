<?php
/**
 * Class MessageTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Fig\Http\Message\StatusCodeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class MessageTest
 *
 * The administrators' messages (/api/messages): created, read, updated, deleted; a subject and a body mandatory, texts.
 * Never sent here (the emails)
 *
 * @package Tests\IntegrationTests
 */
class MessageTest extends IntegrationTest
{

    /** @var int User Id to be used for the tests: an administrator */
    protected $_userId = 1;

    /** @var string The test message's subject */
    private const SUBJECT = 'UnitTest message';

    /**
     * Test POST /api/messages
     *
     * @return array The message
     */
    #[Test]
    public function postMessage(): array
    {
        $response = $this->getHttp()->post('/api/messages', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => ['roles' => 'ADMIN', 'subject' => self::SUBJECT, 'body' => 'Its body'],
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $message = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsInt($message['message_id']);
        $this->assertGreaterThan(0, $message['message_id']);
        $this->assertSame(self::SUBJECT, $message['subject']);
        $this->assertSame($this->_userId, $message['owner_id']);

        return $message;
    }

    /**
     * Messages without a subject or a body, or not texts: refused as invalid
     *
     * @return array
     */
    public static function invalidMessagesProvider(): array
    {
        return [
            'no subject'      => [['body' => 'Its body']],
            'no body'         => [['subject' => self::SUBJECT]],
            'an empty body'   => [['subject' => self::SUBJECT, 'body' => ' ']],
            'a list subject'  => [['subject' => ['UnitTest'], 'body' => 'Its body']],
            'a number roles'  => [['roles' => 42, 'subject' => self::SUBJECT, 'body' => 'Its body']],
        ];
    }

    /**
     * Test POST /api/messages, invalid
     *
     * @param array $body The request's body (from invalidMessagesProvider())
     */
    #[Test]
    #[DataProvider('invalidMessagesProvider')]
    public function postInvalidMessage(array $body): void
    {
        $response = $this->getHttp()->post('/api/messages', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'json' => $body,
        ]);
        $this->assertEquals(416, $response->getStatusCode());
    }

    /**
     * Test POST /api/messages, a JSON body not an object (a text): refused (400, \Core\Request::getParsedObject())
     */
    #[Test]
    public function postMessageNotAnObject(): void
    {
        $response = $this->getHttp()->post('/api/messages', [
            'headers' => ['Content-Type' => 'application/json'],
            'http_errors' => false,
            'body' => '"A text, not an object"',
        ]);
        $this->assertEquals(StatusCodeInterface::STATUS_BAD_REQUEST, $response->getStatusCode());
    }

    /**
     * Test GET /api/messages/{id}
     *
     * @param array $message
     */
    #[Test]
    #[Depends('postMessage')]
    public function getMessage(array $message): void
    {
        $response = $this->getHttp()->get("/api/messages/{$message['message_id']}");
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $this->assertSame($message, json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Test PUT /api/messages/{id}: updated; without a body, refused
     *
     * @param array $message
     */
    #[Test]
    #[Depends('postMessage')]
    public function putMessage(array $message): void
    {
        $uri = "/api/messages/{$message['message_id']}";
        $put = fn (array $body) => $this->getHttp()->put($uri, [
            'headers' => ['Content-Type' => 'application/json'], 'http_errors' => false, 'json' => $body,
        ]);

        $response = $put(['subject' => self::SUBJECT . ' (updated)', 'body' => 'Its new body'] + $message);
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $updated = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(self::SUBJECT . ' (updated)', $updated['subject']);
        $this->assertSame('Its new body', $updated['body']);

        $this->assertEquals(416, $put(['body' => null] + $message)->getStatusCode());
    }

    /**
     * Test DELETE /api/messages/{id}
     *
     * @param array $message
     */
    #[Test]
    #[Depends('postMessage')]
    public function deleteMessage(array $message): void
    {
        $response = $this->getHttp()->delete("/api/messages/{$message['message_id']}");
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());

        $response = $this->getHttp()->get("/api/messages/{$message['message_id']}", ['http_errors' => false]);
        $this->assertEquals(StatusCodeInterface::STATUS_NOT_FOUND, $response->getStatusCode());
    }

}
