<?php
/**
 * Class Entity
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

use Core\Exception\Conflict;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Env     as EnvException;

use Core\Locale;
use Core\Settings;
use DateInterval;
use DateTime;
use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Users
 */
#[OAS\Schema(
    schema: 'User',
    required: ['user_id', 'email', 'firstname', 'lastname'],
    properties: [
        new OAS\Property(property: 'user_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email')),
        new OAS\Property(property: 'firstname', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'middlename', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'lastname', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'language', schema: new OAS\Schema(type: ['string', 'null'], enum: [...self::LANGUAGES, null])),
        new OAS\Property(property: 'plan', schema: new OAS\Schema(type: 'string', example: 'beta')),
        new OAS\Property(property: 'plan_expires', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
        new OAS\Property(property: 'is_email_validated', schema: new OAS\Schema(type: 'integer', enum: [0, 1])),
        new OAS\Property(property: 'is_active', schema: new OAS\Schema(type: 'integer', enum: [0, 1], description: 'Activated by an administrator')),
        new OAS\Property(property: 'is_sharing_teams_with_peers', schema: new OAS\Schema(type: 'integer', enum: [0, 1])),
        new OAS\Property(property: 'is_sharing_teams_across_org', schema: new OAS\Schema(type: 'integer', enum: [0, 1])),
    ],
)]
#[OAS\Schema(
    schema: 'Profile',
    required: ['firstname', 'lastname'],
    properties: [
        new OAS\Property(property: 'firstname', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'middlename', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'lastname', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'language', schema: new OAS\Schema(type: 'string', enum: self::LANGUAGES)),
        new OAS\Property(property: 'is_sharing_teams_with_peers', schema: new OAS\Schema(type: 'boolean')),
        new OAS\Property(property: 'is_sharing_teams_across_org', schema: new OAS\Schema(type: 'boolean')),
    ],
)]
#[OAS\Schema(
    schema: 'Credentials',
    required: ['email', 'password'],
    properties: [
        new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string', format: 'email')),
        new OAS\Property(property: 'password', schema: new OAS\Schema(type: 'string', format: 'password')),
    ],
)]
#[OAS\Schema(
    schema: 'AccountWorkflow',
    description: 'The account not usable yet: its email to validate, or its activation awaited',
    properties: [new OAS\Property(property: 'location', schema: new OAS\Schema(type: 'string', example: '/views/users/account-workflow/9f3c2a7e5b1d4c8a0e6f2b9d7a1c3e5f8b0d'))],
)]
class Entity extends \Core\DatabaseEntity implements ResourceInterface, ProprietaryInterface
{

    /**
     * @var string[] Never sent to a client ({@see \Core\Entity::toPublicJson()}): the password hash; the uuid, token of
     * the email validation and password reset links
     */
    public const array SECRET_FIELDS = ['hash', 'uuid'];

    /** Hashing algorithm */
    private const string HASHING_ALGORITHM = 'sha256';

    /** The app's languages, a profile's (My Profile, the footer's switch); the vote page's others: the voters' only */
    public const array LANGUAGES = ['en-US', 'fr-FR'];

    /** The themes a user can pick (the footer's switch); none: the system's */
    public const array THEMES = ['dark', 'light'];

    /** Null until saved */
    protected ?int $user_id = null;
    /** The token of the email validation and password reset links */
    protected string $uuid;

    protected string $email;
    protected string $firstname;
    protected string $middlename = '';
    protected string $lastname;
    protected ?string $language = null;
    /** The theme picked ({@see THEMES}), kept in the profile: null, none (the system's) */
    protected ?string $theme = null;

    protected string $plan = 'beta';
    protected ?string $plan_expires = null;

    /** 0 or 1 */
    protected int $is_email_validated = 0;
    /** 0 or 1: activated by an administrator, or at once (Users\Activation) */
    protected int $is_active = 0;

    /** The password's: empty without one (a social login's sign-up) */
    protected string $hash = '';

    /** The database's datetimes, as texts: empty when unknown */
    protected string $created_on = '';
    protected string $updated_on = '';
    protected string $validated_on = '';
    protected string $connected_on = '';
    /** A Google Workspace sign-up activated at once (Users\Activation) */
    protected ?string $auto_activated_on = null;
    /** An auto-activated account confirmed by an administrator, its quota lifted */
    protected ?string $confirmed_on = null;

