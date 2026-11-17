<?php
/**
 * Class ResourceFactory
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use Core\Exception\Range;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class ResourceFactory
 *
 * @package Auth
 */
class ResourceFactory
{
    private \PDO $_db;

    /** Roles of the user, loaded once (lists only) */
    private ?\Roles\Entities $_roles = null;

    /**
     * ResourceFactory constructor
     *
     * @param \PDO $db Database
     */
    public function __construct(\PDO $db) {
        $this->_db = $db;
    }

    /**
     * Resource (ResourceInterface) factory
     *
     * @param string     $resource 'teams' is the only supported resource so far
     * @param int|string $id       'new' or entity_id
     * @param int        $userId
     *
     * @return ResourceInterface
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Runtime
     *
     * @todo Implement users, surveys, ...
     */
    public function factory($resource, $id = null, $userId = null): ResourceInterface
    {
        switch ($resource) {
            case 'teams':
                if ('new' === $id) {
                    return \Teams\Entity::factory();
                }

                $mapper = new \Teams\Mapper($this->_db);
                if ($id !== null) {
                    return $mapper->getById((int) $id);
                } elseif ($userId !== null) {
                    //--- TEAMS.ADMIN can edit any team: lists them all; the others, their own teams only (#929)
                    $entities = $this->_hasRole((int) $userId, Acl::ROLE_TEAMS_ADMIN)
                        ? $mapper->getAll((int) $userId)
                        : $mapper->getByUserId((int) $userId);
                    if (count($entities)) {
                        return $entities;
                    }
                    //### No teams created
                    return \Teams\Entity::factory();
                }
                break;

            case 'organizations':
                if ('new' === $id) {
                    $entity = \Organizations\Entity::factory();
                    if ($userId !== null) {
                        $entity->setUserId((int) $userId);
                    }
                    return $entity;
                }

                $mapper = new \Organizations\Mapper($this->_db);
                if ($id !== null) {
                    return $mapper->getById((int) $id);
                } elseif ($userId !== null) {
                    //--- ORGANIZATIONS.ADMIN can edit any organization: lists them all; the others, their own only (#929)
                    $entities = $this->_hasRole((int) $userId, Acl::ROLE_ORGANIZATIONS_ADMIN)
                        ? $mapper->getAll()
                        : $mapper->getByUserId((int) $userId);
                    return $entities;
                }
                break;

            case 'users':
                //--- No user to load: a sign up (POST), a guest's current one (f.e. its theme: Users\ApiController)
                if ($id === 'new' || ($id === 'current' && $userId === null)) {
                    throw new Range('No user resource: ' . ($id === 'new' ? 'a new one' : "a guest's"));
                }
                $mapper = new \Users\Mapper($this->_db);
                if ($id === 'current') {
                    return $mapper->getById((int) $userId);
                } elseif ($id !== null) {
                    return $mapper->getById((int) $id);
                } elseif ($userId !== null) {
                    return $mapper->getAll();
                }
                break;

            case \Auth\Acl::RESOURCE_SETTINGS:
                $mapper = new \Settings\Mapper($this->_db);
                if ($id !== null) {
                    if ((int) $id > 0) {
                        return $mapper->getById((int) $id);
                    }
                    return \Settings\Entity::factory();
                } elseif ($userId !== null) {
                    //--- Logged user, passed ACL
                    return $mapper->getAll();
                }
                break;

            case \Auth\Acl::RESOURCE_MESSAGES:
                $mapper = new \Messages\Mapper($this->_db);
                if ($id !== null) {
                    if ((int) $id > 0) {
                        return $mapper->getById((int) $id);
                    }
                    return \Messages\Entity::factory();
                } elseif ($userId !== null) {
                    //--- Logged user, passed ACL
                    return $mapper->getAll();
                }
                break;

            default:
                throw new Range("Unsupported resource '$resource'");
        }

        //--- Default to null entity
        return \Core\NullEntity::factory();
    }

    /**
     * Has the user this role?
     *
     * @param int $userId
     * @param string $role f.e. Acl::ROLE_TEAMS_ADMIN
     *
     * @return bool
     *
     * @throws Range
     */
    private function _hasRole(int $userId, string $role): bool
    {
        if ($this->_roles === null) {
            $this->_roles = (new \Roles\Mapper($this->_db))->getByUserId($userId);
        }

        return $this->_roles->has($role);
    }

}
