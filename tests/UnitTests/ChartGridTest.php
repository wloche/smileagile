<?php
/**
 * Class ChartGridTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Charts\Formatters\GdGrid;
use Charts\Formatters\SvgGrid;
use Charts\Grid;
use Core\Settings;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;
use Votes\Votes;

/**
 * Class ChartGridTest
 *
 * The morale chart: a stacked bar per sprint, a segment per score, the average and the number of votes above
 *
 * @package Tests\UnitTests
 */
class ChartGridTest extends UnitTest
{
    /**
     * 3 sprints: 3 votes (0, 3, 5), none, 2 votes (4, 4)
     *
     * @return Votes
     */
    private static function votes(): Votes
    {
        $votes = new Votes(10);
        foreach ([0, 3, 5] as $vote) {
            $votes->add(1, $vote);
        }
        $votes->add(3, 4, 2);

        return $votes;
    }

    #[Test]
    public function theSvgHasASegmentPerScoreAndItsLabels(): void
    {
        $grid = new Grid(Settings::getInstance(), self::votes(), new SvgGrid());
        $grid->draw([1 => 'WK1', 2 => 'WK2', 3 => 'WK3']);
        $svg = $grid->getImage();

        $this->assertSame('image/svg+xml', $grid->getContentType());
        //--- The scores' colors: 0, 3, 5 (sprint 1), 4 (sprint 3); 1 and 2 in the legend only
        foreach (Grid::SCORE_COLORS as $score => $color) {
            $this->assertStringContainsString(sprintf('#%08x', $color), $svg, "Score $score");
        }
        $this->assertStringContainsString('>2.7<', $svg, 'Sprint 1: (0 + 3 + 5) / 3');
        $this->assertStringContainsString('>n=3<', $svg);
        $this->assertStringContainsString('>4.0<', $svg, 'Sprint 3');
        $this->assertStringContainsString('>-<', $svg, 'Sprint 2: no vote');
        $this->assertStringContainsString('>100%<', $svg);
        $this->assertStringContainsString('>WK3<', $svg);
        $this->assertStringNotContainsString('>WK4<', $svg, 'A bar per named sprint, not 10');
    }

    #[Test]
    public function theVotesScaleCountsTheVotes(): void
    {
        $grid = new Grid(Settings::getInstance(), self::votes(), new SvgGrid());
        $grid->draw([1 => 'WK1', 2 => 'WK2', 3 => 'WK3'], Grid::SCALE_VOTES);
        $svg = $grid->getImage();

        //--- 3 votes at most: a scale of 4, a line per vote
        foreach (['>0<', '>1<', '>2<', '>3<', '>4<'] as $label) {
            $this->assertStringContainsString($label, $svg);
        }
        $this->assertStringNotContainsString('>100%<', $svg);
    }

    #[Test]
    public function theScaleOfTheVotesIsRound(): void
    {
        $this->assertSame(4, Grid::niceMax(1));
        $this->assertSame(8, Grid::niceMax(8));
        $this->assertSame(20, Grid::niceMax(9));
        $this->assertSame(40, Grid::niceMax(33));
    }

    #[Test]
    public function theUsualRangeComesFromThePreviousSprints(): void
    {
        //--- Sprint 3: from 3.0 and 4.0 (3.5 +/- 0.5); sprint 4: no vote, its range still drawn; sprint 5: from 3, 4, 2
        $ranges = Grid::usualRanges([1 => 3.0, 2 => 4.0, 3 => 2.0, 4 => null, 5 => 3.5]);

        $this->assertNull($ranges[1], 'No previous sprint');
        $this->assertNull($ranges[2], 'One previous sprint: not enough');
        $this->assertSame([3.0, 4.0], $ranges[3]);
        $this->assertSame($ranges[4], $ranges[5], 'The sprints without votes left out');
        $this->assertSame([2.18, 3.82], $ranges[5], '3 +/- 0.82 (the standard deviation of 3, 4 and 2)');
    }

    #[Test]
    public function theUsualRangeIsHalfAPointWideAtLeast(): void
    {
        $ranges = Grid::usualRanges([1 => 4.0, 2 => 4.0, 3 => 4.0]);

        $this->assertSame([3.75, 4.25], $ranges[3]);
    }

    #[Test]
    public function anAverageIsAboveWithinOrBelowItsUsualRange(): void
    {
        $this->assertSame(1, Grid::rangeStatus(4.5, [3.0, 4.0]));
        $this->assertSame(0, Grid::rangeStatus(4.0, [3.0, 4.0]));
        $this->assertSame(-1, Grid::rangeStatus(2.9, [3.0, 4.0]));
        $this->assertSame(0, Grid::rangeStatus(1.0, null), 'No range: within');
    }

    #[Test]
    public function theSvgScalesToItsContainer(): void
    {
        $grid = new Grid(Settings::getInstance(), self::votes(), new SvgGrid());
        $grid->draw([1 => 'WK1', 2 => 'WK2', 3 => 'WK3']);
        $width = Settings::getInstance()->chart->width;
        $height = Settings::getInstance()->chart->height;

        $root = simplexml_load_string($grid->getImage());
        $this->assertNotFalse($root);
        $this->assertSame("0 0 $width $height", (string) $root['viewBox'], 'Its drawing scales');
        $this->assertSame((string) $width, (string) $root['width'], 'Its size, for an image without one');
        $this->assertSame((string) $height, (string) $root['height']);
        $this->assertStringContainsString('width: 100%', (string) $root->style, 'Opened alone: the window\'s width');
    }

    #[Test]
    public function thePngHasTheChartSize(): void
    {
        $grid = new Grid(Settings::getInstance(), self::votes(), new GdGrid());
        $grid->draw([1 => 'WK1', 2 => 'WK2', 3 => 'WK3']);
        $png = $grid->getImage();

        $this->assertSame('image/png', $grid->getContentType());
        $size = getimagesizefromstring($png);
        $this->assertSame(Settings::getInstance()->chart->width, $size[0]);
        $this->assertSame(Settings::getInstance()->chart->height, $size[1]);
    }
}
