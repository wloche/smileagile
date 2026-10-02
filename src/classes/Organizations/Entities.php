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