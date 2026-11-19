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

use DateTimeImmutable;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Psr\Http\Message\RequestInterface;

use Lcobucci\JWT\Token\Builder;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\RequiredConstraintsViolated;

use Core\Settings;
use Core\Env;
use Core\Exception;

/**
 * Class Jwt
 *
 * @package Auth
 */
class Jwt
{
    /** The user signed in: a login's JWT */
    private ?\Users\Entity $user = null;
    /** The resource: a chart link's JWT */
    private (\Core\DatabaseEntity&ResourceInterface)|null $resource = null;
    /** Seconds before the token expires: the login's or a chart link's; null until set */
    private ?int $expiration = null;

    /**
     * Jwt constructor
     *
     * @param RequestInterface $request
     */
    public function __construct(private readonly RequestInterface $request)
    {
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
        $this->user = $user;
        $this->expiration = Settings::getInstance()->jwt->expiration;
        return $this;
    }

    /**
     * Set the current Resource
     *
     * @param \Core\DatabaseEntity&ResourceInterface $resource With an ID (f.e. a team)
     *
     * @return Jwt
     */
    public function withResource(\Core\DatabaseEntity&ResourceInterface $resource): self
    {
        $this->resource = $resource;
        $this->expiration = Settings::getInstance()->chart->expiration;
        return $this;
    }

    /**
     * Generate a UUID
     *
     * @return string
     */
    private function getUuid(): string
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
     * @throws Exception\Env
     * @throws Exception\Runtime
     * @throws \Exception
     */
    public function get(): \Lcobucci\JWT\Token
    {
        if (null === $this->user && null === $this->resource) {
            throw new Exception\Runtime('Need a generic resource or a user to put in the JWT');
        }
        if (null === $this->expiration) {
            throw new Exception\Runtime('Expiration not set for the JWT');
        }

        $host = $this->request->getUri()->getHost();
        $time = time();
        $config = self::getConfiguration();

        $builder = $config->builder()
            ->issuedBy($host)
            ->permittedFor($host)
            ->identifiedBy($this->getUuid())
            ->issuedAt(new DateTimeImmutable('@' . $time))
            ->expiresAt(new DateTimeImmutable('@' . ($time + $this->expiration)));

        if (null !== $this->user) {
            $builder = $builder->withClaim('user-id', $this->user->getUserId());
        }

        if (null !== $this->resource) {
            $builder = $builder->withClaim('resource', $this->resource->getResourceId());
            $builder = $builder->withClaim('resource-id', $this->resource->getId());
        }

        return $builder->getToken($config->signer(), $config->signingKey());
    }

    /**
     * Same signer and secret to issue and to verify the tokens
     *
     * @return Configuration
     *
     * @throws Exception\Env
     */
    private static function getConfiguration(): Configuration
    {
        return Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText(Env::getJwtSecret()));
    }

    /**
     * Parse a token AND verify its signature
     *
     * `\Lcobucci\JWT\Token\Parser::parse()` alone only decodes: the claims of a token nobody signed could be trusted.
     * A token with another algorithm (including `none`) is rejected too.
     *
     * @param string $jwt
     *
     * @return UnencryptedToken
     *
     * @throws \Lcobucci\JWT\Token\InvalidTokenStructure Not a JWT
     * @throws RequiredConstraintsViolated The signature is not valid
     * @throws Exception\Env
     */
    public static function parse(#[\SensitiveParameter] string $jwt): UnencryptedToken
    {
        $config = self::getConfiguration();

        $token = $config->parser()->parse($jwt);
        $config->validator()->assert($token, new SignedWith($config->signer(), $config->verificationKey()));

        /** @var UnencryptedToken $token */
        return $token;
    }

    /**
     * The logged in user, from the login cookie: signed, not expired, issued here
     *
     * For the routes reading the cookie themselves (public routes, f.e. the OAuth authorization or the social login)
     *
     * @param \Psr\Http\Message\ServerRequestInterface $request
     *
     * @return int|null
     */
    public static function loggedUserId(\Psr\Http\Message\ServerRequestInterface $request): ?int
    {
        $jwt = (string) ($request->getCookieParams()['token'] ?? '');
        if ($jwt === '') {
            return null;
        }

        try {
            $token = self::parse($jwt);
        } catch (\Throwable $e) {
            return null;
        }
        if ($token->isExpired(new DateTimeImmutable()) || !$token->hasBeenIssuedBy($request->getUri()->getHost())) {
            return null;
        }

        $userId = $token->claims()->get('user-id');

        return is_numeric($userId) ? (int) $userId : null;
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
    public function __toString(): string
    {
        return $this->get()->toString();
    }

}
