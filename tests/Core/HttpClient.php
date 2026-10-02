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
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use GuzzleHttp\Psr7;
use \GuzzleHttp\Promise\PromiseInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Class HttpClient
 *
 * Override {@see \GuzzleHttp\Client} to add the JWT in the cookies
 *
 * @package Tests\Core
 */
class HttpClient extends \GuzzleHttp\Client
{

    /** @var \Users\Entity */
    private $_user;
    /** @var PDO */
    private $_db;
    /** @var string */
    private $_domainName = 'localhost';
    /** @var string */
    private $_testName = '';

    /** @var CookieJar */
    private $cookieJar;

    /**
     * Override the parent to add the JWT in the cookies
     *
     * @param string $method
     * @param string $uri
     * @param array $options
     *
     * @return PromiseInterface
     */
    public function requestAsync($method, $uri = '', array $options = []): PromiseInterface
    {
        //+++ Duplicated code from the parent... :(
        $headers = $options['headers'] ?? [];
        $body = $options['body'] ?? null;
        $version = $options['version'] ?? '1.1';
        //--- Absolute, so the JWT is issued for the host, as a login does (the OAuth consent page checks it, #926)
        $absolute = $this->_domainName !== '' ? Psr7\UriResolver::resolve(Psr7\Utils::uriFor('http://' . $this->_domainName . '/'), Psr7\Utils::uriFor($uri)) : $uri;
        $request = new Psr7\Request($method, $absolute, $headers, $body, $version);
        //+++ Just to get the request!

        $options['cookies'] = ($this->cookieJar = $this->getJwtCookieJar($request));

        if ($this->_testName !== '') {
            $options['headers']['testName'] = $this->_testName;
        }

        return parent::requestAsync($method, $uri, $options);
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
        $this->_user = $user;
        return $this;
    }

    /**
     * Set the Database
     *
     * @param PDO $db
     *
     * @return HttpClient
     *
     * @todo Use the DI...
     */
    public function withDb(PDO $db): self
    {
        $this->_db = $db;
        return $this;
    }

    /**
     * Set the Database
     *
     * @param string $domainName
     *
     * @return HttpClient
     *
     * @todo Use the DI...
     */
    public function withDomainName(string $domainName): self
    {
        $this->_domainName = parse_url($domainName, PHP_URL_HOST);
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
        $this->_testName = str_replace('\\', '_', get_class($testCase)) . '_' . $testCase->nameWithDataSet();
        return $this;
    }

    /**
     * Generate and return the cookie containing the JWT
     *
     * @use Jwt
     *
     * @param $request RequestInterface
     *
     * @return CookieJar
     */
    final public function getJwtCookieJar(RequestInterface $request): CookieJar
    {
        if ($this->_user === null || $this->_db === null) {
            return CookieJar::fromArray([], $this->_domainName);
        }

        //--- Generate the JWT
        $jwt = (new Jwt($request))
            ->withUser($this->_user);

        //--- Host-only, as set by the app (no Domain attribute), so the app's Set-Cookie replaces it (f.e. on logout)
        $cookieJar = new CookieJar();
        $cookieJar->setCookie(new SetCookie([
            'Domain'   => $this->_domainName,
            'Name'     => 'token',
            'Value'    => (string) $jwt,
            'Discard'  => true,
            'HostOnly' => true,
        ]));

        return $cookieJar;
    }

}