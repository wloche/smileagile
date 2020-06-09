<?php
/**
 * Class Entities
 *
 * @package Ownership
 */

namespace Ownership;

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
     * @param $resource
     * @return array of user_id
     */
    public function getUserIds($resource): array
    {
        $userIds = [];
        /** @var $entity Entity */
        foreach ($this as $entity) {
            if ($entity->getResource() === $resource) {
                $userIds[] = $entity->getUserId();
            }
        }
        return $userIds;
    }

}
