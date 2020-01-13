<?php
/**
 * Class ResourceFactory
 *
 * @package Auth
 */

namespace Auth;

use Core\Exception\Range;
use Zend\Permissions\Acl\Resource\ResourceInterface;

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
        if ('new' === $id) {
            throw new Range("New resource '$resource'");
        }

        switch ($resource) {
            case 'teams':
                $mapper = new \Teams\Mapper($this->_db);
                if ($id !== null) {
                    return $mapper->getById($id);
                } elseif ($userId !== null) {
                    return $mapper->getByUserId($userId);
                }
            case 'users':
                $mapper = new \Users\Mapper($this->_db);
                if ($id !== null) {
                    return $mapper->getById($id);
                } elseif ($userId !== null) {
                    return $mapper->getAll($userId);
                }
            default:
                throw new Range("Unsupported resource '$resource'");
        }
    }
}