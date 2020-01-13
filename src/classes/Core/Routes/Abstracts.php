<?php
/**
 * Implementation for the routes
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implementation for the routes
 *
 * @package Core\Routes
 */
abstract class Abstracts
{
    /**
     * Implement the /views URIs (HTML response expected)
     * @param RouteCollectorProxy $group
     */
    abstract public static function views(RouteCollectorProxy $group): void;

    /**
     * Implement the /api URIs (RESTFUL: JSON response expected)
     * @param RouteCollectorProxy $group
     */
    abstract public static function api(RouteCollectorProxy $group): void;
}