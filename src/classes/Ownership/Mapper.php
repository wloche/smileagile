<?php
/**
 * Class Mapper
 *
 * @package Ownership
 */

namespace Ownership;

use Auth\Acl;
use Auth\MultiProprietaryInterface;
use Core\DatabaseEntity;
use Core\Exception\NotFound;
use Core\Exception\NotImplemented;
use Core\Exception\Runtime;
use \Core\Exception\Range;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Mapper
 *
 * @package Ownership
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get ownerships of a user
     *
     * @param int $user_id user_id
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
//    public function getByUserId($user_id): Entities
//    {
//        $sql = 'SELECT ownership_id, user_id, resource, team_id, organization_id
//            from ownership
//            where user_id = :user_id';
//
//        $stmt = $this->db->prepare($sql);
//        $result = $stmt->execute(['user_id' => $user_id]);
//
//        $entities = new Entities();
//        if ($result !== false) {
//            while ($row = $stmt->fetch()) {
//                $entities->addEntity(new Entity($row));
//            }
//        }
//
//        return $entities;
//    }

    /**
     * Get one Ownership by its ID
     *
     * @param int $id ownership_id
     * @return Entity
     *
     * @throws Range
     * @throws Runtime
     * @throws NotFound
     */
    public function getById($id): Entity
    {
        if (!filter_var($id, FILTER_SANITIZE_NUMBER_INT) || $id <= 0) {
            throw new Range('"ownership_id" must be an INT > 0');
        }

        $sql = 'SELECT ownership_id, user_id, resource, team_id, organization_id, is_favorite
            from ownership
            where ownership_id = :ownership_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['ownership_id' => (int) $id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("Ownership #$id does not exist");
    }

    /**
     * Get ownerships for a team (and optionally a user only)
     *
     * @param int $team_id team_id
     * @param int $user_id user_id
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
    public function getByTeamId($team_id, $user_id = null): Entities
    {
        $sql = 'SELECT ownership_id, user_id, resource, team_id, organization_id, is_favorite
            from ownership
            where team_id = :team_id';

        $data = ['team_id' => $team_id];

        if  ($user_id !== null) {
            $sql .= ' and user_id = :user_id';
            $data['user_id'] = $user_id;
        }

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($data);

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Strategy around the resources
     *
     * @uses getByTeamId()
     *
     * @param ResourceInterface $resource
     * @return Entities
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     */
    public function getByResource(ResourceInterface $resource): Entities
    {
        if (!$resource instanceof MultiProprietaryInterface) {
            throw new Runtime("Resource must be also a MultiProprietaryInterface");
        }
        if (!$resource instanceof DatabaseEntity) {
            throw new Runtime("Resource must be also a DatabaseEntity");
        }

        switch ($resource->getResourceId()) {
            case Acl::RESOURCE_TEAMS:
                return $this->getByTeamId($resource->getId());
        }

        throw new NotImplemented(__METHOD__ . "(): cannot process the resource '" . get_class($resource) . "'");
    }

    /**
     * Strategy around the resources to delete all ownership
     *
     * @uses getByTeamId()
     *
     * @param ResourceInterface $resource
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     */
    public function deleteByResource(ResourceInterface $resource): void
    {
        if (!$resource instanceof MultiProprietaryInterface) {
            throw new Runtime("Resource must be also a MultiProprietaryInterface");
        }
        if (!$resource instanceof DatabaseEntity) {
            throw new Runtime("Resource must be also a DatabaseEntity");
        }

        $resource_col = rtrim($resource->getResourceId(), 's') . '_id';

        $sql = "DELETE from ownership
            where resource = :resource 
              and {$resource_col} = :{$resource_col}";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['resource' => $resource->getResourceId(), $resource_col => $resource->getId()]);

        if (!$result) {
            throw new Runtime("Cannot delete Ownership for resource {$resource->getResourceId()} #{$resource->getId()}");
        }
    }

    /**
     * Delete an ownership
     *
     * @param Entity $owner
     * @throws Runtime
     */
    public function delete(Entity $owner): void
    {
        $sql = 'DELETE from ownership
            where user_id = :user_id 
              and resource = :resource 
              and team_id = :team_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($owner->toArray(false, ['user_id', 'resource', 'team_id']));

        if (!$result) {
            throw new Runtime("Cannot delete Ownership #{$owner->toJson()}");
        }
    }

    /**
     * Delete an ownership by the PK
     *
     * @param int $id
     * @throws Runtime
     * @throws Range
     */
    public function deleteById($id): void
    {
        $this->getById($id);

        if (!filter_var($id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"ownership_id" must be an INT');
        }

        $sql = 'DELETE from ownership
            where ownership_id = :ownership_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['ownership_id' => $id]);

        if (!$result) {
            throw new Runtime("Cannot delete Ownership #{$id}");
        }
    }

    /**
     * Save ownership
     *
     * @param Entity $ownership
     * @return Entity
     * @throws Runtime
     */
    public function save(Entity $ownership): Entity
    {
        $entity = clone $ownership;

        $sql = 'insert into ownership
            (user_id, resource, team_id, organization_id, is_favorite) values
            (:user_id, :resource, :team_id, :organization_id, :is_favorite)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     * Save ownership for a team
     *
     * @param \Teams\Entity $team
     * @param int $userId
     * @return int
     * @throws Runtime
     */
    public function saveTeam(\Teams\Entity $team, $userId): int
    {
        $sql = 'insert into ownership
            (user_id, resource, team_id) values
            (:user_id, :resource, :team_id)';
        $stmt = $this->db->prepare($sql);

        $result = $stmt->execute(
            [
                'user_id'  => $userId,
                'resource' => Acl::RESOURCE_TEAMS,
                'team_id'  => $team->getTeamId()
            ]
        );

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        return $this->db->lastInsertId();
    }

    /**
     *  Update
     *
     * @param Entity $user
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function update(Entity $ownership): Entity
    {
        $sql = 'update ownership
            set user_id = :user_id, 
                resource = :resource,
                team_id = :team_id, organization_id = :organization_id,
                is_favorite = :is_favorite,
                updated_on = now()
            where ownership_id = :ownership_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            $ownership->toArray(
                true,
                [
                    'ownership_id', 'user_id',
                    'resource',
                    'team_id', 'organization_id',
                    'is_favorite'
                ]
            )
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$ownership->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime("Could not update record");
        }

        return $this->getById($ownership->getId());
    }

}
