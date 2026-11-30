<?php
/**
 * Class ClientMetadataTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use OAuth\ClientMetadata;
use OAuth\ClientMetadataException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class ClientMetadataTest
 *
 * {@see ClientMetadata}: a client ID URL's form, a metadata document's checks, how long it's kept, and the guarded
 * fetch (public addresses only, no redirect, the size), without the network (a mock, fixed addresses)
 *
 * @package Tests\UnitTests
 */
class ClientMetadataTest extends UnitTest
{

    /** @var string Antigravity's client ID */
    private const URL = 'https://antigravity.google/oauth/client-metadata.json';

    /**
     * @return array<string, array{string, bool}>
     */
    public static function urls(): array
    {
        return [
            'Antigravity'       => [self::URL, true],
            'a port, a query'   => ['https://client.example:8443/meta.json?v=1', true],
            'http'              => ['http://client.example/meta.json', false],
            'no path'           => ['https://client.example', false],
            'the root'          => ['https://client.example/', false],
            'a dot segment'     => ['https://client.example/a/../meta.json', false],
            'a single dot'      => ['https://client.example/./meta.json', false],
            'a user'            => ['https://user:pass@client.example/meta.json', false],
            'a fragment'        => ['https://client.example/meta.json#x', false],
            'too long'          => ['https://client.example/' . str_repeat('a', 250), false],
        ];
    }

    /**
     * A client ID URL's form (the draft, 3)
     *
     * @param string $url
     * @param bool $valid
     */
    #[Test]
    #[DataProvider('urls')]
    public function theUrlsForm(string $url, bool $valid): void
    {
        $this->assertSame($valid, ClientMetadata::urlError($url) === null, (string) ClientMetadata::urlError($url));
    }

