<?php
/**
 * Class PermissionTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\Acl;
use Auth\Permission;
use PHPUnit\Framework\Attributes\Test;
use Slim\Interfaces\RouteInterface;
use Tests\Core\UnitTest;

/**
 * Class PermissionTest
 *
 * The routes' permissions: set where a route is registered, none (refused) otherwise; every route of the app has one
 *
 * @package Tests\UnitTests
 */
class PermissionTest extends UnitTest
{

    #[Test]
    public function setAndRead(): void
    {
        $route = $this->createStub(RouteInterface::class);
        $other = $this->createStub(RouteInterface::class);

        $this->assertSame($route, Permission::set($route, 'teams.canReadOwn'), 'The route returned');
        Permission::set($other, Acl::PRIVILEGE_GUEST);

        $this->assertSame('teams.canReadOwn', Permission::of($route));
        $this->assertSame(Acl::PRIVILEGE_GUEST, Permission::of($other), 'Each route its own');
    }

    #[Test]
    public function noneByDefault(): void
    {
        $this->assertSame(Acl::PRIVILEGE_NONE, Permission::of($this->createStub(RouteInterface::class)), 'A route without');
        $this->assertSame(Acl::PRIVILEGE_NONE, Permission::of(null), 'No route');
    }

    #[Test]
    public function everyRouteHasOne(): void
    {
        $without = [];
        foreach ((new \Core\App())->get()->getRouteCollector()->getRoutes() as $route) {
            if (Permission::of($route) === Acl::PRIVILEGE_NONE) {
                $without[] = implode(',', $route->getMethods()) . ' ' . $route->getPattern();
            }
        }

        $this->assertSame([], $without, 'Set with Permission::set() where the route is registered');
    }
}
