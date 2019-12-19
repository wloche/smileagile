<?php
/**
 * Class Entity
 *
 * @package Users
 */

namespace Users;

/**
 * Class Entity
 *
 * @package Users
 */
class Entity extends \Core\DatabaseEntity
{
    /** @var string Obfuscated Hash */
    private const OBFUSCATED_HASH = '######';

    /** @var int user_id */
    protected $user_id;
    /** @var string uuid */
    protected $uuid;
    /** @var string email */
    protected $email;
    /** @var string hash */
    protected $hash;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     */
    public function __construct(array $data)
    {
        // no id if we're creating
        if (isset($data['user_id'])) {
            $this->user_id = (int) $data['user_id'];
        }

        if (!array_key_exists('uuid', $data)) {
            try {
                $this->uuid = bin2hex(random_bytes(18));
            } catch (\Exception $e) {
                $this->uuid = uniqid('', true);
            }
        } else {
            $this->uuid = $data['uuid'];
        }

        $this->email = $data['email'];
        $this->hash  = $data['hash'];
    }

    /**
     * Set primary key (user_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setUserId($id);
    }

    /**
     * Set survey_id (the primary key)
     * @param int $survey_id
     */
    public function setUserId($user_id): void
    {
        $this->user_id = (int) $user_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getUserId();
    }

    /**
     * Get user_id
     * @return int
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * Get uuid
     * @return string
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * Get email
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Get hash
     * @return string
     */
    public function getHash(): string
    {
        if (\Core\Env::isDev()) {
            return $this->hash;
        }
        return self::OBFUSCATED_HASH;
    }

    /**
     * Check the password against the hash
     *
     * @see https://www.php.net/manual/en/function.password-hash.php#124138
     *
     * @param $password
     *
     * @return bool
     *
     * @throws \Core\Exception\Env
     * @throws \Core\Exception\Runtime
     */
    public function checkPassword($password): bool
    {
        $pepper = \Core\Env::getPwdPepper();
        $pwdPeppered = hash_hmac('sha256', $password, $pepper);
        if ($pwdPeppered === false) {
            throw new \Core\Exception\Runtime('Cannot pepper the password');
        }

        return password_verify($pwdPeppered, $this->hash);
    }

    /**
     * Compute the hash for a given password
     *
     * @see https://www.php.net/manual/en/function.password-hash.php#124138
     *
     * @param $password
     *
     * @throws \Core\Exception\Runtime
     * @throws \Core\Exception\Env
     */
    public function computeHash($password): void
    {
        $pepper = \Core\Env::getPwdPepper();
        $pwdPeppered = hash_hmac('sha256', $password, $pepper);
        if ($pwdPeppered === false) {
            throw new \Core\Exception\Runtime('Cannot pepper the password');
        }

        $hash = password_hash($pwdPeppered, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new \Core\Exception\Runtime('Cannot compute the hash');
        }
        var_dump($password, $hash);
        $this->hash = $hash;
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true, array $cols = []): array
    {
        return
            array_merge(
                $includeKey ? ['user_id' => $this->getUserId()] : [],
                [
                    'uuid'      => $this->getUuid(),
                    'email'     => $this->getEmail(),
                    'hash'      => $this->getHash()
                ]
            );
    }

}
