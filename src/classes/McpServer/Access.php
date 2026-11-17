<?php
/**
 * Class Access
 *
 * @package McpServer
 */

declare(strict_types=1);

namespace McpServer;

use Auth\Acl;
use Core\Exception as CoreException;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use PDO;

/**
 * Class Access
 *
 * What the user of the personal access token may read, with the app's rules: the team, survey or organization is
 * loaded, then checked with Auth\Acl and the user's roles (incl. TEAMS.ADMIN / ORGANIZATIONS.ADMIN). Shared by the
 * tools, the resources and the prompts; null for not found and not allowed alike, so the IDs can't be probed.
 *
 * @package McpServer
 */
class Access
{

    /** @var PDO */
    private $db;
    /** @var int */
    private $userId;
    /** @var \Roles\Entities|null Roles of the user, loaded once */
    private $roles = null;

    /**
     * @param PDO $db
     * @param int $userId
     */
    public function __construct(PDO $db, int $userId)
    {
        $this->db = $db;
        $this->userId = $userId;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * A team the user may read, with this privilege
     *
     * @param int $teamId
     * @param string $privilege f.e. teams.canReadOwn
     *
     * @return \Teams\Entity|null Null: not found, or not allowed
     */
    public function team(int $teamId, string $privilege): ?\Teams\Entity
    {
        try {
            $team = (new \Teams\Mapper($this->db))->getById($teamId);
        } catch (CoreException $e) {
            return null;
        }

        return $this->isAllowed($team, $privilege) ? $team : null;
    }

    /**
     * A survey the user may read, or change (this privilege on its team)
     *
     * @param string $surveyUuid
     * @param string $privilege teams.surveys.canViewOwn by default, f.e. teams.surveys.canUpdateOwn to close it
     *
     * @return \Surveys\Entity|null Null: not found, or not allowed
     */
    public function survey(string $surveyUuid, string $privilege = 'teams.surveys.canViewOwn'): ?\Surveys\Entity
    {
        try {
            $survey = (new \Surveys\Mapper($this->db))->getByUuid($surveyUuid);
        } catch (CoreException $e) {
            return null;
        }

        return $this->team($survey->getTeamId(), $privilege) ? $survey : null;
    }

    /**
     * An organization the user may read (organizations.canReadOwn)
     *
     * @param int $organizationId
     *
     * @return \Organizations\Entity|null Null: not found, or not allowed
     */
    public function organization(int $organizationId): ?\Organizations\Entity
    {
        try {
            $organization = (new \Organizations\Mapper($this->db))->getById($organizationId);
        } catch (CoreException $e) {
            return null;
        }

        return $this->isAllowed($organization, 'organizations.canReadOwn') ? $organization : null;
    }

    /**
     * The teams the user can read, as the app's list (Auth\ResourceFactory)
     *
     * @return \Teams\Entity[]
     */
    public function teams(): array
    {
        $teams = (new \Auth\ResourceFactory($this->db))->factory(Acl::RESOURCE_TEAMS, null, $this->userId);

        return $teams instanceof \Teams\Entities ? iterator_to_array($teams, false) : [];
    }

    /**
     * The organizations the user can read, as the app's list (Auth\ResourceFactory)
     *
     * @return \Organizations\Entity[]
     */
    public function organizations(): array
    {
        $organizations = (new \Auth\ResourceFactory($this->db))->factory(Acl::RESOURCE_ORGANIZATIONS, null, $this->userId);

        return $organizations instanceof \Organizations\Entities ? iterator_to_array($organizations, false) : [];
    }

    /**
     * Same check as Auth\AclMiddleware: one of the user's roles allows the privilege on the resource
     *
     * @param ResourceInterface $resource
     * @param string $privilege
     *
     * @return bool
     */
    private function isAllowed(ResourceInterface $resource, string $privilege): bool
    {
        if ($this->roles === null) {
            $this->roles = (new \Roles\Mapper($this->db))->getByUserId($this->userId);
        }

        $acl = new Acl();
        foreach ($this->roles as $role) {
            if ($acl->isAllowed($role, $resource, $privilege)) {
                return true;
            }
        }

        return false;
    }

}
