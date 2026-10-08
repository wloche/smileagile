<?php
/**
 * Class Mapper
 *
 * @package Organizations
 */

namespace Organizations;

use \Core\Env;

use \Core\Exception\Forbidden;
use \Core\Exception\NotFound;
use \Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package Organizations
 */
class Mapper extends \Core\Mapper
{
    /**
     * Get all the organizations: ROLE_ORGANIZATIONS_ADMIN only (see Auth\ResourceFactory), never for the other users (#929)
     *
     * @return Entities
     *
     * @throws Range
     */
    public function getAll(): Entities
    {
        $sql = 'SELECT organization_id, user_id, uuid, name, day_shift, aggregated_weeks, chart_filename
            from organization
            order by name, organization_id';

        $stmt = $this->db->query($sql);

        $entities = new Entities();
        if ($stmt !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Get organizations by a user ID
     *
     * @param int $user_id
     *
     * @return Entities
     *
     * @throws NotFound
     * @throws Range
     */
    public function getByUserId($user_id): Entities
    {
        if (!filter_var($user_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"user_id" must be an INT');
        }

        $sql = 'SELECT organization_id, user_id, uuid, name, day_shift, aggregated_weeks, chart_filename
            from organization
            where user_id = :user_id
            order by name, organization_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => (int) $user_id]);
        if (!$result) {
            throw new NotFound("Team w/ user_id='$user_id' does not exist");
        }

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Get one organization by its ID
     *
     * @param int $organization_id
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     */
    public function getById($organization_id): Entity
    {
        if (!filter_var($organization_id, FILTER_SANITIZE_NUMBER_INT)) {
            throw new Range('"organization_id" must be an INT');
        }

        $sql = 'SELECT organization_id, user_id, uuid, name, day_shift, aggregated_weeks, chart_filename
            from organization
            where organization_id = :organization_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['organization_id' => (int) $organization_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("organization_id='$organization_id' does not exist");
    }

    /**
     * Save an organization
     *
     * @param Entity $organization
     *
     * @return Entity
     *
     * @throws Runtime
     */
    public function save(Entity $organization): Entity
    {
        $entity = clone $organization;

        $sql = 'insert into organization
            (user_id, uuid, name, day_shift, aggregated_weeks, chart_filename) values
            (:user_id, :uuid, :name, :day_shift, :aggregated_weeks, :chart_filename)';

        $stmt = $this->db->prepare($sql);

        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     * Update an organization
     *
     * @param Entity $organization
     *
     * @return Entity
     *
     * @throws Runtime
     */
    public function update(Entity $organization): Entity
    {
        $entity = clone $organization;

        $sql = 'update organization
                set name = :name,
                    day_shift = :day_shift,
                    aggregated_weeks = :aggregated_weeks,
                    chart_filename = :chart_filename
                where organization_id = :organization_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(true, ['name', 'day_shift', 'aggregated_weeks', 'organization_id', 'chart_filename']));

        if (!$result) {
            throw new Runtime('Could not update the organization');
        }

        return $entity;
    }

    /**
     * Delete an Organization
     *
     * Without its content: an organization with no team, never in PROD.
     * With its content (an account deleted, the organization's only owner): its links to teams (the teams stay with
     * their own owners), its public chart links and owners too, in PROD as well. The caller holds the transaction.
     *
     * @param $organization_id
     * @param bool $withContent
     *
     * @throws NotFound
     * @throws Runtime
     * @throws Forbidden
     * @throws Range
     */
    public function delete($organization_id, bool $withContent = false): void
    {
        //--- Sanity + check it exists => NotFound
        $organization = $this->getById($organization_id);

        if (Env::isProd() && !$withContent) {
            throw new Forbidden('Organizations cannot be deleted in PROD');
        }

        if ($withContent) {
            foreach ([
                'DELETE FROM organization_team WHERE organization_id = :organization_id',
                'DELETE FROM token WHERE organization_id = :organization_id',
                'DELETE FROM ownership WHERE organization_id = :organization_id',
            ] as $sql) {
                $this->db->prepare($sql)->execute(['organization_id' => $organization->getId()]);
            }
        }

        //--- Delete the organization
        $sql = 'DELETE from organization
            where organization_id = :organization_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['organization_id' => $organization->getId()]);

        if (!$result) {
            throw new Runtime("Cannot delete Organization #{$organization->getId()}");
        }
    }

}
