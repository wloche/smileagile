<?php
/**
 * Class OAuthClientsTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use OAuth\ClientMetadata;
use OAuth\Entities\Client as OAuthClient;
use OAuth\Repositories\ClientRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class OAuthClientsTest
 *
 * The OAuth clients in the database ({@see ClientRepository}): a metadata document's client fetched once, then kept in
 * its row; kept meanwhile when a fetch fails for a while; the fetches limited per IP; the clients never used removed
 * after a week, the ones with a consent kept. The documents mocked (no network)
 *
 * @package Tests\IntegrationTests
 */
class OAuthClientsTest extends IntegrationTest
{

    /** @var string A client ID URL, the fixtures' */
    private const URL = 'https://client.example/oauth-clients-test.json';

    /** @var string The fixtures' name */
    private const NAME = 'OAuthClientsTest';

    /** @var string The fixtures' IP (TEST-NET-3) */
    private const IP = '203.0.113.77';

    /**
     * Each test from no fixture (a failed one's left, removed)
     */
    protected function setUp(): void
    {
        parent::setUp();
        self::deleteFixtures();
    }

    /**
     * The fixtures removed after the last test
     */
    public static function tearDownAfterClass(): void
    {
        self::deleteFixtures();
        parent::tearDownAfterClass();
    }

    /**
     * Fetched once: the next requests read its row, until it expires
     */
    #[Test]
    public function fetchedOnceThenKept(): void
    {
        $client = self::repository([self::answer()])->getClientEntity(self::URL);
        $this->assertInstanceOf(OAuthClient::class, $client);
        $this->assertSame(self::NAME, $client->getName());
        $this->assertSame(['https://client.example/callback'], $client->getRedirectUri());

        //--- Another request: no fetch (none mocked: one would fail)
        $kept = self::repository([])->getClientEntity(self::URL);
        $this->assertSame(self::NAME, $kept?->getName());
        $this->assertSame(1, self::countRows('select count(*) from oauth_client_fetch where client_id = :url', ['url' => self::URL]));
        $this->assertSame(1, self::countRows('select count(*) from oauth_client where client_id = :url', ['url' => self::URL]), 'One row per client');
    }

    /**
     * Expired: fetched again, its changes kept; failing for a while (a server error), the row kept serves; refused (not
     * found), the client refused
     */
    #[Test]
    public function expiredFetchedAgain(): void
    {
        self::repository([self::answer()])->getClientEntity(self::URL);
        $expire = fn () => Env::getDb()->prepare('update oauth_client set metadata_expires_on = NOW() - INTERVAL 1 SECOND where client_id = :url')
            ->execute(['url' => self::URL]);

        $expire();
        $renamed = self::repository([self::answer(['client_name' => self::NAME . ' renamed'])])->getClientEntity(self::URL);
        $this->assertSame(self::NAME . ' renamed', $renamed?->getName());

        $expire();
        $this->assertSame(self::NAME . ' renamed', self::repository([new Response(503)])->getClientEntity(self::URL)?->getName(), 'Transient: the one kept');

        $this->assertNull(self::repository([new Response(404)])->getClientEntity(self::URL), 'Refused');
    }

    /**
     * An invalid document: the client refused, nothing kept
     */
    #[Test]
    public function invalidDocumentRefused(): void
    {
        $this->assertNull(self::repository([self::answer(['client_id' => 'https://client.example/other.json'])])->getClientEntity(self::URL));
        $this->assertSame(0, self::countRows('select count(*) from oauth_client where client_id = :url', ['url' => self::URL]));
    }

    /**
     * The fetches per IP and per hour: over the limit, not fetched
     */
    #[Test]
    public function fetchesLimitedPerIp(): void
    {
        $insert = Env::getDb()->prepare('insert into oauth_client_fetch (client_id, ip) values (:url, :ip)');
        for ($i = 0; $i < \OAuth\Controller::MAX_REGISTRATIONS_PER_HOUR; $i++) {
            $insert->execute(['url' => self::URL . '?' . $i, 'ip' => self::IP]);
        }

        //--- None mocked: a fetch would fail
        $this->assertNull(self::repository([])->getClientEntity(self::URL));
        $this->assertNotNull((new ClientRepository(Env::getDb(), '203.0.113.78', self::metadata([self::answer()])))->getClientEntity(self::URL), 'Another IP');
    }

    /**
     * The clients never used removed after a week: the ones with a consent (even revoked) and the recent ones kept
     */
    #[Test]
    public function unusedClientsRemoved(): void
    {
        $db = Env::getDb();
        $insert = $db->prepare('insert into oauth_client (client_id, name, redirect_uris, created_ip, created_on)
            values (:id, :name, :uris, :ip, NOW() - INTERVAL :days DAY)');
        foreach (['old-unused' => 8, 'old-consented' => 8, 'recent-unused' => 6] as $id => $days) {
            $insert->execute(['id' => self::NAME . '-' . $id, 'name' => self::NAME, 'uris' => '["https://client.example/callback"]', 'ip' => self::IP, 'days' => $days]);
        }
        (new \ApiTokens\Mapper($db))->consent(1, self::NAME . '-old-consented', self::NAME, 'read');

        $this->assertGreaterThanOrEqual(1, (new ClientRepository($db))->deleteUnused());
        $left = $db->prepare('select client_id from oauth_client where name = :name order by client_id');
        $left->execute(['name' => self::NAME]);
        $this->assertSame([self::NAME . '-old-consented', self::NAME . '-recent-unused'], $left->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * A valid document's answer, changed
     *
     * @param array<string, mixed> $changes
     *
     * @return Response
     */
    private static function answer(array $changes = []): Response
    {
        return new Response(200, ['Cache-Control' => 'max-age=7200'], (string) json_encode($changes + [
            'client_id'     => self::URL,
            'client_name'   => self::NAME,
            'redirect_uris' => ['https://client.example/callback'],
        ]));
    }

    /**
     * The repository for the fixtures' IP, its documents mocked
     *
     * @param Response[] $answers
     *
     * @return ClientRepository
     */
    private static function repository(array $answers): ClientRepository
    {
        return new ClientRepository(Env::getDb(), self::IP, self::metadata($answers));
    }

    /**
     * @param Response[] $answers
     *
     * @return ClientMetadata
     */
    private static function metadata(array $answers): ClientMetadata
    {
        return new ClientMetadata(new Client(['handler' => HandlerStack::create(new MockHandler($answers))]), static fn (): array => ['34.111.134.1']);
    }

    /**
     * @param string $sql
     * @param array<string, mixed> $params
     *
     * @return int
     */
    private static function countRows(string $sql, array $params): int
    {
        $stmt = Env::getDb()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * The fixtures: their clients (their consents with them), their fetches
     */
    private static function deleteFixtures(): void
    {
        $db = Env::getDb();
        $db->prepare('delete from oauth_client where name like :name or client_id = :url')->execute(['name' => self::NAME . '%', 'url' => self::URL]);
        $db->prepare('delete from oauth_client_fetch where client_id like :url or ip in (:ip, :other)')
            ->execute(['url' => self::URL . '%', 'ip' => self::IP, 'other' => '203.0.113.78']);
    }

}
