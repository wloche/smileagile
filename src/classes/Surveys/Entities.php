<?php


namespace Surveys;


class Entities extends \Core\Entities
{

    protected function _init()
    {

    }

    public function getByTeamId($team_id, $last = 10)
    {
        global $container;

        $this->setOptions(parent::START_WITH_ONE);

        $surveyMapper = new Mapper($container['db']($container));
        $this->_setEntities($surveyMapper->getByTeamId($team_id));

        return $this;
    }

    public function getNames()
    {
        $names = [];
        /* @var $survey Entity */
        foreach ($this as $k => $survey) {
            $names[$k] = preg_replace(
                \Settings::getInstance()->axis->sprints->reg_exp_search,
                \Settings::getInstance()->axis->sprints->reg_exp_replace,
                $survey->getName()
            );
        }
        return $names;
    }

}