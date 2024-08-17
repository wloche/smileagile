<?php
/**
 * Class IntegrationTest
 *
 * @package Tests\Core
 */

namespace Tests\Core;

use Core\Entity;
use \Core\Env;
use Core\Exception\Runtime;
use Core\Exception\NotFound;
use Core\Exception\Range;

use GuzzleHttp\Cookie\CookieJar;
use \PHPUnit\Framework\TestCase;

/**
 * Class IntegrationTest
 *
 * @package Tests\Core
 */
abstract class IntegrationTest extends TestCase
{

    /** @var int User Id to be used for the tests (optional, to be overridden) */
    protected $_userId;

    /** @var HttpClient Guzzle Http client */
    private $_http;


    /** @var \Users\Entity */
    private $_user;
    /** @var int User Id which was set in {@link $_userId} */
    private $backedUserId = null;
    /** @var \PDO */
    private $_db;

    /** @var string Default domain name */
    private const DEFAULT_URI = 'http://localhost/';

    /**
     * PHPUnit 9 compatibility :)
     * @return string
     */
    public function getName(): string
    {
        return $this->name();
    }

    /**
     * PHPUnit 9 compatibility :)
     */
    public function assertObjectHasAttribute(string $attribute, object $o, string $message = ''): void
    {
        if ($o instanceof \Core\Entity) {
            $properties = $o->toArray();
        } elseif ($o instanceof \ArrayAccess) {
            $properties = $o;
        } else {
            $properties = get_object_vars($o);
        }
        $this->assertArrayHasKey($attribute, $properties, $message);
    }

    /**
     * PHPUnit 9 compatibility :)
     */
    public function assertObjectNotHasAttribute(string $attribute, object $o, string $message = ''): void
    {
        if ($o instanceof \ArrayAccess) {
            $properties = $o;
        } else {
            $properties = get_object_vars($o);
        }
        $this->assertArrayNotHasKey($attribute, $properties, $message);
    }

    /**
     * Set the current User
     *
     * @return IntegrationTest
     *
     * @throws Runtime
     * @throws NotFound
     * @throws Range
     */
    private function _setUser(): self
    {
        if (!$this->_userId || $this->_db === null) {
            throw new Runtime('UserId or DB not set yet');
        }
        $this->_user = (new \Users\Mapper($this->_db))->getById($this->_userId);
        return $this;
    }

    /**
     * Set the Database
     *
     * @use Env::getDb()
     *
     * @return IntegrationTest
     *
     * @todo Use the DI...
     */
    private function _setDb(): self
    {
        $this->_db = Env::getDb();
        return $this;
    }

    /**
     * This method is called after each test
     */
    final public function tearDown(): void
    {
        $this->_http = null;
    }

    /**
     * Accessor on _http
     *
     * @return HttpClient
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    final public function getHttp(): HttpClient
    {
        if ($this->_http === null) {
            $this->_http = (new HttpClient(['base_uri' => self::DEFAULT_URI, 'allow_redirects' => false]))
                ->withDomainName(self::DEFAULT_URI)
                ->withTest($this);

            if ($this->_user === null && $this->_userId !== null) {
                $this
                    ->_setDb()
                    ->_setUser();

                return $this->_http
                    ->withUser($this->_user)
                    ->withDb($this->_db);
            }
        }

        return $this->_http;
    }

    /**
     * Anonymous test
     */
    final public function unsetUserId()
    {
        if ($this->_userId !== null) {
            $this->backedUserId = $this->_userId;
            $this->_userId = null;
        }
    }
    /**
     * Reset the initial @link $user_id
     */
    final public function resetUserId()
    {
        $this->_userId = $this->backedUserId;
        $this->backedUserId = null;
    }

    /**
     * @return CookieJar
     */
    final public function getCookieJar(): CookieJar
    {
        return $this->_http->getCookieJar();
    }

}