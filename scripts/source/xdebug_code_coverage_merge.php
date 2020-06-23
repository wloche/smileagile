<?php
/**
 * @see https://tarunlalwani.com/post/php-code-coverage-web-selenium/
 */

require_once __DIR__ . '../../../vendor/autoload.php';

$coverages = glob(dirname(__DIR__, 2) . '/logs/coverages/*.json');

$coverage = new SebastianBergmann\CodeCoverage\CodeCoverage;
$coverage->filter()->addDirectoryToWhitelist(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public', 'php');
$coverage->filter()->addDirectoryToWhitelist(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'src', 'php');
$count = count($coverages);
$i = 0;

foreach ($coverages as $coverage_file)
{
    $i++;
    echo "Processing coverage ($i/$count) from $coverage_file". PHP_EOL;
    $codecoverageData = json_decode(file_get_contents($coverage_file), JSON_OBJECT_AS_ARRAY);
    $test_name = str_ireplace("coverage-Tests_", "", basename($coverage_file,".json"));
    echo "Processing coverage ($i/$count) from $coverage_file: $test_name". PHP_EOL;
    $coverage->append($codecoverageData, $test_name);
}

echo "Generating final report..." . PHP_EOL;

$writer = new \SebastianBergmann\CodeCoverage\Report\Clover;
$writer->process($coverage, dirname(__DIR__, 2) . '/docs/coverage-report/clover.xml');

$writer = new \SebastianBergmann\CodeCoverage\Report\Html\Facade;
$writer->process($coverage, dirname(__DIR__, 2) . '/docs/coverage-report');

echo "Report generated successfully". PHP_EOL;