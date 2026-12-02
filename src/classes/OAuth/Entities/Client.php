<?php
/**
 * Class Client
 *
 * @package OAuth\Entities
 */

declare(strict_types=1);

namespace OAuth\Entities;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\Traits\ClientTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;

/**
 * Class Client
 *
 * A client: public (no secret: registered dynamically, or a metadata document), authorization code with PKCE; or
 * confidential (a secret, created by an administrator: f.e. Gemini Enterprise's), PKCE optional.
 *
 * @package OAuth\Entities
 */
class Client implements ClientEntityInterface
{
    use ClientTrait;
    use EntityTrait;

    /**
     * @param string $identifier
     * @param string $name
     * @param string[] $redirectUris
     * @param bool $confidential With a secret, created by an administrator (the token endpoint checks it, PKCE optional)
     */
    public function __construct(string $identifier, string $name, array $redirectUris, bool $confidential = false)
    {
        $this->setIdentifier($identifier);
        $this->name = $name;
        $this->redirectUri = $redirectUris;
        $this->isConfidential = $confidential;
    }

    /**
     * A redirect URI on localhost, its port the client's (RFC 8252, 7.3): allowed when the same URI without a port is
     * registered (Claude Code's metadata document: `http://localhost/callback`). league's validator ignores the port
     * for 127.0.0.1 and [::1] only
     *
     * @param string|null $uri The authorization request's
     */
    public function allowLocalhostPort(?string $uri): void
    {
        if ($uri === null || !preg_match('#^http://localhost:\d{1,5}(?=[/?]|$)#', $uri, $match)) {
            return;
        }
        $registered = (array) $this->redirectUri;
        if (in_array('http://localhost' . substr($uri, strlen($match[0])), $registered, true) && !in_array($uri, $registered, true)) {
            $this->redirectUri = [...$registered, $uri];
        }
    }

    /** @inheritDoc */
    public function supportsGrantType(string $grantType): bool
    {
        return in_array($grantType, ['authorization_code', 'refresh_token'], true);
    }
}
