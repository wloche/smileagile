<?php
/**
 * Class Votes
 *
 * @package Votes
 */

declare(strict_types=1);

namespace Votes;

use \Core\Stats;

/**
 * Class Votes
 *
 * @uses Stats
 *
 * @package Votes
 */
class Votes
{
    /** @var array Votes */
    private $_votes;

    /** @var int Max vote */
    private const VOTE_MAX = 5;

    /**
     * Votes constructor
     *
     * @param int $nbSprints
     */
    public function __construct($nbSprints)
    {
        for ($sp = 1; $sp <= (int) $nbSprints; ++$sp) {
            $this->_votes[$sp] = [];
        }
    }

    /**
     * Get aggregated votes per sprints
     *
     * @return array Key is sprint rank => [ happiness => nbThisHappiness ]
     */
    public function getAggregatedPerSprint(): array
    {
        $aggVotes = [];
        foreach ($this->_votes as $sprint => $votes) {

            foreach ($votes as $vote) {
                if (!array_key_exists($sprint, $aggVotes)) {
                    $aggVotes[$sprint] = [];
                }

                if (array_key_exists($vote, $aggVotes[$sprint])) {
                    $aggVotes[$sprint][$vote]++;
                } else {
                    $aggVotes[$sprint][$vote] = 1;
                }
            }
        }

        return $aggVotes;
    }

    /**
     * Add a vote
     *
     * @param int $sprint
     * @param int $vote
     * @param int $num
     */
    public function add($sprint, $vote, $num = 1): void
    {
        if (!array_key_exists($sprint, $this->_votes)) {
            throw new \OutOfBoundsException('Sprint is out of bound');
        }

        for ($i = 0; $i < $num; ++$i) {
            $this->_votes[$sprint][] = $vote;
        }
    }

    /**
     * Get averages per sprint
     *
     * @return array
     */
    public function getAverages(): array
    {
        $avg = [];
        foreach ($this->_votes as $s => $votes) {
            $avg[$s] = count($votes)
                ? array_sum($votes) / count($votes)
                : null;
        }
        return $avg;
    }

    /**
     * Return the trend per sprint
     *
     * @uses getAverages()
     * @uses Stats::regression()
     *
     * @return array
     */
    public function getTrend(): array
    {
        $length = 4;

        $trends = [];

        $avgs = $this->getAverages();
        foreach ($avgs as $s => $avg) {
            try {
                $i = max($s-$length+1, 0);
                $trends[$s] = Stats::regression(array_slice($avgs, $i, $length));
            } catch (\OutOfBoundsException $e) {
                $trends[$s] = null;
            }
        }

        return $trends;
    }

    /**
     * Return the standard deviation per sprint
     *
     * @uses Stats::standardDeviation()
     *
     * @return array
     */
    public function getDeviations(): array
    {
        $stdDev = [];
        foreach ($this->_votes as $s => $votes) {
            try {
                $stdDev[$s] = Stats::standardDeviation($votes);
            } catch (\OutOfBoundsException $e) {
                $stdDev[$s] = null;
            }
        }

        return $stdDev;
    }

    /**
     * Get the maximum amount of votes for a sprint, across all the sprints
     *
     * @return int
     */
    public function getMaxOverall(): int
    {
        $max = 0;
        foreach ($this->_votes as $s => $votes) {
            $max = max($max, count($votes));
        }
        return $max;
    }

    /**
     * To String
     *
     * @return string
     */
    public function __toString(): string
    {
        return json_encode($this->_votes);
    }

    /**
     * Get the MAX Vote
     *
     * @return int
     */
    public static function getMaxVote(): int
    {
        return self::VOTE_MAX;
    }

    /**
     * Get the range of "Happy" Votes
     *
     * @return array
     */
    public static function getHappyVotes(): array
    {
        return range(self::VOTE_MAX, (int) ceil(self::VOTE_MAX/2), -1);
    }

    /**
     * Get the range of "Unhappy" Votes
     *
     * @return array
     */
    public static function getUnhappyVotes(): array
    {
        return range((int) floor(self::VOTE_MAX/2), 0, -1);
    }
}
