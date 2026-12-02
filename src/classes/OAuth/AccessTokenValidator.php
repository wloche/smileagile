<?php
/**
 * Class AccessTokenValidator
 *
 * @package OAuth
 */

declare(strict_types=1);

namespace OAuth;

use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use League\OAuth2\Server\AuthorizationValidators\BearerTokenValidator;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use OAuth\Entities\AccessToken;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Class AccessTokenValidator
 *
 * The access tokens sent to /mcp: league's checks (the signature, the dates, the revocation), then the token must have
 * been issued for this server (RFC 8707): its issuer this authorization server, its audience the MCP server. Its client
 * from its `client_id` claim (league's from the audience)
 *
 * @package OAuth
 */
final class AccessTokenValidator extends BearerTokenValidator
{

    /**
     * @param AccessTokenRepositoryInterface $accessTokenRepository
     * @param string $issuer The authorization server's, as the request reached it (f.e. https://www.smileagile.io)
     */
    public function __construct(AccessTokenRepositoryInterface $accessTokenRepository, private readonly string $issuer)
    {
        parent::__construct($accessTokenRepository);
    }

    /**
     * @inheritDoc
     *
     * @throws OAuthServerException Not issued for this server
     */
    public function validateAuthorization(ServerRequestInterface $request): ServerRequestInterface
    {
        $request = parent::validateAuthorization($request);

        //--- Signed and valid: its claims read again, as league keeps them to itself
        $jwt = trim((string) preg_replace('/^\s*Bearer\s/i', '', $request->getHeaderLine('authorization')));
        $token = (new Parser(new JoseEncoder()))->parse($jwt);
        if (!$token instanceof UnencryptedToken) {
            throw OAuthServerException::accessDenied('Access token is not an instance of UnencryptedToken');
        }

        //--- Issued before the issuer and the audience (an hour at most, the access tokens' lifetime): its client in its
        // audience, as league reads it
        if (!$token->claims()->has('iss')) {
            return $request;
        }

        if (!$token->hasBeenIssuedBy($this->issuer) || !$token->isPermittedFor(AccessToken::audience($this->issuer))) {
            throw OAuthServerException::accessDenied('Access token not issued for this server');
        }
        $clientId = $token->claims()->get(AccessToken::CLAIM_CLIENT_ID);
        if (!is_string($clientId) || $clientId === '') {
            throw OAuthServerException::accessDenied('Access token without its client');
        }

        return $request->withAttribute('oauth_client_id', $clientId);
    }

}
