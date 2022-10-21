<?php
/**
 * Class Mapper
 *
 * @package Tokens
 */

namespace Tokens;

use Core\Exception\Runtime as RuntimeException;

/**
 * Class Mapper
 *
 * @package Tokens
 */
class Mapper extends \Core\Mapper
{

    /**
     * Save a token
     *
     * @param Entity $token
     * @return Entity
     * @throws RuntimeException
     */
    public function save(Entity $token): Entity
    {
        $entity = clone $token;

        $sql = 'insert into token
            (resource, team_id, organization_id, jwt) values
            (:resource, :team_id, :organization_id, :jwt)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new RuntimeException('Could not save record');
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

}
