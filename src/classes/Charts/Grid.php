<?php
/**
 * Class Grid
 *
 * @package Core
 */

namespace Charts;

use Core\Exception\Runtime;
use \Core\Settings;

/**
 * Class Grid
 *
 * @uses Votes
 * @uses Settings
 *
 * @package Core
 */
abstract class Grid
{
    /** @var \Votes\Votes Votes */
    protected $_votes;

    /** @var Settings Settings */
    protected $_settings;

    /** @var string Content type */
    protected const CONTENT_TYPE = '';

    /**
     * @todo Use \Votes\Votes::getMaxVote()
     * @var int Max vote
     */
    public const VOTE_MAX = 5;

    /**
     * Grid constructor
     *
     * @param Settings $settings
     * @param \Votes\Votes $votes
     */
    public function __construct(Settings $settings, \Votes\Votes $votes)
    {
        $this->_settings = $settings;
        $this->_votes    = $votes;
        $this->_init();
    }

    /**
     * Initialization
     *
     * @uses Votes
     */
    abstract protected function _init();

    /**
     * Get the PNG
     *
     * @return false|string
     */
    abstract public function getImage();

    /**
     * Get @see CONTENT_TYPE
     * @return string
     * @throws Runtime
     */
    final public function getContentType(): string
    {
        if (!static::CONTENT_TYPE) {
            throw new Runtime(get_class($this) . '::CONTENT_TYPE must be defined');
        }
        return static::CONTENT_TYPE;
    }

    /**
     * Draw the axis
     */
    abstract protected function _axis();

    /**
     * Get X based on the sprint
     *
     * @param int $sprint 1-10
     *
     * @return int
     */
    protected function _getAbs($sprint): int
    {
        $numSp = $this->_votes->getNbSurveys();
        if ($sprint > $numSp || $sprint < 0) {
            throw new \OutOfBoundsException("Sprint must be between 0 and $numSp");
        }

        $m = $this->_settings->grid->margin;
        $w = $this->_settings->chart->width;

        return (int) (($w - $m) * ($sprint - .5) / $numSp) + $m;
    }

    /**
     * Get Y given a vote
     *
     * @param int $vote 0-{VOTE_MAX}
     *
     * @return int
     */
    protected function _getOrd($vote)
    {
//        if ($vote > self::VOTE_MAX || $vote < 0) {
//            throw new OutOfBoundsException('Vote must be between 0 and ' . self::VOTE_MAX);
//        }

        $m = $this->_settings->grid->margin;
        $h = $this->_settings->chart->height;

        return $h - $m - (int) (($h - $m) * $vote / (self::VOTE_MAX + .5));
    }

    /**
     * Allocate a color
     *
     * @param $hex RGB + Alpha (00-7f)
     *
     * @return false|int
     */
    abstract protected function _colorAllocateHex($hex);

    /**
     * Draw a gradient ellipse using alpha
     *
     * @param int $cx Center X
     * @param int $cy Center Y
     * @param int $w Width
     * @param int $h Height
     * @param int $ic Internal color
     * @param int $oc Outer color
     */
    abstract protected function _gradientEllipseAlpha($cx, $cy, $w, $h, $ic, $oc);

    /**
     * Draw a Vote (bubble)
     *
     * @param int $sprint Sprint [1-10]
     * @param int $vote Score [0-5]
     * @param int $num How many votes
     */
    abstract protected function drawVote($sprint, $vote, $num);

    /**
     * Draw the sprint labels
     *
     * @param array $sprintNames Sprint names
     */
    abstract protected function drawSprints(array $sprintNames);

    /**
     * Draw scale
     */
    abstract protected function drawScale();

    /**
     * Draw the labels on axis
     *
     * @param array $sprintNames Sprint names
     */
    public function drawLabels(array $sprintNames)
    {
        $this->drawSprints($sprintNames);
        $this->drawScale();
    }

    /**
     * Draw the votes (bubbles)
     */
    public function drawVotes()
    {
        foreach ($this->_votes->getAggregatedPerSprint() as $sprint => $votes) {
            foreach ($votes as $happiness => $n) {
                $this->drawVote($sprint, $happiness, $n);
            }
        }
    }

    /**
     * Draw the average
     */
    abstract public function drawAverage();

    /**
     * Draw the deviation
     */
    abstract public function drawDeviation();

}