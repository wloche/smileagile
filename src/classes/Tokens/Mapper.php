<?php
/**
 * Class Mapper
 *
 * @package Tokens
 */

namespace Tokens;

use Core\Exception;

/**
 * Class Mapper
 *
 * @package Tokens
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get a token by team
     *
     * @param int $teamId domain
     *
     * @return Entity
     *
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    public function getByTeam(int $teamId): Entity
    {
        return $this->getByResourceAndId(\Auth\Acl::RESOURCE_TEAMS, $teamId);
    }

    /**
     * Get a token by team
     *
     * @param string $resource
     * @param int    $id
     *
     * @return Entity
     *
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    private function getByResourceAndId(string $resource, int $id): Entity
    {
        $sql = "SELECT *
            from token
            where
                resource = :resource
                and team_id = :team_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([ 'resource' => $resource, 'team_id' => $id ]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new Exception\NotFound("Token for resource $resource #$id does not exist");
    }

    /**
     * Save a token
     *
     * @param Entity $token
     * @return Entity
     * @throws Exception\Runtime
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
            throw new Exception\Runtime('Could not save record');
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

}
