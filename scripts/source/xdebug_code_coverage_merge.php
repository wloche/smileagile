<?php
/**
 * Merge the Xdebug coverages of each test (logs/coverages/*.json) into the Clover and HTML reports
 *
 * Requires XDEBUG_MODE=coverage
 *
 * @see https://tarunlalwani.com/post/php-code-coverage-web-selenium/
 */

declare(strict_types=1);

use SebastianBergmann\CodeCoverage\CodeCoverage;
use SebastianBergmann\CodeCoverage\Data\RawCodeCoverageData;
use SebastianBergmann\CodeCoverage\Driver\Selector;
use SebastianBergmann\CodeCoverage\Filter;
use SebastianBergmann\CodeCoverage\Report\Facade as ReportFacade;
use SebastianBergmann\FileIterator\Facade as FileIteratorFacade;

$rootDir = dirname(__DIR__, 2);

require_once $rootDir . '/vendor/autoload.php';

$coverages = glob($rootDir . '/logs/coverages/*.json') ?: [];

//--- Only report on these files
$filter = new Filter();
$filter->includeFiles((new FileIteratorFacade())->getFilesAsArray(
    [$rootDir . DIRECTORY_SEPARATOR . 'public', $rootDir . DIRECTORY_SEPARATOR . 'src'],
    '.php'
));

$coverage = new CodeCoverage((new Selector())->select($filter), $filter);
$count = count($coverages);
$i = 0;

foreach ($coverages as $coverage_file)
{
    $i++;
    echo "Processing coverage ($i/$count) from $coverage_file". PHP_EOL;
    $codecoverageData = json_decode((string) file_get_contents($coverage_file), true);
    if (!is_array($codecoverageData)) {
        echo "Skipping invalid coverage file $coverage_file" . PHP_EOL;
        continue;
    }
    $test_name = str_ireplace("coverage-Tests_", "", basename($coverage_file,".json"));
    echo "Processing coverage ($i/$count) from $test_name". PHP_EOL;
    $coverage->append(RawCodeCoverageData::fromLineCoverage($codecoverageData), $test_name);
}

echo "Generating final report..." . PHP_EOL;

$report = ReportFacade::fromObject($coverage);
$report->renderClover($rootDir . '/docs/coverage-report/clover.xml');
$report->renderHtml($rootDir . '/docs/coverage-report');

echo "Report generated successfully". PHP_EOL;
