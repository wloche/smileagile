<?php
/**
 * Class Entities
 *
 * @package Organizations
 */

declare(strict_types=1);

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
    public function getOwnerId(): ?int
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getResourceId(): string
    {
        return 'organizations';
    }

}