<?php
/**
 * Class Controller
 *
 * @package Core
 */
declare(strict_types=1);

namespace Core;

use Psr\Container\ContainerInterface;

/**
 * Class Controller
 *
 * @package Core
 */
abstract class Controller
{

    /** @var ContainerInterface Container */
    private $_container;

    /**
     * Constructor
     *
     * Receives container instance
     *
     * @param ContainerInterface $container Container via DI
     */
    final public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }

    /**
     * Getter on Container
     *
     * @return ContainerInterface
     */
    final public function getContainer(): ContainerInterface
    {
        return $this->_container;
    }

    /**
     * Getter on Container
     *
     * @param string $module Module to retrieve from the container
     *
     * @return mixed
     */
    final public function getModule(string $module)
    {
        if (!$this->_container->has($module)) {
            throw new \RuntimeException(get_class($this) . '::' . __METHOD__ . "(): $module is not defined");
        }
        return $this->_container->get($module);
    }

}