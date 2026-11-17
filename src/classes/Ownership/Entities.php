<?php
/**
 * Class Entities
 *
 * @package Ownership
 */

declare(strict_types=1);

namespace Ownership;

use Core\DatabaseEntity;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entities
 *
 * @package Ownership
 */
class Entities extends \Core\Entities
{

    /**
     * Get the user_ids
     *
     * @param string|ResourceInterface $resource A resource's type ({@see \Auth\Acl::RESOURCES}), or a resource: its
     *                                            owners only
     * @return int[] The user IDs
     */
    public function getUserIds(string|ResourceInterface $resource): array
    {
        $id  = null;
        if (is_string($resource)) {
            $res = $resource;
        } else {
            $res = (string) $resource->getResourceId();
            if ($resource instanceof DatabaseEntity) {
                $id = $resource->getId();
            }
        }

        $userIds = [];
        /** @var Entity $entity */
        foreach ($this as $entity) {
            if ($id !== null && $entity->getResourceId() !== $id) {
                continue;
            }
            if ($entity->getResource() !== $res) {
                continue;
            }
            $userIds[] = $entity->getUserId();
        }
        return $userIds;
    }

}