    /**
     * Antigravity's document and VS Code's (a loopback redirect URI, a device code grant the server ignores) accepted
     */
    #[Test]
    public function realDocumentsAccepted(): void
    {
        $this->assertSame(['name' => 'Google Antigravity', 'redirect_uris' => ['https://antigravity.google/oauth-callback']],
            ClientMetadata::check(self::URL, self::document()));

        $vscode = 'https://vscode.dev/oauth/client-metadata.json';
        $client = ClientMetadata::check($vscode, [
            'client_name' => 'Visual Studio Code', 'grant_types' => ['authorization_code', 'refresh_token', 'urn:ietf:params:oauth:grant-type:device_code'],
            'response_types' => ['code'], 'token_endpoint_auth_method' => 'none', 'application_type' => 'native', 'client_id' => $vscode,
            'redirect_uris' => ['http://127.0.0.1:33418/', 'https://vscode.dev/redirect'],
        ]);
        $this->assertSame(['http://127.0.0.1:33418/', 'https://vscode.dev/redirect'], $client['redirect_uris']);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidDocuments(): array
    {
        return [
            'another client ID'     => [['client_id' => 'https://antigravity.google/other.json']],
            'the ID normalized'     => [['client_id' => 'https://antigravity.google:443/oauth/client-metadata.json']],
            'no name'               => [['client_name' => '  ']],
            'no redirect URI'       => [['redirect_uris' => []]],
            'an http redirect URI'  => [['redirect_uris' => ['http://evil.example/cb']]],
            'a secret'              => [['client_secret' => 'shh']],
            'a secret method'       => [['token_endpoint_auth_method' => 'client_secret_basic']],
            'private key JWT only'  => [['token_endpoint_auth_methods_supported' => ['private_key_jwt'], 'token_endpoint_auth_method' => 'private_key_jwt']],
            'no authorization code' => [['grant_types' => ['client_credentials']]],
            'no code response'      => [['response_types' => ['token']]],
        ];
    }

    /**
     * An invalid document refused, whatever the rest
     *
     * @param array<string, mixed> $changes
     */
    #[Test]
    #[DataProvider('invalidDocuments')]
    public function invalidDocumentsRefused(array $changes): void
    {
        $this->expectException(ClientMetadataException::class);
        ClientMetadata::check(self::URL, $changes + self::document());
    }

    /**
     * Not a JSON object: refused
     */
    #[Test]
    public function notAnObjectRefused(): void
    {
        foreach ([null, 'text', [self::URL]] as $document) {
            try {
                ClientMetadata::check(self::URL, $document);
                $this->fail('Refused: ' . json_encode($document));
            } catch (ClientMetadataException $e) {
                $this->assertFalse($e->transient);
            }
        }
    }

    /**
     * Kept between an hour and a day, whatever its Cache-Control
     */
    #[Test]
    public function keptBetweenAnHourAndADay(): void
    {
        $this->assertSame(3600, ClientMetadata::maxAge('public, max-age=0, s-maxage=60, stale-if-error=86400'), "Antigravity's");
        $this->assertSame(7200, ClientMetadata::maxAge('max-age=7200'));
        $this->assertSame(86400, ClientMetadata::maxAge('max-age=31536000'));
        $this->assertSame(86400, ClientMetadata::maxAge(''), 'None said: the longest');
        $this->assertSame(3600, ClientMetadata::maxAge('no-store'));
    }

    /**
     * Fetched from a public address: the client, and how long to keep it
     */
    #[Test]
    public function fetched(): void
    {
        /** @var \ArrayObject<int, array{request: \Psr\Http\Message\RequestInterface, options: array<mixed>}> $history */
        $history = new \ArrayObject();
        $client = self::metadata([new Response(200, ['Cache-Control' => 'max-age=7200'], (string) json_encode(self::document()))], ['34.111.134.1'], $history)
            ->fetch(self::URL);

        $this->assertSame(['name' => 'Google Antigravity', 'redirect_uris' => ['https://antigravity.google/oauth-callback'], 'max_age' => 7200], $client);
        $this->assertSame('application/json', $history[0]['request']->getHeaderLine('Accept'));
        $this->assertSame('', $history[0]['request']->getHeaderLine('Cookie'));
        $this->assertFalse($history[0]['options']['allow_redirects'], 'No redirect followed');
        $this->assertSame(['antigravity.google:443:34.111.134.1'], $history[0]['options']['curl'][CURLOPT_RESOLVE], 'The address checked, pinned');
    }

    /**
     * @return array<string, array{string[]}>
     */
    public static function specialAddresses(): array
    {
        return [
            'loopback'        => [['127.0.0.1']],
            'private'         => [['10.0.0.5']],
            'cloud metadata'  => [['169.254.169.254']],
            'IPv6 loopback'   => [['::1']],
            'IPv6 unique'     => [['fd00::1']],
            'one among public' => [['34.111.134.1', '192.168.1.1']],
        ];
    }

    /**
     * A host resolving to a special-use address (RFC 6890): refused, never fetched
     *
     * @param string[] $addresses
     */
    #[Test]
    #[DataProvider('specialAddresses')]
    public function specialAddressesNeverFetched(array $addresses): void
    {
        $history = new \ArrayObject();
        try {
            self::metadata([], $addresses, $history)->fetch(self::URL);
            $this->fail('Refused');
        } catch (ClientMetadataException $e) {
            $this->assertFalse($e->transient);
            $this->assertCount(0, $history, 'Never fetched');
        }
    }

    /**
     * @return array<string, array{Response|ConnectException|null, bool}>
     */
    public static function failures(): array
    {
        return [
            'a redirect'       => [new Response(301, ['Location' => 'http://169.254.169.254/']), false],
            'not found'        => [new Response(404), false],
            'too large'        => [new Response(200, [], str_repeat(' ', ClientMetadata::MAX_SIZE) . '{}'), false],
            'not JSON'         => [new Response(200, [], '<html>'), false],
            'a server error'   => [new Response(503), true],
            'unreachable'      => [new ConnectException('Timeout', new Request('GET', self::URL)), true],
            'no address'       => [null, true],
        ];
    }

    /**
     * A failure: transient (the document kept meanwhile still serves) or not (the client refused)
     *
     * @param Response|ConnectException|null $answer Null: the host doesn't resolve
     * @param bool $transient
     */
    #[Test]
    #[DataProvider('failures')]
    public function failuresRefused(Response|ConnectException|null $answer, bool $transient): void
    {
        $history = new \ArrayObject();
        try {
            self::metadata($answer === null ? [] : [$answer], $answer === null ? [] : ['34.111.134.1'], $history)->fetch(self::URL);
            $this->fail('Refused');
        } catch (ClientMetadataException $e) {
            $this->assertSame($transient, $e->transient, $e->getMessage());
        }
    }

    /**
     * Antigravity's document (antigravity.google, November 2026)
     *
     * @return array<string, mixed>
     */
    private static function document(): array
    {
        return [
            'client_id'                  => self::URL,
            'client_name'                => 'Google Antigravity',
            'client_uri'                 => 'https://antigravity.google',
            'logo_uri'                   => 'https://antigravity.google/assets/image/brand/antigravity-icon__full-color.png',
            'redirect_uris'              => ['https://antigravity.google/oauth-callback'],
            'grant_types'                => ['authorization_code', 'refresh_token'],
            'response_types'             => ['code'],
            'token_endpoint_auth_method' => 'none',
        ];
    }

    /**
     * The fetch, its answers mocked, its host resolving to fixed addresses
     *
     * @param array<Response|ConnectException> $answers
     * @param string[] $addresses
     * @param \ArrayObject<int, array{request: \Psr\Http\Message\RequestInterface, options: array<mixed>}> $history The requests made
     *
     * @return ClientMetadata
     */
    private static function metadata(array $answers, array $addresses, \ArrayObject $history): ClientMetadata
    {
        //--- Each request and its options, as sent
        $stack = HandlerStack::create(new MockHandler($answers));
        $stack->push(static fn (callable $handler): \Closure => static function (\Psr\Http\Message\RequestInterface $request, array $options) use ($handler, $history) {
            $history[] = ['request' => $request, 'options' => $options];

            return $handler($request, $options);
        });

        return new ClientMetadata(new Client(['handler' => $stack]), static fn (string $host): array => $addresses);
    }

}
