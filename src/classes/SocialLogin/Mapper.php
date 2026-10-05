<?php
/**
 * Class Mapper
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

/**
 * Class Mapper
 *
 * The identities (`user_identity`): a provider's account linked to a SmileAgile user, identified by the provider's
 * subject (`sub`), never by the email. One per provider and per user.
 *
 * Plain arrays: `user_identity_id`, `user_id`, `provider`, `subject`, `email`, `created_on`, `last_used_on`
 *
 * @package SocialLogin
 */
final class Mapper
{

    /** @var string Columns */
    private const COLUMNS = 'user_identity_id, user_id, provider, subject, email, created_on, last_used_on';

    /**
     * @param \PDO $db
     */
    public function __construct(private \PDO $db)
    {
    }

    /**
     * The identity of a provider's account
     *
     * @param string $provider
     * @param string $subject
     *
     * @return array|null
     */
    public function getByProviderSubject(string $provider, string $subject): ?array
    {
        $stmt = $this->db->prepare('select ' . self::COLUMNS . ' from user_identity where provider = :provider and subject = :subject');
        $stmt->execute(['provider' => $provider, 'subject' => $subject]);
        $identity = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $identity === false ? null : self::cast($identity);
    }

    /**
     * The identities of a user
     *
     * @param int $userId
     *
     * @return array[] By provider
     */
    public function getByUserId(int $userId): array
    {
        $stmt = $this->db->prepare('select ' . self::COLUMNS . ' from user_identity where user_id = :user_id order by provider');
        $stmt->execute(['user_id' => $userId]);

        $identities = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $identity) {
            $identities[$identity['provider']] = self::cast($identity);
        }

        return $identities;
    }

    /**
     * Link a provider's account to a user
     *
     * @param int $userId
     * @param string $provider
     * @param string $subject
     * @param string|null $email
     *
     * @return int The identity's ID
     *
     * @throws \PDOException Already linked: to this user (this provider) or to another one (this subject)
     */
    public function create(int $userId, string $provider, string $subject, ?string $email): int
    {
        $this->db->prepare('insert into user_identity (user_id, provider, subject, email, last_used_on)
            values (:user_id, :provider, :subject, :email, now())')
            ->execute(['user_id' => $userId, 'provider' => $provider, 'subject' => $subject, 'email' => $email]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * A sign in with this identity: when, and the provider's current email
     *
     * @param int $identityId
     * @param string|null $email
     */
    public function touch(int $identityId, ?string $email): void
    {
        $this->db->prepare('update user_identity set last_used_on = now(), email = coalesce(:email, email)
            where user_identity_id = :id')
            ->execute(['id' => $identityId, 'email' => $email]);
    }

    /**
     * Unlink a provider from a user
     *
     * @param int $userId
     * @param string $provider
     *
     * @return bool Was it linked?
     */
    public function delete(int $userId, string $provider): bool
    {
        $stmt = $this->db->prepare('delete from user_identity where user_id = :user_id and provider = :provider');
        $stmt->execute(['user_id' => $userId, 'provider' => $provider]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array $identity
     *
     * @return array
     */
    private static function cast(array $identity): array
    {
        $identity['user_identity_id'] = (int) $identity['user_identity_id'];
        $identity['user_id'] = (int) $identity['user_id'];

        return $identity;
    }

}
