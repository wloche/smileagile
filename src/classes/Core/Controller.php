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

    /**
     * A page reloading the URL from this site, so that the browser sends the SameSite=strict cookie
     *
     * A navigation coming from another site (an OAuth client, a social login provider) doesn't send it, nor does a
     * redirect: a page of this site loading the URL does.
     *
     * @param \Psr\Http\Message\ResponseInterface $response
     * @param string $url A path on this site
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    protected static function bounce(\Psr\Http\Message\ResponseInterface $response, string $url): \Psr\Http\Message\ResponseInterface
    {
        $url = htmlspecialchars($url, ENT_QUOTES);
        $response->getBody()->write(
            '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=' . $url . '">'
            . '<title>SmileAgile</title></head><body><a href="' . $url . '">Continue</a></body></html>'
        );

        return $response->withHeader('Content-Type', 'text/html; charset=utf-8')->withHeader('Cache-Control', 'no-store');
    }

}