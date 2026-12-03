<?php
/**
 * Class PersistentRefreshTokenGrant
 *
 * @package OAuth
 */

declare(strict_types=1);

namespace OAuth;

use DateInterval;
use DateTimeImmutable;
use Exception;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\RefreshTokenGrant;
use League\OAuth2\Server\RequestAccessTokenEvent;
use League\OAuth2\Server\RequestEvent;
use League\OAuth2\Server\RequestRefreshTokenEvent;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use LogicException;
use OAuth\Repositories\RefreshTokenRepository;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Class PersistentRefreshTokenGrant
 *
 * The refresh token grant: a public client's refresh token rotated (single use, league's), a client with a secret's
 * kept (Google's persistent linking): the same token returned, its expiry extended on each refresh. OAuth 2.1 allows it
 * for a confidential client, its secret checked on each refresh. Its stored expiry counts, not the one in the token
 * (the first); revoking the consent or deleting the client still stops it.
 *
 * @package OAuth
 */
final class PersistentRefreshTokenGrant extends RefreshTokenGrant
{

    /**
     * @param RefreshTokenRepository $refreshTokens
     */
    public function __construct(private readonly RefreshTokenRepository $refreshTokens)
    {
        parent::__construct($refreshTokens);
    }

    /**
     * @inheritDoc
     */
    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL
    ): ResponseTypeInterface {
        $client = $this->validateClient($request);
        $kept = $client->isConfidential();
        if ($kept && !$responseType instanceof TokenResponse) {
            throw new LogicException('A kept refresh token needs the TokenResponse');
        }
        $oldRefreshToken = $kept
            ? $this->validateKeptRefreshToken($request, $client->getIdentifier())
            : $this->validateOldRefreshToken($request, $client->getIdentifier());

        //--- The scopes: the original ones or fewer (league's)
        $scopes = $this->validateScopes(
            $this->getRequestParameter('scope', $request, implode(self::SCOPE_DELIMITER_STRING, $oldRefreshToken['scopes']))
        );
        foreach ($scopes as $scope) {
            if (!in_array($scope->getIdentifier(), $oldRefreshToken['scopes'], true)) {
                throw OAuthServerException::invalidScope($scope->getIdentifier());
            }
        }
        $userId = (string) $oldRefreshToken['user_id'];
        $scopes = $this->scopeRepository->finalizeScopes($scopes, $this->getIdentifier(), $client, $userId);

        //--- The previous access token revoked; a public client's refresh token too
        $this->accessTokenRepository->revokeAccessToken($oldRefreshToken['access_token_id']);
        if (!$kept && $this->revokeRefreshTokens) {
            $this->refreshTokenRepository->revokeRefreshToken($oldRefreshToken['refresh_token_id']);
        }

        $accessToken = $this->issueAccessToken($accessTokenTTL, $client, $userId, $scopes);
        $this->getEmitter()->emit(new RequestAccessTokenEvent(RequestEvent::ACCESS_TOKEN_ISSUED, $request, $accessToken));
        $responseType->setAccessToken($accessToken);

        if ($kept) {
            //--- The same refresh token, its expiry extended, its access token the new one (the next to revoke)
            $this->refreshTokens->extend(
                $oldRefreshToken['refresh_token_id'],
                $accessToken->getIdentifier(),
                (new DateTimeImmutable())->add($this->refreshTokenTTL)
            );
            /** @var TokenResponse $responseType */
            $responseType->keepRefreshToken((string) $this->getRequestParameter('refresh_token', $request));

            return $responseType;
        }

        $refreshToken = $this->issueRefreshToken($accessToken);
        if ($refreshToken !== null) {
            $this->getEmitter()->emit(new RequestRefreshTokenEvent(RequestEvent::REFRESH_TOKEN_ISSUED, $request, $refreshToken));
            $responseType->setRefreshToken($refreshToken);
        }

        return $responseType;
    }

    /**
     * A kept refresh token: league's checks, but its stored expiry (extended on each refresh) instead of the one in it,
     * and its latest access token instead of the first
     *
     * @param ServerRequestInterface $request
     * @param string $clientId
     *
     * @return array{client_id: string, refresh_token_id: string, access_token_id: string, scopes: list<string>, user_id: string|int, expire_time: int}
     *
     * @throws OAuthServerException
     */
    private function validateKeptRefreshToken(ServerRequestInterface $request, string $clientId): array
    {
        $encrypted = $this->getRequestParameter('refresh_token', $request) ?? throw OAuthServerException::invalidRequest('refresh_token');
        try {
            $data = json_decode($this->decrypt($encrypted), true, flags: JSON_THROW_ON_ERROR);
        } catch (Exception $e) {
            throw OAuthServerException::invalidRefreshToken('Cannot decrypt the refresh token', $e);
        }
        if (!is_array($data) || ($data['client_id'] ?? null) !== $clientId) {
            $this->getEmitter()->emit(new RequestEvent(RequestEvent::REFRESH_TOKEN_CLIENT_FAILED, $request));
            throw OAuthServerException::invalidRefreshToken('Token is not linked to client');
        }
        if ($this->refreshTokens->isRefreshTokenRevoked((string) $data['refresh_token_id'])) {
            throw OAuthServerException::invalidRefreshToken('Token has been revoked');
        }
        $accessTokenId = $this->refreshTokens->activeAccessToken((string) $data['refresh_token_id']);
        if ($accessTokenId === null) {
            throw OAuthServerException::invalidRefreshToken('Token has expired');
        }

        /** @var array{client_id: string, refresh_token_id: string, access_token_id: string, scopes: list<string>, user_id: string|int, expire_time: int} */
        return ['access_token_id' => $accessTokenId] + $data;
    }

}
