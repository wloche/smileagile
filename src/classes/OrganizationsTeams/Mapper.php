<?php
/**
 * Class Mapper
 *
 * @package OrganizationsTeams
 */

declare(strict_types=1);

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
     * @param \Organizations\Entity $organization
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
        $stmt->execute(['organization_id' => $organization->getId()]);

        $teamsMapper = new \Teams\Mapper($this->db);

        $entities = new \Teams\Entities();
        while ($row = $stmt->fetch()) {
            $entities->addEntity($teamsMapper->getById((int) $row['team_id']));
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
     * Update the attached teams: the ones given, a new one the user's only (another user's: refused before any change);
     * a team detached: one the user can read only (refused before any change)
     *
     * @param \Organizations\Entity $organization
     * @param int[] $teamIds The teams to attach, the others detached
     * @param \Teams\Entities $userTeams The user's teams: the only ones newly attached
     * @param int[] $readable The teams the user can read, theirs or all for a TEAMS.ADMIN: the only ones detached
     *
     * @throws Forbidden A newly attached team not the user's, or a detached one the user can't read
     * @throws Runtime
     * @throws \Core\Exception
     * @throws Range
     * @throws NotFound
     */
    public function updateTeams(\Organizations\Entity $organization, array $teamIds, \Teams\Entities $userTeams, array $readable = []): void
    {
        $teamIds = array_map('intval', $teamIds);
        $attachedTeams = $this->getTeamsByOrganization($organization);
        $attachedTeamsIds = array_map('intval', $attachedTeams->toArray('team_id'));

        //--- Newly checked teams: the user's only
        $userTeamIds = array_map('intval', $userTeams->toArray('team_id'));
        $newTeamIds = array_values(array_diff($teamIds, $attachedTeamsIds));
        foreach ($newTeamIds as $teamId) {
            if (!in_array($teamId, $userTeamIds, true)) {
                throw new Forbidden("Team #$teamId does not belong to the current user");
            }
        }
        self::checkRemoved($attachedTeamsIds, $teamIds, $userTeams, $readable);

        //--- Look for newly unchecked teams
        foreach ($attachedTeamsIds as $teamId) {
            if (!in_array($teamId, $teamIds, true)) {
                $this->delete(new Entity(['organization_id' => $organization->getId(), 'team_id' => $teamId]));
            }
        }

        //--- Look for newly checked teams
        foreach ($newTeamIds as $teamId) {
            $this->save(new Entity(['organization_id' => $organization->getId(), 'team_id' => $teamId]));
        }
    }

    /**
     * The teams removed from an organization: the ones the user can read only. Another one's hidden votes (a small
     * team, Organizations\Morale) would show in the periods before and after its removal
     *
     * @param int[] $attached The organization's teams
     * @param int[] $teamIds The teams kept
     * @param \Teams\Entities $userTeams The user's teams
     * @param int[] $readable The teams the user can read, theirs or all for a TEAMS.ADMIN
     *
     * @throws Forbidden
     */
    public static function checkRemoved(array $attached, array $teamIds, \Teams\Entities $userTeams, array $readable): void
    {
        $removable = array_merge(array_map('intval', $userTeams->toArray('team_id')), array_map('intval', $readable));
        foreach (array_diff($attached, array_map('intval', $teamIds)) as $teamId) {
            if (!in_array((int) $teamId, $removable, true)) {
                throw new Forbidden("Team #$teamId isn't yours: ask an administrator to remove it from the department");
            }
        }
    }

}
