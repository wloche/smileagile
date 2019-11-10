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
    public function getByTeamId($team_id, $is_closed = null, $limit)
    {
        $this->setOptions(parent::START_WITH_ONE);

        $surveyMapper = new Mapper($this->_getDatabase());
        $this->_setEntities($surveyMapper->getByTeamId($team_id, $is_closed, $limit));

        return $this;
    }

    /**
     * Get the Surveys' names
     *
     * Apply a RegExp based on the @see Settings
     *
     * @return array
     */
    public function getNames()
    {
        $names = [];
        /* @var $survey Entity */
        foreach ($this as $k => $survey) {
            $names[$k] = preg_replace(
                Settings::getInstance()->axis->sprints->reg_exp_search,
                Settings::getInstance()->axis->sprints->reg_exp_replace,
                $survey->getName()
            );
        }
        return $names;
    }

}