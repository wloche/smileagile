<?php
/**
 * Class Mapper
 *
 * @package Tokens
 */

declare(strict_types=1);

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
     * @param int $teamId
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
     * Get a token by department
     *
     * @param int $organizationId
     *
     * @return Entity
     *
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    public function getByOrganization(int $organizationId): Entity
    {
        return $this->getByResourceAndId(\Auth\Acl::RESOURCE_ORGANIZATIONS, $organizationId);
    }

    /**
     * Get a token by a resource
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
        $sql = "SELECT *, if(resource = 'teams', team_id, organization_id) as resource_id
            from token
            where
                resource = :resource
              and ((resource = 'teams' and team_id = :id)
                or (resource = 'organizations' and organization_id = :id))";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([ 'resource' => $resource, 'id' => $id ]);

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
            (resource, team_id, organization_id, user_id, jwt) values
            (:resource, :team_id, :organization_id, :user_id, :jwt)';

        $data = [
          'resource' => $entity->getResource(),
          'team_id' =>
              ($entity->getResource() === \Auth\Acl::RESOURCE_TEAMS)
                  ? $entity->getResourceId()
                  : null,
          'organization_id' =>
              ($entity->getResource() === \Auth\Acl::RESOURCE_ORGANIZATIONS)
                  ? $entity->getResourceId()
                  : null,
          'user_id' => $entity->getUserId(),
          'jwt' => $entity->getJwt(),
        ];
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($data);

        if (!$result) {
            throw new Exception\Runtime('Could not save record');
        }

        $entity->setId((int) $this->db->lastInsertId());
        return $entity;
    }

    /**
     * Delete token for a resource
     *
     * @param string $resource
     * @param int    $id
     * @throws Exception\Runtime
     * @throws Exception\NotFound
     */
    public function deleteByResourceAndId(string $resource, int $id): void
    {
        $sql = "DELETE from token
            where
                resource = :resource
              and ((resource = 'teams' and team_id = :id)
                or (resource = 'organizations' and organization_id = :id))";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([ 'resource' => $resource, 'id' => $id ]);

        if (!$result) {
            throw new Exception\Runtime("Cannot delete Token for resource $resource #$id");
        }
        if ($stmt->rowCount() !== 1) {
            throw new Exception\NotFound("Token for resource $resource #$id does not exist");
        }
    }

}
