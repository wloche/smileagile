<?php
/**
 * Class Entities
 *
 * @package Settings
 */

declare(strict_types=1);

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
    public function getResourceId(): string
    {
        return Acl::RESOURCE_SETTINGS;
    }

}