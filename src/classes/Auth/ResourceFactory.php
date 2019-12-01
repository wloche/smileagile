<?php


namespace Auth;


use Core\Exception\Range;
use Zend\Permissions\Acl\Resource\ResourceInterface;

class ResourceFactory
{
    private $_db;

    public function __construct(\PDO $db) {
        $this->_db = $db;
    }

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