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
        $this->addResource('organizations');
        $this->addResource('teams');
        $this->addResource('users');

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
            'teams',
            [
                'teams.canReadOwn', 'teams.canUpdateOwn', 'teams.canCreateOwn',
                'teams.surveys.canViewOwn', 'teams.surveys.canCreateOwn', 'teams.surveys.canUpdateOwn', 'teams.surveys.canDeleteOwn'
            ],
            new OwnershipAssertion()
        );

        //- TEAMS.ADMIN
        $this->allow(
            'TEAMS.ADMIN',
            'teams',
            [
                'teams.canReadOwn', 'teams.canUpdateOwn', 'teams.canDeleteOwn',
                'teams.surveys.canViewOwn', 'teams.surveys.canCreateOwn', 'teams.surveys.canUpdateOwn', 'teams.surveys.canDeleteOwn'
            ]
        );

        //- ORGANIZATIONS.OWNER
        $this->allow(
            'ORGANIZATIONS.OWNER',
            'organizations',
            [
                'organizations.canReadOwn', 'organizations.canUpdateOwn', 'organizations.canDeleteOwn'
            ],
            new OwnershipAssertion()
        );

        //- ORGANIZATIONS.ADMIN
        $this->allow(
            'ORGANIZATIONS.ADMIN',
            'organizations',
            [
                'organizations.canReadOwn', 'organizations.canUpdateOwn', 'organizations.canDeleteOwn'
            ]
        );

        //- USERS.ADMIN
        $this->allow(
            'USERS.ADMIN',
            'users',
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

            'TEAMS.OWNER' => _('ScrumMaster'),
            'TEAMS.ADMIN' => _('Teams Administrator'),

            'ORGANIZATIONS.OWNER' => _('Organization Owner'),
            'ORGANIZATIONS.ADMIN' => _('Organizations Administrator')
        ];
    }

}
