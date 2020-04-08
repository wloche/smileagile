<?php
/**
 * Class Entities
 *
 * @package Organizations
 */

namespace Organizations;

use Laminas\Permissions\Acl\ProprietaryInterface;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entities
 *
 * @package Organizations
 */
class Entities extends \Core\Entities implements ResourceInterface, ProprietaryInterface
{

    /**
     * Get the Surveys that belong to a team
     *
     * @return self
     *
     * @throws \Core\Exception\Range
     */
    public function get(): self
    {
        $teamMapper = new Mapper($this->_getDatabase());
        $this->_setEntities($teamMapper->get());

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getOwnerId()
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return 'organizations';
    }

}