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

    private \Teams\Entity $_team;
    /** Its last survey: none for a team's first */
    private ?Entity $_lastSurvey;
    /** @var int 1 week converted in seconds */
    private const ONE_WEEK_IN_SECONDS = 7 * 24 * 60 * 60;

    /**
     * Survey constructor
     *
     * @param \Teams\Entity $team       Team
     * @param Entity|null   $lastSurvey Last survey
     */
    public function __construct(\Teams\Entity $team, ?Entity $lastSurvey = null)
    {
        $this->_team       = $team;
        $this->_lastSurvey = $lastSurvey;
    }

    /**
     * Process the Survey Pattern to propose a Survey Name
     *
     * Examples:
     * - 'Sprint %%YEAR%% WK%%WEEK-1%% %%TEAM%%' => 'Sprint 2019 WK42% Team8'
     * - 'Sprint %%YEAR%% WK%%WEEK%% %%TEAM%%'   => 'Sprint 2019 WK43% Team8'
     * - 'Sprint %%YEAR%% WK%%LAST+1%% %%TEAM%%' => 'Sprint 2019 WK44% Team8'
     * - 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%' => 'Sprint 2019 WK45% Team8'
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

        if (preg_match('/%%LAST\+(\d)%%/', $p, $matches) === 1) {
            $match = $matches[0];      // f.e. %%LAST+2%%
            $incr = (int) $matches[1]; // increment = LAST + incr

            if ($this->_lastSurvey !== null) {
                $lastName = $this->_lastSurvey->getName();
                $lastIncr = self::_getPreviousIncrement($lastName, $p, $match);
                $newIncr = $lastIncr + $incr;
                //--- A string: strict_types, str_replace() does not accept an int since PHP 8
                $p = str_replace($match, (string) $newIncr, $p);
            } else {
                //--- Set the sequence
                $p = str_replace($match, '1', $p);
            }
        }

        if (strpos($p, '%%') !== false) {
            throw new Runtime("Missing patterns in '$p'");
        }

        return $p;
    }

    /**
     * Match the last survey increment
     *
     * @param string $prev  Last survey, f.e. 'Sprint 2019 WK41 Koala-T'
     * @param string $new   New survey, f.e. 'Sprint 2019 WK%%LAST+2%% Koala-T'
     * @param string $match f.e. %%LAST+2%%
     *
     * @return int
     */
    private static function _getPreviousIncrement(string $prev, string $new, string $match): int
    {
        //--- Only the placeholder is a pattern: the text around it (a team name with '(', '.', '+', '/'...) is literal
        $literals = array_map(static fn (string $text): string => preg_quote($text, '/'), explode($match, $new));
        $p = '/' . implode('(\d+)', $literals) . '/';
        if (preg_match($p, $prev, $matches) === 1) {
            return (int) $matches[1];
        }

        return 0;
    }

}