<?php
/**
 * Class HttpClient
 *
 * @package Tests\Core
 */

declare(strict_types=1);

namespace Tests\Core;

use PDO;
use Auth\Jwt;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\ClientTrait;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use GuzzleHttp\Psr7;
use GuzzleHttp\Promise\PromiseInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Class HttpClient
 *
 * A Guzzle client for the tests: the signed in user's JWT in the cookies, the test's name in a header. Wraps
 * {@see Client} (final for Guzzle): `get()`, `post()`... from Guzzle's {@see ClientTrait}, on {@see requestAsync()}
 *
 * @package Tests\Core
 */
class HttpClient implements ClientInterface
{

    use ClientTrait;

    /** The Guzzle client */
    private readonly Client $client;

    /** The user signed in: none, a guest */
    private ?\Users\Entity $user = null;
    /** The database: none, a guest */
    private ?PDO $db = null;
    /** The host the JWT is issued for */
    private string $domainName = 'localhost';
    /** The test's name, sent in a header (the coverage) */
    private string $testName = '';

    /** The cookies of the last request: none before it */
    private ?CookieJar $cookieJar = null;

    /**
     * @param array<string, mixed> $config Guzzle's (f.e. base_uri, allow_redirects, http_errors)
     */
    public function __construct(array $config = [])
    {
        $this->client = new Client($config);
    }

    /**
     * A request with the JWT in its cookies, the test's name in its headers. Its options (the JWT's cookie jar among
     * them) out of the stack traces, as Guzzle's (`#[\SensitiveParameter]`)
     *
     * @param string $method
     * @param string|\Psr\Http\Message\UriInterface $uri Untyped, as Guzzle's
     * @param array<string, mixed> $options Guzzle's
     *
     * @return PromiseInterface
     */
    public function requestAsync(string $method, $uri = '', #[\SensitiveParameter] array $options = []): PromiseInterface
    {
        //--- Absolute, so the JWT is issued for the host, as a login does (the OAuth consent page checks it)
        $absolute = $this->domainName !== '' ? Psr7\UriResolver::resolve(Psr7\Utils::uriFor('http://' . $this->domainName . '/'), Psr7\Utils::uriFor($uri)) : $uri;
        $options['cookies'] = ($this->cookieJar = $this->getJwtCookieJar(new Psr7\Request($method, $absolute)));

        if ($this->testName !== '') {
            $options['headers']['testName'] = $this->testName;
        }

        return $this->client->requestAsync($method, $uri, $options);
    }

    /**
     * {@see requestAsync()}, waited for
     *
     * @param string $method
     * @param string|\Psr\Http\Message\UriInterface $uri Untyped, as Guzzle's
     * @param array<string, mixed> $options Guzzle's
     *
     * @return ResponseInterface
     */
    public function request(string $method, $uri = '', #[\SensitiveParameter] array $options = []): ResponseInterface
    {
        return $this->requestAsync($method, $uri, $options)->wait();
    }

    /**
     * @inheritDoc
     */
    public function send(RequestInterface $request, #[\SensitiveParameter] array $options = []): ResponseInterface
    {
        return $this->request($request->getMethod(), $request->getUri(), ['headers' => $request->getHeaders(), 'body' => $request->getBody(), 'version' => $request->getProtocolVersion()] + $options);
    }

    /**
     * @inheritDoc
     */
    public function sendAsync(RequestInterface $request, #[\SensitiveParameter] array $options = []): PromiseInterface
    {
        return $this->requestAsync($request->getMethod(), $request->getUri(), ['headers' => $request->getHeaders(), 'body' => $request->getBody(), 'version' => $request->getProtocolVersion()] + $options);
    }

    /**
     * @return CookieJar
     */
    public function getCookieJar(): CookieJar
    {
        return $this->cookieJar;
    }

    /**
     * Set the current User
     *
     * @param \Users\Entity $user
     *
     * @return HttpClient
     */
    public function withUser(\Users\Entity $user): self
    {
        $this->user = $user;
        return $this;
    }

    /**
     * Set the Database
     *
     * @param PDO $db
     *
     * @return HttpClient
     */
    public function withDb(PDO $db): self
    {
        $this->db = $db;
        return $this;
    }

    /**
     * Set the Database
     *
     * @param string $domainName
     *
     * @return HttpClient
     */
    public function withDomainName(string $domainName): self
    {
        $this->domainName = (string) parse_url($domainName, PHP_URL_HOST);
        return $this;
    }

    /**
     * Set the current Test
     *
     * @param TestCase $testCase
     * @return HttpClient
     */
    public function withTest(TestCase $testCase): self
    {
        $this->testName = str_replace('\\', '_', get_class($testCase)) . '_' . $testCase->nameWithDataSet();
        return $this;
    }

    /**
     * Generate and return the cookie containing the JWT
     *
     * @uses Jwt
     *
     * @param $request RequestInterface
     *
     * @return CookieJar
     */
    final public function getJwtCookieJar(RequestInterface $request): CookieJar
    {
        if ($this->user === null || $this->db === null) {
            return CookieJar::fromArray([], $this->domainName);
        }

        //--- Generate the JWT
        $jwt = (new Jwt($request))
            ->withUser($this->user);

        //--- Host-only, as set by the app (no Domain attribute), so the app's Set-Cookie replaces it (f.e. on logout)
        $cookieJar = new CookieJar();
        $cookieJar->setCookie(new SetCookie([
            'Domain'   => $this->domainName,
            'Name'     => 'token',
            'Value'    => (string) $jwt,
            'Discard'  => true,
            'HostOnly' => true,
        ]));

        return $cookieJar;
    }

}