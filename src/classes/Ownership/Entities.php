<?php
/**
 * Class Entities
 *
 * @package Ownership
 */

namespace Ownership;

use Core\DatabaseEntity;
use Core\Exception\Runtime;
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
     * @param string|ResourceInterface $resource
     * @return array of user_id
     * @throws Runtime
     */
    public function getUserIds($resource): array
    {
        $id  = null;
        $res = null;
        if (is_object($resource)) {
            if ($resource instanceof ResourceInterface) {
                $res = $resource->getResourceId();
            }
            if ($resource instanceof DatabaseEntity) {
                $id = $resource->getId();
            }
        } elseif (is_string($resource)) {
            $res = $resource;
        }
        if ($res === null) {
            throw new Runtime("Resource must be either a string or a ResourceInterface");
        }

        $userIds = [];
        /** @var $entity Entity */
        foreach ($this as $entity) {
            if ($id !== null && $entity->getResourceId() !== $id) {
                continue;
            }
            if ($entity->getResource() !== $res) {
                continue;
            }
            $userIds[] = $entity->getUserId();
        }

        var_dump($userIds);

        return $userIds;
    }

}
