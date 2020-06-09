<?php
/**
 * Class Entities
 *
 * @package Ownership
 */

namespace Ownership;

use Core\Exception\Range;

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

    /**
     * Factory for a single user_id
     *
     * @param $data
     * @return static
     * @throws Range
     */
    public static function factory($data): self
    {
        $entities = new self();

        if (key_exists('user_id', $data)) {
            try {
                $entity = Entity::factory($data);
                $entities->addEntity($entity);
            } catch (Range $e) {
                trigger_error($e->getMessage(), E_USER_WARNING);
                throw $e;
            }
        }

        return $entities;
    }
}
