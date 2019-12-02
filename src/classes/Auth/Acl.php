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
            ['teams.canReadOwn', 'teams.canCreateSurveys'],
            new OwnershipAssertion()
        );



    }

}






//namespace Auth;
//
//use Core\Exception\Runtime;
//
//class Acl
//{
//    /** @var \Users\Entity */
//    private $_user;
//    /** @var \Teams\Entity */
//    private $_team;
//    /** @var string */
////    private $_permission;
//    /** @var array */
//    private $_roles;
//
//    public const PERMISSION_NONE = 'none';
//
//    private const PERMISSIONS = [
//        'teams' => ['teams.canReadAny', 'teams.canReadOwn', 'teams.canCreate', 'teams.canDeleteOwn'],
//    ];
//
//    public function __construct()
//    {
//    }
//
//    public function withUser(\Users\Entity $user): self
//    {
//        $this->_user = $user;
//        return $this;
//    }
//
//    public function withTeam(\Teams\Entity $team): self
//    {
//        $this->_team = $team;
//        return $this;
//    }
//
//    public function withRoles($roles): self
//    {
//        if (is_string($roles)) {
//            $roles = Jwt::claimToArray($roles);
//        }
//        if (!is_array($roles)) {
//            throw new Runtime('Roles must be a string or an array');
//        }
//        $this->_roles = $roles;
//        return $this;
//    }
//
//    public function check($permission): bool
//    {
//        var_dump(__METHOD__ . "($permission)");
//        if (!self::isValid($permission)) {
//            return false;
//        }
//
//
//        return true;
//    }
//
//
//    private static function isValid($permission): bool
//    {
//        if ($permission === self::PERMISSION_NONE) {
//            return true;
//        }
//
//        if (strpos($permission, '.') === false) {
//            throw new Runtime('Permission must contain a period as separator: ' . $permission);
//        }
//
//        [$entity, $perm] = explode('.', $permission);
//        if (!array_key_exists($entity, self::PERMISSIONS)) {
//            throw new Runtime('Permission must ne prefixed by a valid entity: ' . $permission);
//        }
//
//        if (!in_array($permission, self::PERMISSIONS[$entity], true)) {
//            throw new Runtime('Permission does not exist for the entity: ' . $permission);
//        }
//
//        return true;
//    }
//}