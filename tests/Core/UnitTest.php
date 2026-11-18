<?php
/**
 * Class UnitTest
 *
 * @package Tests\Core
 */

declare(strict_types=1);

namespace Tests\Core;

use \PHPUnit\Framework\TestCase;

/**
 * Class UnitTest
 *
 * @package Tests\Core
 */
abstract class UnitTest extends TestCase
{
    /** Name: the coverage file's */
    private string $_testName = '';
    /** Whether Xdebug is present */
    private bool $_xdebugPresent = false;

    /**
     * PHPUnit 9 compatibility :)
     * @return string
     */
    public function getName(): string
    {
        return $this->name();
    }

    /**
     * This method is called before each test.
     */
    final protected function setUp(): void
    {
        $this->_testName = str_replace('\\', '_', get_class($this)) . '_' . $this->nameWithDataSet();

        if (!function_exists('\xdebug_set_filter')) {
            return;
        }

        $this->_xdebugPresent = true;
        \xdebug_set_filter(
            \XDEBUG_FILTER_CODE_COVERAGE,
            defined('\XDEBUG_PATH_EXCLUDE') ? \XDEBUG_PATH_EXCLUDE : \XDEBUG_PATH_BLACKLIST,
            [ dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR ]
        );
        \xdebug_start_code_coverage(\XDEBUG_CC_UNUSED | \XDEBUG_CC_DEAD_CODE);
    }

    /**
     * This method is called after each test
     */
    final protected function tearDown(): void
    {
        if (!$this->_xdebugPresent) {
            return;
        }

        $coverageName = dirname(__DIR__, 2) . '/logs/coverages/coverage-' . $this->_testName . '-' . microtime(true);

        try {
            //--- Xdebug 3 (PHP 8): a bool
            \xdebug_stop_code_coverage(false);
            $codeCoverage = (string) json_encode(\xdebug_get_code_coverage());
            file_put_contents($coverageName . '.json', $codeCoverage);
        } catch (\Exception $e) {
            file_put_contents($coverageName . '.error', $e->getMessage());
        }
    }

}