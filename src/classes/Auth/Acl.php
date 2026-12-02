<?php
declare(strict_types=1);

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
    /** No privileges set: Should be a 500 */
    public const string PRIVILEGE_NONE = 'none';
    /** No privileges required: guests are welcome */
    public const string PRIVILEGE_GUEST = 'guest';
    /** No privileges required: scripts from localhost are welcome */
    public const string PRIVILEGE_GUEST_LOCAL = 'localhost';

    /** Resource: organizations */
    public const string RESOURCE_ORGANIZATIONS = 'organizations';
    /** Resource: teams */
    public const string RESOURCE_TEAMS = 'teams';
    /** Resource: users */
    public const string RESOURCE_USERS = 'users';
    /** Resource: settings */
    public const string RESOURCE_SETTINGS = 'settings';
    /** Resource: messages */
    public const string RESOURCE_MESSAGES = 'messages';
    /** Resource: null */
    public const string RESOURCE_NULL = 'null';

    /** @var string[] Resources */
    public const array RESOURCES = [
        self::RESOURCE_ORGANIZATIONS,
        self::RESOURCE_TEAMS,
        self::RESOURCE_USERS,
        self::RESOURCE_SETTINGS,
        self::RESOURCE_MESSAGES,
        self::RESOURCE_NULL,
    ];

    /** Role: GUEST */
    public const string ROLE_GUEST = 'GUEST';
    /** Role: TEAMS.OWNER */
    public const string ROLE_TEAMS_OWNER = 'TEAMS.OWNER';
    /** Role: TEAMS.ADMIN */
    public const string ROLE_TEAMS_ADMIN = 'TEAMS.ADMIN';
    /** Role: ORGANIZATIONS.OWNER */
    public const string ROLE_ORGANIZATIONS_OWNER = 'ORGANIZATIONS.OWNER';
    /** Role: ORGANIZATIONS.ADMIN */
    public const string ROLE_ORGANIZATIONS_ADMIN = 'ORGANIZATIONS.ADMIN';
    /** Role: USERS.ADMIN */
    public const string ROLE_USERS_ADMIN = 'USERS.ADMIN';
    /** Role: ADMIN */
    public const string ROLE_ADMIN = 'ADMIN';

    /** @var string[] Roles */
    public const array ROLES = [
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
                'users.canReadOwn', 'users.canUpdateOwn', 'users.canDeleteOwn'
            ]
        );

        //- MCP server (/mcp, route level as 'locales.canRead'): the tools then check the ownership of what they read
        $this->allow(
            [ self::ROLE_TEAMS_OWNER, self::ROLE_ORGANIZATIONS_OWNER ],
            null,
            [
                'mcp.canUse'
            ]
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
                'locales.canRead',
                'mcp.accessLogs.canRead',
                'directoryReviewer.canReset', // The directory reviewer's copy of the demo, back to the demo's
                'oauthClients.canManage',     // The confidential OAuth clients (f.e. Gemini Enterprise's)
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

            self::ROLE_ORGANIZATIONS_OWNER => _('Department Owner'),
            self::ROLE_ORGANIZATIONS_ADMIN => _('Departments Administrator')
        ];
    }

}
