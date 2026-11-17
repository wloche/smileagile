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

    /**
     * Constructor
     *
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->_container = $container;
    }

    /**
     * Check for the 'testName' header
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getHeader('testName')) {
            $this->_testName = $request->getHeader('testName')[0];

            \xdebug_set_filter(
                \XDEBUG_FILTER_CODE_COVERAGE,
                defined('\XDEBUG_PATH_EXCLUDE') ? \XDEBUG_PATH_EXCLUDE : \XDEBUG_PATH_BLACKLIST,
                [ dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR ]
            );
            \xdebug_start_code_coverage(\XDEBUG_CC_UNUSED | \XDEBUG_CC_DEAD_CODE);
        }

        return $handler->handle($request);
    }

    /**
     * Write the JSON coverage file
     */
    private function write(): void
    {
        if ($this->_testName === null) {
            return;
        }

        $coverageName = dirname(__DIR__, 4) . '/logs/coverages/coverage-' . $this->_testName . '-' . microtime(true);

        try {

            //### Hack dependent on PHP / XDebug version ###//
            $booleanRequired = false;
            $refFunction = new \ReflectionFunction('xdebug_stop_code_coverage');
            $parameters = $refFunction->getParameters();
            foreach ($parameters as $parameter) {
                if ($parameter->getName() === 'cleanUp') {
                    if ($parameter->getType() == "bool") {
                        $booleanRequired = true;
                    }
                }
            }
            if ($booleanRequired) {
                \xdebug_stop_code_coverage(false);
            } else {
                \xdebug_stop_code_coverage(0);
            }
            //### /Hack dependent on PHP / XDebug version ###//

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
        try {
            $this->write();
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }

}