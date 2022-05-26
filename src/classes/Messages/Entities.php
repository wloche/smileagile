<?php
/**
 * Class Entities
 *
 * @package Messages
 */

namespace Messages;

use Auth\Acl;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entities
 *
 * @package Messages
 */
class Entities extends \Core\Entities implements ResourceInterface
{

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return Acl::RESOURCE_MESSAGES;
    }

}