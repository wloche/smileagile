<?php
/**
 * Class Mapper
 *
 * @package OrganizationsTeams
 */

namespace OrganizationsTeams;

use \Core\Exception\Forbidden;
use \Core\Exception\NotFound;
use \Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package OrganizationsTeams
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get the teams from an organization
     *
     * @param Entity $organization
     * @return \Teams\Entities
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception
     */
    public function getTeamsByOrganization(\Organizations\Entity $organization): \Teams\Entities
    {
        $sql = 'SELECT team_id
            from organization_team
            where organization_id = :organization_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['organization_id' => (int) $organization->getId()]);

        $teamsMapper = new \Teams\Mapper($this->db);

        $entities = new \Teams\Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity($teamsMapper->getById($row['team_id']));
            }
        }

        return $entities;
    }

    /**
     * Save an organization/team
     *
     * @param Entity $entity
     * @return Entity
     *
     * @throws Runtime
     */
    public function save(Entity $entity): Entity
    {
        $sql = 'insert into organization_team
            (organization_id, team_id) values
            (:organization_id, :team_id)';

        $stmt = $this->db->prepare($sql);

        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        return $entity;
    }

    /**
     * Delete an organization/team
     *
     * @param Entity $entity
     * @return Entity
     *
     * @throws Runtime
     */
    public function delete(Entity $entity): Entity
    {
        $sql = 'delete from organization_team
            where 
                organization_id = :organization_id
                and team_id = :team_id';

        $stmt = $this->db->prepare($sql);

        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new Runtime('Could not delete record');
        }

        return $entity;
    }

    /**
     * Update the attached teams
     *
     * @throws Runtime
     * @throws \Core\Exception
     * @throws Range
     * @throws NotFound|\ReflectionException
     */
    public function updateTeams(\Organizations\Entity $organization, $teamIds, \Teams\Entities $userTeams)
    {
        $attachedTeams = $this->getTeamsByOrganization($organization);

        //--- Look for newly unchecked teams
        foreach ($attachedTeams as $team) {
            /* @var $team \Teams\Entity */
            if (!in_array($team->getId(), $teamIds)) {
                $this->delete(new Entity(['organization_id' => $organization->getId(), 'team_id' => $team->getId()]));
            }
        }

        //--- Look for newly checked teams
        $attachedTeamsIds = $attachedTeams->toArray('team_id');
        foreach ($teamIds as $teamId) {
            if (!in_array($teamId, $attachedTeamsIds)) {
                $this->save(new Entity(['organization_id' => $organization->getId(), 'team_id' => $teamId]));
            }
        }
    }

}
