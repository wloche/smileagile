<?php
/**
 * Class Entities
 *
 * @package Surveys
 */

declare(strict_types=1);

namespace Surveys;

/**
 * Class Entities
 *
 * @package Surveys
 */
class Entities extends \Core\Entities
{
    /** Set by {@see getByTeamId()} */
    private ?\Teams\Entity $team = null;

    /**
     * @param array $entities
     */
    public function setEntities(array $entities): void
    {
        $e = [];
        foreach ($entities as $entity) {
            $e[] = new Entity($entity);
        }
        $this->replaceEntities($e);
    }

    /**
     * Get the Surveys that belong to a team
     *
     * @param int $team_id
     * @param bool|null $is_closed Null: open and closed
     * @param int $limit
     *
     * @return self
     *
     * @throws \Core\Exception\NotFound The team
     * @throws \Core\Exception\Range The limit not positive
     */
    public function getByTeamId(int $team_id, ?bool $is_closed = null, int $limit = Mapper::DEFAULT_LIMIT): self
    {
        $team = new \Teams\Mapper($this->getDatabase());
        $this->team = $team->getById($team_id);

        $this->setOptions(parent::START_WITH_ONE);

        $surveyMapper = new Mapper($this->getDatabase());
        $this->replaceEntities($surveyMapper->getByTeamId($team_id, $is_closed, $limit));

        return $this;
    }

    /**
     * Get the Surveys' names
     *
     * Get rid of the teamname and 'sprint' word
     *
     * @return string[]
     */
    public function getNames(): array
    {
        $teamName = $this->team->getName();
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