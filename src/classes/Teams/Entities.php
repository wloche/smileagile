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

    /**
     * Is the given user a legit (potential) owner?
     *
     * /!\ Not implemented at the collection level
     *
     * @param int $user_id User Id
     * @return bool
     */
    public function isOwner($user_id): bool
    {
        $app = \Core\App::getInstance();
        $app->getContainer()->get('logger')->error(__METHOD__ . "($user_id): not implemented");

        return false;
    }

}