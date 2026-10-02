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
use JimTools\JwtAuth\Rules\RuleInterface;

/**
 * Class RequestAclRule
 *
 * Rule to decide by route's permission whether the request should be authenticated or not.
 *
 * @package Auth
 */
final class RequestAclRule implements RuleInterface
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
        // trigger_error(__METHOD__ . '(): ' . $permission, E_USER_NOTICE);
        return (
            $permission !== Acl::PRIVILEGE_NONE
            && $permission !== Acl::PRIVILEGE_GUEST
            && $permission !== Acl::PRIVILEGE_GUEST_LOCAL
        );
    }
}
