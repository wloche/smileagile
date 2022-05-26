<?php
/**
 * Class ResourceFactory
 *
 * @package Auth
 */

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
    /** @var \PDO Database */
    private $_db;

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
                /** @var $entity \Teams\Entity */
                if ('new' === $id) {
                    $entity = \Teams\Entity::factory();
//                    if ($userId !== null) {
//                        $entity->addOwnerId($userId);
//                    }
                    return $entity;
                }

                $mapper = new \Teams\Mapper($this->_db);
                if ($id !== null) {
                    return $mapper->getById($id);
                } elseif ($userId !== null) {
                    $entities = $mapper->getByUserId($userId);
                    if (count($entities)) {
                        return $entities;
                    }
                    //### No teams created
                    $entity = \Teams\Entity::factory();
//                    $entity->setUserId($userId);
                    return $entity;
                }
                break;

            case 'organizations':
                if ('new' === $id) {
                    $entity = \Organizations\Entity::factory();
                    if ($userId !== null) {
                        $entity->setUserId($userId);
                    }
                    return $entity;
                }

                $mapper = new \Organizations\Mapper($this->_db);
                if ($id !== null) {
                    return $mapper->getById($id);
                } elseif ($userId !== null) {
                    $entities = $mapper->getByUserId($userId);
                    return $entities;
                }
                break;

            case 'users':
                $mapper = new \Users\Mapper($this->_db);
                if ($id === 'current') {
                    return $mapper->getById($userId);
                } elseif ($id !== null) {
                    return $mapper->getById($id);
                } elseif ($userId !== null) {
                    return $mapper->getAll($userId);
                }
                break;

            case \Auth\Acl::RESOURCE_SETTINGS:
                $mapper = new \Settings\Mapper($this->_db);
                if ($id !== null) {
                    if ((int) $id > 0) {
                        return $mapper->getById($id);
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
                        return $mapper->getById($id);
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
}