<?php
/**
 * Class Entities
 *
 * @package Teams
 */

namespace Teams;

use Auth\Acl;
use Auth\MultiProprietaryInterface;
use Core\Exception\Range;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entities
 *
 * @package Teams
 */
class Entities extends \Core\Entities implements ResourceInterface, MultiProprietaryInterface
{

    /**
     * Get the Surveys that belong to a team
     *
     * @return self
     *
     * @throws Range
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
    public function getOwners()
    {
        $owners = new \Ownership\Entities();

        /** @var $team Entity */
        foreach ($this as $team) {
            $owners->addEntities($team->getOwners());
        }

        return $owners;
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return Acl::RESOURCE_TEAMS;
    }

}