    /** 0 or 1 */
    protected int $is_sharing_teams_with_peers = 0;
    /** 0 or 1 */
    protected int $is_sharing_teams_across_org = 0;

    /** @var string[] Mandatory attributes: texts */
    protected static array $mandatoryAttributes = [
        'email',
        'firstname',
        'lastname'
    ];

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty Refused: no empty one, its data are mandatory ({@see \Core\DatabaseEntity::factory()} refused)
     *
     * @throws Range On missing mandatory attributes, or not texts
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            throw new \Core\Exception\Range(static::class . ': no empty one, its data are mandatory');
        }

        foreach (static::$mandatoryAttributes as $attribute) {
            if (!isset($data[$attribute]) || !is_string($data[$attribute])) {
                throw new Range("'$attribute' is mandatory, a text");
            }
        }
        foreach (['middlename', 'language'] as $attribute) {
            if (isset($data[$attribute]) && !is_string($data[$attribute])) {
                throw new Range("'$attribute' must be a text");
            }
        }

        //--- no id if we're creating
        if (isset($data['user_id'])) {
            $this->user_id = (int) $data['user_id'];
        }

        //--- Create also a UUID if needed
        $this->uuid = isset($data['uuid']) ? (string) $data['uuid'] : $this->generateUuid();

        $this->email      = $data['email'];
        $this->firstname  = $data['firstname'];
        $this->middlename = $data['middlename'] ?? '';
        $this->lastname   = $data['lastname'];
        $this->language   = $data['language'] ?? Locale::DEFAULT_LOCALE;
        $this->setTheme(isset($data['theme']) ? (string) $data['theme'] : null);

        $this->plan         = (string) ($data['plan'] ?? 'beta');
        $this->plan_expires = isset($data['plan_expires']) ? (string) $data['plan_expires'] : null;

        $this->setIsEmailValidated((bool) ($data['is_email_validated'] ?? false));
        $this->setIsActive((bool) ($data['is_active'] ?? false));

        $this->hash = (string) ($data['hash'] ?? '');

        $this->created_on   = (string) ($data['created_on']   ?? '');
        $this->updated_on   = (string) ($data['updated_on']   ?? '');
        $this->validated_on = (string) ($data['validated_on'] ?? '');
        $this->connected_on = (string) ($data['connected_on'] ?? '');
        $this->auto_activated_on = isset($data['auto_activated_on']) ? (string) $data['auto_activated_on'] : null;
        $this->confirmed_on      = isset($data['confirmed_on']) ? (string) $data['confirmed_on'] : null;

        $this->is_sharing_teams_with_peers = (int) (bool) ($data['is_sharing_teams_with_peers'] ?? false);
        $this->is_sharing_teams_across_org = (int) (bool) ($data['is_sharing_teams_across_org'] ?? false);
    }

    /**
     * Set primary key (user_id)
     * @param int $id
     */
    public function setId(int $id): void
    {
        $this->setUserId($id);
    }

    /**
     * Set user_id (the primary key)
     * @param int $user_id
     */
    public function setUserId(int $user_id): void
    {
        $this->user_id = $user_id;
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
     * The email, masked (f.e. j***@example.com): its first letter and its domain, to show on a page anybody may open
     * @return string
     */
    public function getMaskedEmail(): string
    {
        $at = strrpos($this->email, '@');
        if ($at === false || $at === 0) {
            return '***';
        }

        return mb_substr($this->email, 0, 1) . '***' . substr($this->email, $at);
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
     * Set middlename
     * @param string $middlename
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
     * Set the theme picked: anything else than {@see THEMES} (f.e. empty) is none, the system's
     *
     * @param string|null $theme
     * @return self
     */
    public function setTheme(?string $theme): self
    {
        $this->theme = in_array($theme, self::THEMES, true) ? $theme : null;
        return $this;
    }

    /**
     * Get the theme picked
     *
     * @return string|null {@see THEMES}, null: none (the system's)
     */
    public function getTheme(): ?string
    {
        return $this->theme;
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
    public function setIsEmailValidated(bool|int $is_email_validated): self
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
    public function setIsActive(bool|int $is_active): self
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
     * @return int 0 or 1
     */
    public function getIsSharingTeamsWithPeers(): int
    {
        return (int) ($this->is_sharing_teams_with_peers && !$this->isRestrictedEmail());
    }

    /**
     * Set is_sharing_teams_with_peers
     * @param bool|int $is_sharing_teams_with_peers
     * @return self
     * @throws Conflict
     */
    public function setIsSharingTeamsWithPeers(bool|int $is_sharing_teams_with_peers): self
    {
        if ($this->isRestrictedEmail() && $is_sharing_teams_with_peers) {
            throw new Conflict("Cannot share teams with peers due to email restriction");
        }
        $this->is_sharing_teams_with_peers = (int) (bool) $is_sharing_teams_with_peers;
        return $this;
    }

    /**
     * Get is_sharing_teams_across_org
     * @return int 0 or 1
     */
    public function getIsSharingTeamsAcrossOrg(): int
    {
        return (int) ($this->is_sharing_teams_across_org && !$this->isRestrictedEmail());
    }

    /**
     * Set is_sharing_teams_across_org
     * @param bool|int $is_sharing_teams_across_org
     * @return self
     * @throws Conflict
     */
    public function setIsSharingTeamsAcrossOrg(bool|int $is_sharing_teams_across_org): self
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
        //--- No "@": no domain
        $at = strrchr($this->getEmail(), "@");

        return $at === false ? '' : substr($at, 1);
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
     * @param string $password
     *
     * @return bool
     *
     * @throws EnvException
     */
    public function checkPassword(#[\SensitiveParameter] string $password): bool
    {
        $pwdPeppered = hash_hmac(self::HASHING_ALGORITHM, $password, \Core\Env::getPwdPepper());

        return password_verify($pwdPeppered, $this->hash);
    }

    /**
     * Compute the hash for a given password
     *
     * @see https://www.php.net/manual/en/function.password-hash.php#124138
     *
     * @param string $password Not empty
     *
     * @throws Range An empty password
     * @throws EnvException
     */
    public function computeHash(#[\SensitiveParameter] string $password): void
    {
        if ($password === '') {
            throw new Range('A password is not empty');
        }
        $pwdPeppered = hash_hmac(self::HASHING_ALGORITHM, $password, \Core\Env::getPwdPepper());

        $this->hash = password_hash($pwdPeppered, PASSWORD_DEFAULT);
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
     * @param mixed  $v A JSON Patch's value
     *
     * @throws NotImplemented
     */
    public function set(string $k, mixed $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'is_active':
                $this->setIsActive((bool) $v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true, array $cols = []): array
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
     * The profile updated: its names (the first and last mandatory, texts), language (kept when not given), sharing;
     * its email when given (an administrator's update only)
     *
     * @inheritDoc
     *
     * @throws Range A name missing or not a text
     * @throws Conflict Sharing refused for its email's domain
     */
    public function fromArray(array $values): self
    {
        $newEntity = clone $this;

        foreach (['email', 'middlename', 'language'] as $optional) {
            if (isset($values[$optional]) && !is_string($values[$optional])) {
                throw new Range("'$optional' must be a text");
            }
        }
        foreach (['firstname', 'lastname'] as $mandatory) {
            if (!isset($values[$mandatory]) || !is_string($values[$mandatory])) {
                throw new Range("'$mandatory' is mandatory, a text");
            }
        }

        if (isset($values['email'])) {
            $newEntity->setEmail($values['email']);
        }

        $newEntity
            ->setFirstname($values['firstname'])
            ->setMiddlename($values['middlename'] ?? '')
            ->setLastname($values['lastname'])
            ->setLanguage($values['language'] ?? $this->getLanguage() ?? Locale::DEFAULT_LOCALE)
            ->setIsSharingTeamsWithPeers((bool) ($values['is_sharing_teams_with_peers'] ?? false))
            ->setIsSharingTeamsAcrossOrg((bool) ($values['is_sharing_teams_across_org'] ?? false))
        ;

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    public function getOwnerId(): int
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getResourceId(): string
    {
        return 'users';
    }
}
