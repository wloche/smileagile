<?php
/**
 * @see https://tarunlalwani.com/post/php-code-coverage-web-selenium/
 */

require_once __DIR__ . '../../../vendor/autoload.php';

$coverages = glob(dirname(__DIR__, 2) . '/logs/coverages/*.json');

$filter = new SebastianBergmann\CodeCoverage\Filter;

function includeDirectory($filter, string $directory): void
{
    foreach ((new SebastianBergmann\FileIterator\Facade)->getFilesAsArray($directory, '.php', '') as $file) {
        $filter->includeFile($file);
    }
}

includeDirectory($filter, dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public');
includeDirectory($filter, dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'src');

$coverage = new SebastianBergmann\CodeCoverage\CodeCoverage(new \SebastianBergmann\CodeCoverage\Driver\XdebugDriver($filter), $filter);
$count = count($coverages);
$i = 0;

foreach ($coverages as $coverage_file)
{
    $i++;
    echo "Processing coverage ($i/$count) from $coverage_file". PHP_EOL;

    $rawCoverage = json_decode(file_get_contents($coverage_file), JSON_OBJECT_AS_ARRAY);
    $codecoverageData = SebastianBergmann\CodeCoverage\Data\RawCodeCoverageData::fromXdebugWithoutPathCoverage($rawCoverage);
    $test_name = str_ireplace("coverage-Tests_", "", basename($coverage_file,".json"));
    echo "Processing coverage ($i/$count) from $test_name". PHP_EOL;
    $coverage->append($codecoverageData, $test_name);
}

echo "Generating final report..." . PHP_EOL;

$writer = new \SebastianBergmann\CodeCoverage\Report\Clover;
$writer->process($coverage, dirname(__DIR__, 2) . '/docs/coverage-report/clover.xml');

$writer = new \SebastianBergmann\CodeCoverage\Report\Html\Facade;
$writer->process($coverage, dirname(__DIR__, 2) . '/docs/coverage-report');

echo "Report generated successfully". PHP_EOL;