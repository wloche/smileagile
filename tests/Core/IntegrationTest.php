<?php
/**
 * Class IntegrationTest
 *
 * @package Tests\Core
 */

declare(strict_types=1);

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

    /** User Id to be used for the tests (optional, to be overridden): none, a guest */
    protected ?int $_userId = null;

    /** Guzzle Http client: built at the first request, with its user */
    private ?HttpClient $_http = null;

    /** The user of {@link $_userId} */
    private ?\Users\Entity $_user = null;
    /** User Id which was set in {@link $_userId} */
    private ?int $backedUserId = null;
    /** The database */
    private ?\PDO $_db = null;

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
     * @return $this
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
     * @uses Env::getDb()
     *
     * @return $this
     *
     * @todo Use the DI...
     */
    private function _setDb(): self
    {
        $this->_db = Env::getDb();
        return $this;
    }

    /**
     * Run a callback with temporary roles for a user: the added roles are always removed afterwards
     *
     * Roles the user already has are kept as they are. Lets a test check a role based behaviour (f.e. ROLE_TEAMS_ADMIN)
     * without leaving the role behind, even if the test fails.
     *
     * @param int $userId
     * @param string[] $roles f.e. [\Auth\Acl::ROLE_TEAMS_ADMIN]
     * @param callable $callback Called without argument, its result is returned
     *
     * @return mixed
     *
     * @throws Range
     */
    final protected function withTemporaryRoles(int $userId, array $roles, callable $callback): mixed
    {
        $db = \Core\Env::getDb();
        $current = (new \Roles\Mapper($db))->getByUserId($userId);

        $added = [];
        foreach ($roles as $role) {
            if (!$current->has($role)) {
                $db->prepare('INSERT INTO role (user_id, role) VALUES (:user_id, :role)')
                    ->execute(['user_id' => $userId, 'role' => $role]);
                $added[] = $role;
            }
        }

        try {
            return $callback();
        } finally {
            foreach ($added as $role) {
                $db->prepare('DELETE FROM role WHERE user_id = :user_id AND role = :role')
                    ->execute(['user_id' => $userId, 'role' => $role]);
            }
        }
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
    final public function unsetUserId(): void
    {
        if ($this->_userId !== null) {
            $this->backedUserId = $this->_userId;
            $this->_userId = null;
        }
    }
    /**
     * Reset the initial @link $user_id
     */
    final public function resetUserId(): void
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