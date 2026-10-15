<?php
/**
 * Class ChartGridTest
 *
 * @package Tests\UnitTests
 */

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
    public function theTrendIsTheAveragesRegression(): void
    {
        //--- The sprints without votes left out
        $this->assertSame([1.0, 0.0], Grid::regression([1 => 1.0, 2 => null, 3 => 3.0]));
        $this->assertNull(Grid::regression([1 => 4.0, 2 => null]), 'One average: no trend');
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
