<?php
namespace Auth;

use Laminas\Permissions\Acl\Acl as LaminasAcl;
use Laminas\Permissions\Acl\Assertion\OwnershipAssertion;

/**
 * Class Acl
 *
 * @package Auth
 */
class Acl extends LaminasAcl
{
    /** @var string No privileges set: Should be a 500 */
    public const PRIVILEGE_NONE = 'none';
    /** @var string No privileges required: guests are welcome */
    public const PRIVILEGE_GUEST = 'guest';

    /** @var string Resource: organizations */
    public const RESOURCE_ORGANIZATIONS = 'organizations';
    /** @var string Resource: teams */
    public const RESOURCE_TEAMS = 'teams';
    /** @var string Resource: users */
    public const RESOURCE_USERS = 'users';
    /** @var string Resource: null */
    public const RESOURCE_NULL = 'null';

    /** @var string[] Resources */
    public const RESOURCES = [
        self::RESOURCE_ORGANIZATIONS,
        self::RESOURCE_TEAMS,
        self::RESOURCE_USERS
    ];

    /**
     * Acl constructor
     */
    public function __construct()
    {
        //--- Roles: GUEST
        $this->addRole('GUEST');

        //--- Roles: TEAMS.OWNER|TEAMS.ADMIN
        $this->addRole('TEAMS.OWNER', 'GUEST');
        $this->addRole('TEAMS.ADMIN', 'TEAMS.OWNER');

        //--- Roles: ORGANIZATIONS.OWNER|ORGANIZATIONS.ADMIN
        $this->addRole('ORGANIZATIONS.OWNER', 'GUEST');
        $this->addRole('ORGANIZATIONS.ADMIN', 'ORGANIZATIONS.OWNER');

        //--- Roles: USERS.ADMIN
        $this->addRole('USERS.ADMIN', 'GUEST');

        //--- Resources
        $this->addResource(self::RESOURCE_ORGANIZATIONS);
        $this->addResource(self::RESOURCE_TEAMS);
        $this->addResource(self::RESOURCE_USERS);

        //--- Permissions
        //- Guest
        $this->allow(
            'GUEST',
            null,
            self::PRIVILEGE_GUEST
        );

        //- TEAMS.OWNER
        $this->allow(
            'TEAMS.OWNER',
            self::RESOURCE_TEAMS,
            [
                'teams.canReadOwn', 'teams.canUpdateOwn', 'teams.canCreateOwn',
                'teams.surveys.canViewOwn', 'teams.surveys.canCreateOwn', 'teams.surveys.canUpdateOwn', 'teams.surveys.canDeleteOwn'
            ],
            new MultiOwnershipAssertion()
        );

        //- TEAMS.ADMIN
        $this->allow(
            'TEAMS.ADMIN',
            self::RESOURCE_TEAMS,
            [
                'teams.canReadOwn', 'teams.canUpdateOwn', 'teams.canDeleteOwn',
                'teams.surveys.canViewOwn', 'teams.surveys.canCreateOwn', 'teams.surveys.canUpdateOwn', 'teams.surveys.canDeleteOwn',
                'teams.ownership.canReadOwn', 'teams.ownership.canCreateOwn', 'teams.ownership.canUpdateOwn', 'teams.ownership.canDeleteOwn'
            ]
        );

        //- ORGANIZATIONS.OWNER
        $this->allow(
            'ORGANIZATIONS.OWNER',
            self::RESOURCE_ORGANIZATIONS,
            [
                'organizations.canReadOwn', 'organizations.canCreateOwn', 'organizations.canUpdateOwn', 'organizations.canDeleteOwn'
            ],
            new OwnershipAssertion()
        );

        //- ORGANIZATIONS.ADMIN
        $this->allow(
            'ORGANIZATIONS.ADMIN',
            self::RESOURCE_ORGANIZATIONS,
            [
                'organizations.canReadOwn', 'organizations.canCreateOwn','organizations.canUpdateOwn', 'organizations.canDeleteOwn'
            ]
        );

        //- USERS.ADMIN
        $this->allow(
            'USERS.ADMIN',
            self::RESOURCE_USERS,
            [
                'users.canReadAny', 'users.canUpdateAny', 'users.canDeleteAny',
            ]
        );

    }

    /**
     * Return the roles and their localized labels
     *
     * @return array
     */
    static public function getRoleLabels(): array
    {
        return [
            'GUEST'       => _('Guest'),

            'USERS.ADMIN' => _('Users Administrator'),

            'TEAMS.OWNER' => _('Scrum Master'),
            'TEAMS.ADMIN' => _('Teams Administrator'),

            'ORGANIZATIONS.OWNER' => _('Organization Owner'),
            'ORGANIZATIONS.ADMIN' => _('Organizations Administrator')
        ];
    }

}
