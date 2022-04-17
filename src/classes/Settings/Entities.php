<?php
/**
 * Class Entities
 *
 * @package Settings
 */

namespace Settings;

use Auth\Acl;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entities
 *
 * @package Settings
 */
class Entities extends \Core\Entities implements ResourceInterface
{

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return Acl::RESOURCE_SETTINGS;
    }

}