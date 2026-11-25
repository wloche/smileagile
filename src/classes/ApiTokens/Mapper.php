<?php
/**
 * Class Mapper
 *
 * @package ApiTokens
 */

declare(strict_types=1);

namespace ApiTokens;

use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Core\Exception\Unprocessable;

/**
 * Class Mapper
 *
 * Personal access tokens. The dates are compared in the database (`NOW()`), never in PHP.
 *
 * @package ApiTokens
 */
class Mapper extends \Core\Mapper
{

    /** Columns returned to build an {@see Entity}: never the hash. Expired: compared in the database */
    private const string COLUMNS = 'api_token_id, user_id, name, token_prefix, scope, oauth_client_id, expires_on, last_used_on, revoked_on,
        created_on, expires_on <= NOW() as is_expired';

    /** Prefix shown for an OAuth consent: it has no usable token value */
    public const string OAUTH_PREFIX = 'OAuth';

    /** Days an OAuth consent lasts: the user consents again after */
    public const int OAUTH_EXPIRATION_DAYS = 90;

    /** The rate limit's window, in seconds: its requests counted from the first one ({@see recordUse()}) */
    public const int RATE_WINDOW_SECONDS = 60;

    /**
     * Create a token
     *
     * @param int $userId
     * @param string $name
     * @param string $scope One of {@see Entity::SCOPES}
     * @param int $expiresInDays 1 to {@see Entity::MAX_EXPIRATION_DAYS}
     *
     * @return array{entity: Entity, token: string} The token is only available here, it isn't stored
     *
     * @throws Range
     * @throws Runtime
     * @throws \Random\RandomException
     */
    public function create(int $userId, string $name, string $scope, int $expiresInDays): array
    {
        $generated = Entity::generate();

        $sql = 'insert into api_token (user_id, name, token_hash, token_prefix, scope, expires_on)
            values (:user_id, :name, :token_hash, :token_prefix, :scope, NOW() + INTERVAL :days DAY)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            'user_id'      => $userId,
            'name'         => $name,
            'token_hash'   => $generated['hash'],
            'token_prefix' => $generated['prefix'],
            'scope'        => $scope,
            'days'         => $expiresInDays,
        ]);
        if (!$result) {
            throw new Runtime('Cannot create the token');
        }

        return [
            'entity' => $this->getByIdForUser((int) $this->db->lastInsertId(), $userId),
            'token'  => $generated['token'],
        ];
    }

    /**
     * Tokens of a user, the most recent first
     *
     * @param int $userId
     *
     * @return Entity[]
     *
     * @throws Range
     */
    public function getByUserId(int $userId): array
    {
        $stmt = $this->db->prepare('select ' . self::COLUMNS . ' from api_token
            where user_id = :user_id
            order by created_on desc, api_token_id desc');
        $stmt->execute(['user_id' => $userId]);

        $entities = [];
        while ($row = $stmt->fetch()) {
            $entities[] = new Entity($row);
        }

        return $entities;
    }

    /**
     * One token of a user
     *
     * @param int $id
     * @param int $userId
     *
     * @return Entity
     *
     * @throws NotFound Unknown, or belongs to another user
     * @throws Range
     */
    public function getByIdForUser(int $id, int $userId): Entity
    {
        $stmt = $this->db->prepare('select ' . self::COLUMNS . ' from api_token
            where api_token_id = :id and user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        $row = $stmt->fetch();
        if ($row === false) {
            throw new NotFound("Token #$id not found");
        }

        return new Entity($row);
    }

    /**
     * The token matching a plain value, if it can be used: not revoked, not expired
     *
     * @param string $token Plain value, as sent by the client
     *
     * @return Entity|null null if unknown, revoked or expired
     *
     * @throws Range
     */
    public function getActiveByToken(#[\SensitiveParameter] string $token): ?Entity
    {
        $stmt = $this->db->prepare('select ' . self::COLUMNS . ' from api_token
            where token_hash = :token_hash and oauth_client_id is null and revoked_on is null and expires_on > NOW()
              and user_id in (select user_id from user where is_active = 1)');
        $stmt->execute(['token_hash' => Entity::hash($token)]);

        $row = $stmt->fetch();

        return ($row === false) ? null : new Entity($row);
    }

    /**
     * An OAuth consent that can be used (not revoked, not expired)
     *
     * @param int $id
     * @param string $clientId The client of the access token: must be the consent's one
     *
     * @return Entity|null
     *
     * @throws Range
     */
    public function getActiveConsent(int $id, string $clientId): ?Entity
    {
        $stmt = $this->db->prepare('select ' . self::COLUMNS . ' from api_token
            where api_token_id = :id and oauth_client_id = :client_id and revoked_on is null and expires_on > NOW()
              and user_id in (select user_id from user where is_active = 1)');
        $stmt->execute(['id' => $id, 'client_id' => $clientId]);

        $row = $stmt->fetch();

        return ($row === false) ? null : new Entity($row);
    }

    /**
     * The user's consent to a client: the active one, updated, or a new one
     *
     * Its token value is random and never shown: only the OAuth tokens issued for it are usable.
     *
     * @param int $userId
     * @param string $clientId
     * @param string $name The client's name
     * @param string $scope
     *
     * @return int api_token_id
     *
     * @throws \Random\RandomException
     */
    public function consent(int $userId, string $clientId, string $name, string $scope): int
    {
        $stmt = $this->db->prepare('select api_token_id from api_token
            where user_id = :user_id and oauth_client_id = :client_id and revoked_on is null and expires_on > NOW()
            order by api_token_id desc limit 1');
        $stmt->execute(['user_id' => $userId, 'client_id' => $clientId]);
        $id = $stmt->fetchColumn();

        if ($id !== false) {
            $this->db->prepare('update api_token set scope = :scope, name = :name, updated_on = NOW() where api_token_id = :id')
                ->execute(['scope' => $scope, 'name' => $name, 'id' => $id]);

            return (int) $id;
        }

        $this->db->prepare('insert into api_token (user_id, name, token_hash, token_prefix, scope, oauth_client_id, expires_on)
                values (:user_id, :name, :token_hash, :token_prefix, :scope, :client_id, NOW() + INTERVAL :days DAY)')
            ->execute([
                'user_id'      => $userId,
                'name'         => $name,
                'token_hash'   => Entity::generate()['hash'],
                'token_prefix' => self::OAUTH_PREFIX,
                'scope'        => $scope,
                'client_id'    => $clientId,
                'days'         => self::OAUTH_EXPIRATION_DAYS,
            ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Number of personal access tokens a user can still use (not revoked, not expired); not the OAuth consents
     *
     * @param int $userId
     *
     * @return int
     */
    public function countActiveByUserId(int $userId): int
    {
        $stmt = $this->db->prepare('select count(*) from api_token
            where user_id = :user_id and oauth_client_id is null and revoked_on is null and expires_on > NOW()');
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Record a use of the token: `last_used_on`, and the number of requests in the current window
     * ({@see RATE_WINDOW_SECONDS})
     *
     * @param int $id
     *
     * @return int Number of requests in the current window, this one included
     */
    public function recordUse(int $id): int
    {
        // MySQL evaluates the assignments left to right: rate_window_start is reset last
        $stmt = $this->db->prepare('update api_token set
                rate_window_count = if(rate_window_start is null or rate_window_start <= NOW() - INTERVAL :window1 SECOND, 1, rate_window_count + 1),
                rate_window_start = if(rate_window_start is null or rate_window_start <= NOW() - INTERVAL :window2 SECOND, NOW(), rate_window_start),
                last_used_on = NOW()
            where api_token_id = :id');
        $stmt->execute(['id' => $id, 'window1' => self::RATE_WINDOW_SECONDS, 'window2' => self::RATE_WINDOW_SECONDS]);

        $stmt = $this->db->prepare('select rate_window_count from api_token where api_token_id = :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * The seconds left in the token's current window: when its requests are accepted again, over the limit
     *
     * @param int $id
     *
     * @return int 1 at least
     */
    public function getRateWindowSecondsLeft(int $id): int
    {
        $stmt = $this->db->prepare('select greatest(1, :window - timestampdiff(SECOND, rate_window_start, NOW()))
            from api_token where api_token_id = :id');
        $stmt->execute(['id' => $id, 'window' => self::RATE_WINDOW_SECONDS]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Revoke all the user's personal access tokens and OAuth consents (their OAuth tokens follow), f.e. on deactivation:
     * reactivated, the user creates new ones and reconnects the connectors
     *
     * @param int $userId
     *
     * @return int How many were active
     */
    public function revokeAllByUserId(int $userId): int
    {
        $stmt = $this->db->prepare('update api_token set revoked_on = NOW(), updated_on = NOW()
            where user_id = :user_id and revoked_on is null');
        $stmt->execute(['user_id' => $userId]);

        return $stmt->rowCount();
    }

    /**
     * Renew a token of a user, in a transaction: the old one revoked (active or expired: renewed, it no longer needs
     * attention), a new one with its name and access, the default expiration; the active tokens' limit checked once the
     * old one is revoked
     *
     * @param Entity $token The old one, its user's: not revoked, not an OAuth connection (the caller checks)
     * @param int $maxActive The active tokens' limit
     *
     * @return array{entity: Entity, token: string} The new one, its value (shown only once)
     *
     * @throws Unprocessable The limit reached
     * @throws Runtime
     * @throws Range
     * @throws \Random\RandomException
     */
    public function renew(Entity $token, int $maxActive): array
    {
        $this->db->beginTransaction();
        try {
            $this->revoke($token->getId(), $token->getUserId());
            if ($this->countActiveByUserId($token->getUserId()) >= $maxActive) {
                throw new Unprocessable("Too many active tokens: $maxActive maximum, revoke one first");
            }
            $renewed = $this->create($token->getUserId(), $token->getName(), $token->getScope(), Entity::DEFAULT_EXPIRATION_DAYS);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $renewed;
    }

    /**
     * Revoke a token of a user
     *
     * @param int $id
     * @param int $userId
     *
     * @throws NotFound Unknown, already revoked, or belongs to another user
     */
    public function revoke(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('update api_token set revoked_on = NOW(), updated_on = NOW()
            where api_token_id = :id and user_id = :user_id and revoked_on is null');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        if ($stmt->rowCount() !== 1) {
            throw new NotFound("Token #$id not found or already revoked");
        }
    }

}
