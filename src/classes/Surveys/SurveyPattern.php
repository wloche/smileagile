<?php
/**
 * Class SurveyPattern
 *
 * @package Surveys
 */

declare(strict_types=1);

namespace Surveys;

use \Core\Exception\Runtime;

/**
 * Class SurveyPattern
 *
 * @package Surveys
 */
class SurveyPattern
{

    /** @var \Teams\Entity Team */
    private $_team;
    /** @var int 1 week converted in seconds */
    private const ONE_WEEK_IN_SECONDS = 7 * 24 * 60 * 60;

    /**
     * Survey constructor
     *
     * @param \Teams\Entity $team Team
     */
    public function __construct(\Teams\Entity $team)
    {
        $this->_team = $team;
    }

    /**
     * Process the Survey Pattern to propose a Survey Name
     *
     * Examples:
     * - 'Sprint %%year%% WK%%week-1%% %%team%%' => 'Sprint 2019 WK42% Team8'
     * - 'Sprint %%year%% WK%%week%% %%team%%' => 'Sprint 2019 WK43% Team8'
     *
     * @return string
     *
     * @throws Runtime In case a pattern is not recognized
     */
    public function getProcessed(): string
    {
        $timeShift = time();

        $p = $this->_team->getSurveyPattern();

        if (strpos($p, '%%WEEK-1%%') !== false) {
            $timeShift = time() - self::ONE_WEEK_IN_SECONDS;
            $p = str_replace('%%WEEK-1%%', date('W', $timeShift), $p);
        }
        if (strpos($p, '%%WEEK%%') !== false) {
            $p = str_replace('%%WEEK%%', date('W', $timeShift), $p);
        }

        if (strpos($p, '%%YEAR%%') !== false) {
            $p = str_replace('%%YEAR%%', date('o', $timeShift), $p);
        }

        if (strpos($p, '%%TEAM%%') !== false) {
            $p = str_replace('%%TEAM%%', $this->_team->getName(), $p);
        }

        if (strpos($p, '%%') !== false) {
            throw new Runtime("Missing patterns in '$p'");
        }

        return $p;
    }

}