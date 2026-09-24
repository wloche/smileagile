<?php
/**
 * Class Coverage
 *
 * @see https://tarunlalwani.com/post/php-code-coverage-web-selenium/
 */

namespace Scripts;

/**
 * Class Coverage
 */
class Coverage
{
    private $name = '';

    public function __construct()
    {
        $this->name = (isset($_COOKIE['test_name']) && !empty($_COOKIE['test_name'])) ? $_COOKIE['test_name'] : 'unknown_test_' . time();

        xdebug_set_filter(
            XDEBUG_FILTER_CODE_COVERAGE,
            defined('XDEBUG_PATH_EXCLUDE') ? XDEBUG_PATH_EXCLUDE : XDEBUG_PATH_BLACKLIST,
            [ dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR ]
        );
        xdebug_start_code_coverage(XDEBUG_CC_UNUSED | XDEBUG_CC_DEAD_CODE);
    }

    private function write()
    {
        $coverageName = dirname(__DIR__, 2) . '/logs/coverages/coverage-' . $this->name . '-' . microtime(true);

        try {
            xdebug_stop_code_coverage(false);
            $codeCoverage = json_encode(xdebug_get_code_coverage());
            file_put_contents($coverageName . '.json', $codeCoverage);
        } catch (\Exception $e) {
            file_put_contents($coverageName . '.error', $e->getMessage());
        }
    }

    public function __destruct()
    {
        try {
            $this->write();
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }
}

$coverage = new Coverage();
