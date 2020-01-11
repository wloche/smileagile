<?php
/**
 * Class Entity
 *
 * @package Users
 */

namespace Users;

use Core\Exception\Range;
use Zend\Permissions\Acl\ProprietaryInterface;
use Zend\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entity
 *
 * @package Users
 */
class Entity extends \Core\DatabaseEntity implements ResourceInterface, ProprietaryInterface
{
    /** @var string Obfuscated Hash */
    private const OBFUSCATED_HASH = '######';

    /** @var int user_id */
    protected $user_id;
    /** @var string uuid */
    protected $uuid;

    /** @var string email */
    protected $email;
    /** @var string firstname */
    protected $firstname;
    /** @var string middlename */
    protected $middlename;
    /** @var string lastname */
    protected $lastname;

    /** @var string plan */
    protected $plan;
    /** @var string plan_expires */
    protected $plan_expires;

    /** @var bool is_email_validated */
    protected $is_email_validated;
    /** @var bool is_active */
    protected $is_active;

    /** @var string hash */
    protected $hash;

    /** @var string created_on */
    protected $created_on;
    /** @var string updated_on */
    protected $updated_on;
    /** @var string validated_on */
    protected $validated_on;

    /** @var array Mandatory attributes */
    protected static $mandatoryAttributes = [
        'email',
        'firstname',
        'lastname',
        'plan'
    ];

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     *
     * @throws Range On missing mandatory attributes
     */
    public function __construct(array $data)
    {
        foreach (static::$mandatoryAttributes as $attribute) {
            if (!isset($data[$attribute])) {
                throw new Range("'$attribute' is mandatory");
            }
        }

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

        $this->email      = $data['email'];
        $this->firstname  = $data['firstname'];
        $this->middlename = $data['middlename'] ?? '';
        $this->lastname   = $data['lastname'];

        $this->plan         = $data['plan'];
        $this->plan_expires = $data['plan_expires'];

        $this->is_email_validated = (bool) ($data['is_email_validated'] ?? false);
        $this->is_active =          (bool) ($data['is_active'] ?? false);

        $this->hash  = $data['hash'] ?? '';

        $this->created_on   = $data['created_on']   ?? '';
        $this->updated_on   = $data['updated_on']   ?? '';
        $this->validated_on = $data['validated_on'] ?? '';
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
     * Get firstname
     * @return string
     */
    public function getFirstname(): string
    {
        return $this->firstname;
    }
    /**
     * Get middlename
     * @return string
     */
    public function getMiddlename(): ?string
    {
        return $this->middlename;
    }
    /**
     * Get lastname
     * @return string
     */
    public function getLastname(): string
    {
        return $this->lastname;
    }


    /**
     * Get plan
     * @return string
     */
    public function getPlan(): string
    {
        return $this->plan;
    }
    /**
     * Get plan_expires
     * @return string
     */
    public function getPlanExpires(): ?string
    {
        return $this->plan_expires;
    }

    /**
     * Get is_email_validated
     * @return string
     */
    public function getIsEmailValidated(): string
    {
        return $this->is_email_validated;
    }
    /**
     * Get is_active
     * @return string
     */
    public function getIsActive(): string
    {
        return $this->is_active;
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
     * Get created_on
     * @return string
     */
    public function getCreatedOn(): string
    {
        return $this->created_on;
    }

    /**
     * Get updated_on
     * @return string
     */
    public function getUpdatedOn(): string
    {
        return $this->updated_on;
    }

    /**
     * Get validated_on
     * @return string
     */
    public function getValidatedOn(): string
    {
        return $this->validated_on;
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
        //var_dump($password, $hash);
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

                    'email'      => $this->getEmail(),
                    'firstname'  => $this->getFirstname(),
                    'middlename' => $this->getMiddlename(),
                    'lastname'   => $this->getLastname(),

                    'plan'         => $this->getPlan(),
                    'plan_expires' => $this->getPlanExpires(),

                    'is_email_validated' => $this->getIsEmailValidated(),
                    'is_active'          => $this->getIsActive(),

                    'hash' => $this->getHash()
                ]
            );
    }

    /**
     * @inheritDoc
     */
    public function getOwnerId()
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return 'users';
    }
}
