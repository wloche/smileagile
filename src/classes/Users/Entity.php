<?php
/**
 * Class Entity
 *
 * @package Users
 */

namespace Users;

use Core\Exception\Conflict;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime as RuntimeException;
use Core\Exception\Env     as EnvException;

use Core\Locale;
use Core\Settings;
use DateInterval;
use DateTime;
use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entity
 *
 * @package Users
 */
class Entity extends \Core\DatabaseEntity implements ResourceInterface, ProprietaryInterface
{

    /**
     * @var string[] Never sent to a client ({@see \Core\Entity::toPublicJson()}): the password hash; the uuid, token of
     * the email validation and password reset links; the api_key
     */
    public const SECRET_FIELDS = ['hash', 'uuid', 'api_key'];

    /** @var string Hashing algorithm */
    private const HASHING_ALGORITHM = 'sha256';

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
    /** @var string language */
    protected $language;

    /** @var string plan */
    protected $plan;
    /** @var string|null plan_expires */
    protected $plan_expires;

    /** @var int is_email_validated */
    protected $is_email_validated;
    /** @var int is_active */
    protected $is_active;

    /** @var string hash */
    protected $hash;
    /** @var string api_key */
    protected $api_key;

    /** @var string created_on */
    protected $created_on;
    /** @var string updated_on */
    protected $updated_on;
    /** @var string validated_on */
    protected $validated_on;
    /** @var string connected_on */
    protected $connected_on;
    /** @var string|null auto_activated_on: a Google Workspace sign-up activated at once (Users\Activation) */
    protected $auto_activated_on;
    /** @var string|null confirmed_on: an auto-activated account confirmed by an administrator, its quota lifted */
    protected $confirmed_on;

    /** @var int is_sharing_teams_with_peers */
    protected $is_sharing_teams_with_peers;
    /** @var int is_sharing_teams_across_org */
    protected $is_sharing_teams_across_org;

