<?php
/**
 * Class Entities
 *
 * @package Messages
 */

declare(strict_types=1);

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
    public function getResourceId(): string
    {
        return Acl::RESOURCE_MESSAGES;
    }

}