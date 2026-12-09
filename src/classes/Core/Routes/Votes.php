<?php
/**
 * Implements the routes for Votes
 *
 * @package Core\Routes
 */
declare(strict_types=1);
namespace Core\Routes;

use Votes\ApiController as VotesApiController;

use Slim\Routing\RouteCollectorProxy;

/**
 * Implements the routes for Votes
 *
 * @package Core\Routes
 */
class Votes extends Abstracts
{

    /** @inheritDoc */
    public static function views(RouteCollectorProxy $group): void
    {
    }

    /** @inheritDoc */
    public static function api(RouteCollectorProxy $group): void
    {
    }

}