    /** @var array Mandatory attributes */
    protected static $mandatoryAttributes = [
        'email',
        'firstname',
        'lastname'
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

        //--- no id if we're creating
        if (isset($data['user_id'])) {
            $this->user_id = (int) $data['user_id'];
        }

        //--- Create also a UUID if needed
        if (!array_key_exists('uuid', $data)) {
            $this->uuid = $this->generateUuid();
        } else {
            $this->uuid = $data['uuid'];
        }

        //--- Create also a api_key if needed
        if (!array_key_exists('api_key', $data)) {
            $this->api_key = $this->generateUuid();
        } else {
            $this->api_key = $data['api_key'];
        }

        $this->email      = $data['email'];
        $this->firstname  = $data['firstname'];
        $this->middlename = $data['middlename'] ?? '';
        $this->lastname   = $data['lastname'];
        $this->language   = $data['language'] ?? Locale::DEFAULT_LOCALE;

        $this->plan         = $data['plan'] ?? 'beta';
        $this->plan_expires = $data['plan_expires'] ?? null;

        $this->setIsEmailValidated($data['is_email_validated'] ?? 0);
        $this->setIsActive($data['is_active'] ?? 0);

        $this->hash  = $data['hash'] ?? '';

        $this->created_on   = $data['created_on']   ?? '';
        $this->updated_on   = $data['updated_on']   ?? '';
        $this->validated_on = $data['validated_on'] ?? '';
        $this->connected_on = $data['connected_on'] ?? '';
        $this->auto_activated_on = $data['auto_activated_on'] ?? null;
        $this->confirmed_on      = $data['confirmed_on'] ?? null;

        $this->is_sharing_teams_with_peers = (int) (bool) ($data['is_sharing_teams_with_peers'] ?? false);
        $this->is_sharing_teams_across_org = (int) (bool) ($data['is_sharing_teams_across_org'] ?? false);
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
     * Set user_id (the primary key)
     * @param int $user_id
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
     * Get api_key
     * @return string
     */
    public function getApiKey(): string
    {
        return $this->api_key;
    }

    /**
     * Set email
     * @param string $email
     * @return self
     */
    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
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
     * Set firstname
     * @param string $firstname
     * @return self
     */
    public function setFirstname(string $firstname): self
    {
        $this->firstname = $firstname;
        return $this;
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
     * Set firstname
     * @param string $firstname
     * @return self
     */
    public function setMiddlename(string $middlename): self
    {
        $this->middlename = $middlename;
        return $this;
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
     * Set lastname
     * @param string $lastname
     * @return self
     */
    public function setLastname(string $lastname): self
    {
        $this->lastname = $lastname;
        return $this;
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
     * Set language
     * @param string $language
     * @return self
     */
    public function setLanguage(string $language): self
    {
        $this->language = $language;
        return $this;
    }
    /**
     * Get language
     * @return string
     */
    public function getLanguage(): ?string
    {
        return $this->language ?? Locale::DEFAULT_LOCALE;
    }

    /**
     * Set plan
     * @param string $plan
     * @return self
     */
    public function setPlan(string $plan): self
    {
        $this->plan = $plan;
        return $this;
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
     * Set plan_expires
     * @param string $plan_expires
     * @return self
     */
    public function setPlanExpires(?string $plan_expires): self
    {
        $this->plan_expires = $plan_expires;
        return $this;
    }
    /**
     * Get plan_expires
     * @return string
     */
    public function getPlanExpires(): ?string
    {
        return $this->plan_expires ?? null;
    }

    /**
     * Set is_email_validated
     * @param int $is_email_validated
     * @return self
     */
    public function setIsEmailValidated($is_email_validated): self
    {
        $this->is_email_validated = (int) (bool) $is_email_validated;
        return $this;
    }
    /**
     * Get is_email_validated
     * @return int
     */
    public function getIsEmailValidated(): int
    {
        return (int) (bool) $this->is_email_validated;
    }
    /**
     * Set is_active
     * @param int $is_active
     * @return self
     */
    public function setIsActive($is_active): self
    {
        $this->is_active = (int) (bool) $is_active;
        return $this;
    }
    /**
     * Get is_active
     * @return int
     */
    public function getIsActive(): int
    {
        return (int) (bool) $this->is_active;
    }

    /**
     * Get hash
     * @return string
     */
    public function getHash(): string
    {
        return $this->hash;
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
     * Is updated_on expired?
     * i.e. The user passed the `token->expiration`
     * @return bool
     * @throws \Exception
     */
    public function isUpdatedOnExpired(): bool
    {
        $updatedOn = new DateTime($this->getUpdatedOn());
        $now = new DateTime();
        return $updatedOn < $now->sub(new DateInterval(Settings::getInstance()->token->expiration));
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
     * Get connected_on
     * @return string
     */
    public function getConnectedOn(): string
    {
        return $this->connected_on;
    }

    /**
     * When the account was auto-activated (a Google Workspace sign-up), null otherwise
     * @return string|null
     */
    public function getAutoActivatedOn(): ?string
    {
        return $this->auto_activated_on;
    }

    /**
     * When an administrator confirmed the auto-activated account, null otherwise
     * @return string|null
     */
    public function getConfirmedOn(): ?string
    {
        return $this->confirmed_on;
    }

    /**
     * Auto-activated, not confirmed yet: its quota applies (Users\Limits)
     * @return bool
     */
    public function isAwaitingConfirmation(): bool
    {
        return $this->auto_activated_on !== null && $this->confirmed_on === null;
    }

    /**
     * Get is_sharing_teams_with_peers
     * @return string
     */
    public function getIsSharingTeamsWithPeers(): int
    {
        return (int) ($this->is_sharing_teams_with_peers && !$this->isRestrictedEmail());
    }

    /**
     * Set is_sharing_teams_with_peers
     * @param int $is_sharing_teams_with_peers
     * @return string
     * @throws Conflict
     */
    public function setIsSharingTeamsWithPeers($is_sharing_teams_with_peers): self
    {
        if ($this->isRestrictedEmail() && $is_sharing_teams_with_peers) {
            throw new Conflict("Cannot share teams with peers due to email restriction");
        }
        $this->is_sharing_teams_with_peers = (int) (bool) $is_sharing_teams_with_peers;
        return $this;
    }

    /**
     * Get is_sharing_teams_across_org
     * @return string
     */
    public function getIsSharingTeamsAcrossOrg(): int
    {
        return (int) ($this->is_sharing_teams_across_org && !$this->isRestrictedEmail());
    }

    /**
     * Set is_sharing_teams_across_org
     * @param int $is_sharing_teams_across_org
     * @return string
     * @throws Conflict
     */
    public function setIsSharingTeamsAcrossOrg($is_sharing_teams_across_org): self
    {
        if ($this->isRestrictedEmail() && $is_sharing_teams_across_org) {
            throw new Conflict("Cannot share teams across org due to email restriction");
        }
        $this->is_sharing_teams_across_org = (int) (bool) $is_sharing_teams_across_org;
        return $this;
    }


    /**
     * Get name (shortcut for first + middle + last)
     * @return string
     */
    public function getName(): string
    {
        return $this->getFirstname() . ' ' . $this->getMiddlename() . ' ' . $this->getLastname();
    }

    /**
     * Get the domain name of the user's email
     * @return string
     */
    public function getDomainName(): string
    {
        return substr(strrchr($this->getEmail(), "@"), 1);
    }

    /**
     * Is the restricted Domain Name for co-ownership
     * @uses \Ownership\Rules
     * @return bool
     */
    public function isRestrictedEmail(): bool
    {
        return \Ownership\Rules::isRestrictedDomainNames($this->getEmail());
    }

    /**
     * Has the user a password? Not after a sign up with a social login, until set with Forgotten password
     *
     * @return bool
     */
    public function hasPassword(): bool
    {
        return (string) $this->hash !== '';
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
     * @throws EnvException
     * @throws RuntimeException
     */
    public function checkPassword($password): bool
    {
        $pepper = \Core\Env::getPwdPepper();
        $pwdPeppered = hash_hmac(self::HASHING_ALGORITHM, $password, $pepper);
        if ($pwdPeppered === false) {
            throw new RuntimeException('Cannot pepper the password');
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
     * @throws RuntimeException
     * @throws EnvException
     */
    public function computeHash($password): void
    {
        $pepper = \Core\Env::getPwdPepper();
        $pwdPeppered = hash_hmac(self::HASHING_ALGORITHM, $password, $pepper);
        if ($pwdPeppered === false) {
            throw new RuntimeException('Cannot pepper the password');
        }

        $hash = password_hash($pwdPeppered, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new RuntimeException('Cannot compute the hash');
        }
        $this->hash = $hash;
    }

    /**
     * Reset the UUID
     * @return self
     */
    public function resetUuid(): self
    {
        $user = clone $this;
        $user->uuid = $this->generateUuid();
        return $user;
    }

    /**
     * Kinda a generic setter... for 'is_active' only!
     *
     * @param string $k
     * @param $v
     *
     * @throws NotImplemented
     */
    public function set(string $k, $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'is_active':
                $this->setIsActive($v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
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
                    'api_key'   => $this->getApiKey(),

                    'email'      => $this->getEmail(),
                    'firstname'  => $this->getFirstname(),
                    'middlename' => $this->getMiddlename(),
                    'lastname'   => $this->getLastname(),
                    'language'   => $this->getLanguage(),

                    'plan'         => $this->getPlan(),
                    'plan_expires' => $this->getPlanExpires(),

                    'is_email_validated' => $this->getIsEmailValidated(),
                    'is_active'          => $this->getIsActive(),

                    'hash' => $this->getHash(),

                    'is_sharing_teams_with_peers' => $this->getIsSharingTeamsWithPeers(),
                    'is_sharing_teams_across_org' => $this->getIsSharingTeamsAcrossOrg(),
                ]
            );
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): \Core\Entity
    {
        $newEntity = clone $this;

        if (array_key_exists('email', $values)) {
            $newEntity->setEmail($values['email']);
        }

        $newEntity
//            ->setEmail($values['email'])
            ->setFirstname($values['firstname'])
            ->setMiddlename($values['middlename'] ?? '')
            ->setLastname($values['lastname'])
            ->setLanguage($values['language'])
//            ->setPlan($values['plan'])
//            ->setPlanExpires($values['plan_expires'] ?? null)
//            ->setIsActive($values['is_active'])
//            ->setIsEmailValidated($values['is_email_validated'])
            ->setIsSharingTeamsWithPeers($values['is_sharing_teams_with_peers'])
            ->setIsSharingTeamsAcrossOrg($values['is_sharing_teams_across_org'])
        ;

        return $newEntity;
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
