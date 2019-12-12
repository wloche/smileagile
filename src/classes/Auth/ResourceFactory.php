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
     * @param string $resource 'teams' is the only supported resource so far
     * @param int    $id
     *
     * @return ResourceInterface
     *
     * @throws Range
     * @throws \Core\Exception\NotFound
     *
     * @todo Implement users, surveys, ...
     */
    public function factory($resource, $id): ResourceInterface
    {
        switch ($resource) {
            case 'teams':
                $mapper = new \Teams\Mapper($this->_db);
                return $mapper->getById($id);

            default:
                throw new Range("Unsupported resource '$resource'");
        }
    }
}