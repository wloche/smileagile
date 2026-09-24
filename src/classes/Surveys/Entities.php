<?php
/**
 * Class Entities
 *
 * @package Surveys
 */

namespace Surveys;

use \Core\Settings;

/**
 * Class Entities
 *
 * @package Surveys
 */
class Entities extends \Core\Entities
{
    /** @var \Teams\Entity Current team */
    private $_team;

    /**
     * @param array $entities
     */
    public function setEntities(array $entities): void
    {
        $e = [];
        foreach ($entities as $entity) {
            $e[] = new Entity($entity);
        }
        $this->_setEntities($e);
    }

    /**
     * Get the Surveys that belong to a team
     *
     * @param int $team_id
     * @param bool $is_closed
     * @param int $limit
     *
     * @return self
     */
    public function getByTeamId($team_id, $is_closed = null, $limit = Mapper::DEFAULT_LIMIT)
    {
        $team = new \Teams\Mapper($this->_getDatabase());
        $this->_team = $team->getById($team_id);

        $this->setOptions(parent::START_WITH_ONE);

        $surveyMapper = new Mapper($this->_getDatabase());
        $this->_setEntities($surveyMapper->getByTeamId($team_id, $is_closed, $limit));

        return $this;
    }

    /**
     * Get the Surveys' names
     *
     * Get rid of the teamname and 'sprint' word
     *
     * @return array
     */
    public function getNames()
    {
        $teamName = $this->_team->getName();
        $names = [];
        /* @var $survey Entity */
        foreach ($this as $k => $survey) {
            $names[$k] = trim(str_ireplace(
                ['sprint', $teamName],
                ['', ''],
                $survey->getName()
            ));
        }

        return $names;
    }

}