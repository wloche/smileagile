<?php
/**
 * Class RequestAclRule
 *
 * Rule to decide by route's permission whether the request should be authenticated or not.
 *
 * @package Auth
 */

declare(strict_types=1);

namespace Auth;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Routing\Route;
use Slim\Routing\RouteContext;

/**
 * Class RequestAclRule
 *
 * Rule to decide by route's permission whether the request should be authenticated or not.
 *
 * @package Auth
 */
final class RequestAclRule
{
    public function __invoke(ServerRequestInterface $request): bool
    {
        //--- Already authenticated by a personal access token (/mcp): not by the JWT
        if ($request->getAttribute(McpAccessTokenMiddleware::ATTRIBUTE) !== null) {
            return false;
        }

        $routeContext = RouteContext::fromRequest($request);
        $route = $routeContext->getRoute();

        /** @var $route Route */
        $permission = $route->getArgument('permission', Acl::PRIVILEGE_NONE);
        return (
            $permission !== Acl::PRIVILEGE_NONE
            && $permission !== Acl::PRIVILEGE_GUEST
            && $permission !== Acl::PRIVILEGE_GUEST_LOCAL
        );
    }
}
