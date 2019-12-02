<?php
namespace Auth;

use Zend\Permissions\Acl\Acl as ZendAcl;
use Zend\Permissions\Acl\Assertion\OwnershipAssertion;

class Acl extends ZendAcl
{
//    public const PERMISSION_NONE = 'none';
    public const PRIVILEGE_NONE = 'none';

    private const PRIVILEGES = [
        'view', 'submit', 'edit', 'delete',
    ];

    public function __construct()
    {
        // APPLICATION ROLES // USERS.ADMIN|TEAMS.ADMIN|TEAMS.OWNER
        $this->addRole('GUEST');

        $this->addRole('TEAMS.OWNER', 'GUEST');
        $this->addRole('TEAMS.ADMIN', 'TEAMS.OWNER');

        $this->addRole('USERS.ADMIN', 'GUEST');

        // APPLICATION RESOURCES
        // Application resources == Slim route patterns
//        $this->addResource('/');
//        $this->addResource('/login');
//        $this->addResource('/logout');
//        $this->addResource('/member');
//        $this->addResource('/admin');

        $this->addResource('teams');
        $this->addResource('users');


        // APPLICATION PERMISSIONS
        // Now we allow or deny a role's access to resources. The third argument
        // is 'privilege'. We're using HTTP method as 'privilege'.
//        $this->allow('guest', '/', 'GET');
//        $this->allow('guest', '/login', array('GET', 'POST'));
//        $this->allow('guest', '/logout', 'GET');
//
//        $this->allow('member', '/member', 'GET');
//
//        // This allows admin access to everything
//        $this->allow('admin');




        // view, submit, write, edit, delete

//        $this->allow('TEAMS.OWNER', 'teams', ['view', 'edit', 'delete'], new OwnershipAssertion());
//        $this->allow('TEAMS.ADMIN', 'teams', ['view', 'edit', 'delete']);


//        $this->allow('TEAMS.ADMIN', 'teams', ['view', 'edit', 'delete']);


        $this->allow(
            'TEAMS.OWNER',
            'teams',
            [
                'teams.canReadOwn',
                'teams.surveys.canViewOwn', 'teams.surveys.canCreateOwn', 'teams.surveys.canUpdateOwn', 'teams.surveys.canDeleteOwn'
            ],
            new OwnershipAssertion()
        );

    }

}
