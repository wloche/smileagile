<?php
/**
 * Class XdebugCoverage
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class XdebugCoverage
 *
 * @package Core\Middleware
 */
class XdebugCoverage implements MiddlewareInterface
{

    /** @var Container */
    private $_container;
    /** @var string Name */
    private $_testName;
    /** @var bool Extention */
    private $_extension;

    /**
     * Constructor
     *
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->_container = $container;
        $this->_extension = extension_loaded('xdebug');
    }

    /**
     * Check for the 'testName' header
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->_extension && $request->getHeader('testName')) {
            $this->_testName = $request->getHeader('testName')[0];

            \xdebug_set_filter(
                \XDEBUG_FILTER_CODE_COVERAGE,
                \XDEBUG_PATH_BLACKLIST,
                [ dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR ]
            );
            \xdebug_start_code_coverage(\XDEBUG_CC_UNUSED | \XDEBUG_CC_DEAD_CODE);
        }

        return $handler->handle($request);
    }

    /**
     * Write the coverage logs
     */
    private function write(): void
    {
        $coverageName = dirname(__DIR__, 4) . '/logs/coverages/coverage-' . $this->_testName . '-' . microtime(true);

        try {
            \xdebug_stop_code_coverage(0);
            $codeCoverage = json_encode(\xdebug_get_code_coverage());
            file_put_contents($coverageName . '.json', $codeCoverage);
        } catch (\Exception $e) {
            file_put_contents($coverageName . '.error', $e->getMessage());
        }
    }

    /**
     * Destructor
     */
    public function __destruct()
    {
        if (!$this->_testName) {
            return;
        }

        try {
            $this->write();
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }

}