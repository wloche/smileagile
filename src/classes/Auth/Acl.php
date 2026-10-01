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
    /** @var string No privileges required: scripts from localhost are welcome */
    public const PRIVILEGE_GUEST_LOCAL = 'localhost';
    /** @var string Privilege: use the MCP server (/mcp), any logged in owner */
    public const PRIVILEGE_MCP = 'mcp.canUse';

    /** @var string Resource: organizations */
    public const RESOURCE_ORGANIZATIONS = 'organizations';
    /** @var string Resource: teams */
    public const RESOURCE_TEAMS = 'teams';
    /** @var string Resource: users */
    public const RESOURCE_USERS = 'users';
    /** @var string Resource: settings */
    public const RESOURCE_SETTINGS = 'settings';
    /** @var string Resource: messages */
    public const RESOURCE_MESSAGES = 'messages';
    /** @var string Resource: null */
    public const RESOURCE_NULL = 'null';
    /** @var string Resource: the MCP server (route level, not an entity: not in RESOURCES) */
    public const RESOURCE_MCP = 'mcp';

    /** @var string[] Resources */
    public const RESOURCES = [
        self::RESOURCE_ORGANIZATIONS,
        self::RESOURCE_TEAMS,
        self::RESOURCE_USERS,
        self::RESOURCE_SETTINGS,
        self::RESOURCE_MESSAGES,
        self::RESOURCE_NULL,
    ];

    /** @var string Role: GUEST */
    public const ROLE_GUEST = 'GUEST';
    /** @var string Role: TEAMS.OWNER */
    public const ROLE_TEAMS_OWNER = 'TEAMS.OWNER';
    /** @var string Role: TEAMS.ADMIN */
    public const ROLE_TEAMS_ADMIN = 'TEAMS.ADMIN';
    /** @var string Role: ORGANIZATIONS.OWNER */
    public const ROLE_ORGANIZATIONS_OWNER = 'ORGANIZATIONS.OWNER';
    /** @var string Role: ORGANIZATIONS.ADMIN */
    public const ROLE_ORGANIZATIONS_ADMIN = 'ORGANIZATIONS.ADMIN';
    /** @var string Role: USERS.ADMIN */
    public const ROLE_USERS_ADMIN = 'USERS.ADMIN';
    /** @var string Role: ADMIN */
    public const ROLE_ADMIN = 'ADMIN';

    /** @var string[] Roles */
    public const ROLES = [
        self::ROLE_GUEST,
        self::ROLE_TEAMS_OWNER, self::ROLE_TEAMS_ADMIN,
        self::ROLE_ORGANIZATIONS_OWNER, self::ROLE_ORGANIZATIONS_ADMIN,
        self::ROLE_USERS_ADMIN,
        self::ROLE_ADMIN
    ];

    /**
     * Acl constructor
     */
    public function __construct()
    {
        //--- Roles: GUEST
        $this->addRole(self::ROLE_GUEST);

        //--- Roles: TEAMS.OWNER|TEAMS.ADMIN
        $this->addRole(self::ROLE_TEAMS_OWNER, self::ROLE_GUEST);
        $this->addRole(self::ROLE_TEAMS_ADMIN, self::ROLE_TEAMS_OWNER);

        //--- Roles: ORGANIZATIONS.OWNER|ORGANIZATIONS.ADMIN
        $this->addRole(self::ROLE_ORGANIZATIONS_OWNER, self::ROLE_GUEST);
        $this->addRole(self::ROLE_ORGANIZATIONS_ADMIN, self::ROLE_ORGANIZATIONS_OWNER);

        //--- Roles: USERS.ADMIN
        $this->addRole(self::ROLE_USERS_ADMIN, self::ROLE_GUEST);

        //--- Roles: ADMIN
        $this->addRole(self::ROLE_ADMIN, self::ROLE_GUEST);

        //--- Resources
        $this->addResource(self::RESOURCE_ORGANIZATIONS);
        $this->addResource(self::RESOURCE_TEAMS);
        $this->addResource(self::RESOURCE_USERS);
        $this->addResource(self::RESOURCE_SETTINGS);
        $this->addResource(self::RESOURCE_MESSAGES);
        $this->addResource(self::RESOURCE_NULL);
        $this->addResource(self::RESOURCE_MCP);

        //--- Permissions
        //- Guest
        $this->allow(
            self::ROLE_GUEST,
            [ self::RESOURCE_SETTINGS, self::RESOURCE_USERS, self::RESOURCE_NULL ],
            Acl::PRIVILEGE_GUEST_LOCAL,
            new LocalhostAssertion()
        );
        $this->allow(
            self::ROLE_GUEST,
            self::RESOURCE_NULL,
            self::PRIVILEGE_GUEST
        );

        //- TEAMS.OWNER
        $this->allow(
            self::ROLE_TEAMS_OWNER,
            self::RESOURCE_TEAMS,
            [
                'teams.canReadOwn', 'teams.canUpdateOwn', 'teams.canCreateOwn',
                'teams.surveys.canViewOwn', 'teams.surveys.canCreateOwn', 'teams.surveys.canUpdateOwn', 'teams.surveys.canDeleteOwn',
                'teams.ownership.canReadOwn', 'teams.ownership.canCreateOwn', 'teams.ownership.canUpdateOwn', 'teams.ownership.canDeleteOwn'
            ],
            new MultiOwnershipAssertion()
        );

        //- TEAMS.ADMIN
        $this->allow(
            self::ROLE_TEAMS_ADMIN,
            self::RESOURCE_TEAMS,
            [
                'teams.canReadOwn', 'teams.canUpdateOwn', 'teams.canDeleteOwn',
                'teams.surveys.canViewOwn', 'teams.surveys.canCreateOwn', 'teams.surveys.canUpdateOwn', 'teams.surveys.canDeleteOwn',
                'teams.ownership.canReadOwn', 'teams.ownership.canCreateOwn', 'teams.ownership.canUpdateOwn', 'teams.ownership.canDeleteOwn'
            ]
        );

        //- ORGANIZATIONS.OWNER
        $this->allow(
            self::ROLE_ORGANIZATIONS_OWNER,
            self::RESOURCE_ORGANIZATIONS,
            [
                'organizations.canReadOwn', 'organizations.canCreateOwn', 'organizations.canUpdateOwn', 'organizations.canDeleteOwn'
            ],
            new OwnershipAssertion()
        );

        //- ORGANIZATIONS.ADMIN
        $this->allow(
            self::ROLE_ORGANIZATIONS_ADMIN,
            self::RESOURCE_ORGANIZATIONS,
            [
                'organizations.canReadOwn', 'organizations.canCreateOwn','organizations.canUpdateOwn', 'organizations.canDeleteOwn'
            ]
        );

        //- Logged USERS
        $this->allow(
            [ self::ROLE_TEAMS_OWNER, self::ROLE_ORGANIZATIONS_OWNER ],
            self::RESOURCE_USERS,
            [
                'users.canReadOwn', 'users.canUpdateOwn'
            ]
        );

        //- MCP server: the tools then check the ownership of what they read
        $this->allow(
            [ self::ROLE_TEAMS_OWNER, self::ROLE_ORGANIZATIONS_OWNER ],
            self::RESOURCE_MCP,
            self::PRIVILEGE_MCP
        );

        //- USERS.ADMIN
        $this->allow(
            self::ROLE_USERS_ADMIN,
            self::RESOURCE_USERS,
            [
                'users.canReadAny', 'users.canUpdateAny', 'users.canDeleteAny',
            ]
        );

        //- ADMIN
        $this->allow(
            self::ROLE_ADMIN,
            null,
            [
                'locales.canRead'
            ]
        );
        $this->allow(
            self::ROLE_ADMIN,
            self::RESOURCE_SETTINGS,
            [
                'settings.canRead', 'settings.canUpdate', 'settings.canCreate', 'settings.canDelete'
            ]
        );
        $this->allow(
            self::ROLE_ADMIN,
            self::RESOURCE_MESSAGES,
            [
                'messages.canRead', 'messages.canUpdate', 'messages.canCreate', 'messages.canDelete', 'messages.canSend'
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
            self::ROLE_GUEST => _('Guest'),

            self::ROLE_ADMIN => _('Site Administrator'),

            self::ROLE_USERS_ADMIN => _('Users Administrator'),

            self::ROLE_TEAMS_OWNER => _('Scrum Master'),
            self::ROLE_TEAMS_ADMIN => _('Teams Administrator'),

            self::ROLE_ORGANIZATIONS_OWNER => _('Organization Owner'),
            self::ROLE_ORGANIZATIONS_ADMIN => _('Organizations Administrator')
        ];
    }

}
