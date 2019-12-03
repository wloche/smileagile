<?php
/**
 * Class Jwt
 *
 * https://github.com/lcobucci/jwt
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use PDO;
use Psr\Http\Message\RequestInterface;
use Lcobucci\JWT\Builder;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key;
use Core\Settings;
use Core\Env;

/**
 * Class Jwt
 *
 * @package Auth
 */
class Jwt
{
    /** @var RequestInterface */
    private $_request;
    /** @var \Users\Entity */
    private $_user;
    /** @var PDO */
    private $_db;

    /** @var string Claim separator for the roles */
    private const ROLES_CLAIM_SEPARATOR = '|';

    /**
     * Jwt constructor
     *
     * @param RequestInterface $request
     */
    public function __construct(RequestInterface $request)
    {
        $this->_request = $request;
    }

    /**
     * Set the current User
     *
     * @param \Users\Entity $user
     *
     * @return Jwt
     */
    public function withUser(\Users\Entity $user): self
    {
        $this->_user = $user;
        return $this;
    }

    /**
     * Set the Database
     *
     * @param \PDO $db
     *
     * @return Jwt
     *
     * @todo Use the DI...
     */
    public function withDb(PDO $db): self
    {
        $this->_db = $db;
        return $this;
    }

    /**
     * Get the roles of the current user
     *
     * @return array|string
     *
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    private function _getRoles()
    {
        $mapper = new \Roles\Mapper($this->_db);
        return $mapper->getByUserId($this->_user->getUserId())->getRoles();
    }

    /**
     * Generate a UUID
     *
     * @return string
     */
    private function _getUuid(): string
    {
        try {
            return bin2hex(random_bytes(18));
        } catch (\Exception $e) {
            return uniqid('', true);
        }
    }

    /**
     * Compute the JWT
     *
     * @return \Lcobucci\JWT\Token
     *
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function get(): \Lcobucci\JWT\Token
    {
        $host = $this->_request->getUri()->getHost();
        $time = time();
        $signer = new Sha256();
        $secret = Env::getJwtSecret();


        $roleClaim = self::ROLES_CLAIM_SEPARATOR
            . implode(self::ROLES_CLAIM_SEPARATOR, $this->_getRoles())
            . self::ROLES_CLAIM_SEPARATOR;

        $token = (new Builder())
            ->issuedBy($host)
            ->permittedFor($host)
            ->identifiedBy($this->_getUuid(), true)
            ->issuedAt($time)
            ->expiresAt($time + Settings::getInstance()->jwt->expiration)
            ->withClaim('user-id', $this->_user->getUserId())
            ->withClaim('roles', $roleClaim)
            ->getToken($signer, new Key($secret));

        return $token;
    }

    public static function claimToArray($claim): array
    {
        $claim = trim($claim, self::ROLES_CLAIM_SEPARATOR);
        return explode(self::ROLES_CLAIM_SEPARATOR, $claim);
    }

    /**
     * Get the token as a string
     *
     * @return string
     *
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Range
     * @throws \Core\Exception\Runtime
     */
    public function __toString()
    {
        return (string) $this->get();
    }

}
