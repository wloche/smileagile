<?php
/**
 * Class Link
 *
 * @package Tokens
 */

declare(strict_types=1);

namespace Tokens;

use Core\DatabaseEntity;
use Core\Exception;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Link
 *
 * A public chart link opened: its token checked, a team's as a department's
 *
 * @package Tokens
 */
final class Link
{
    /**
     * The link's token: valid (signed, issued by this host, not expired), for this team or department, and the one
     * stored for it (not revoked nor replaced)
     *
     * @param Request $request
     * @param DatabaseEntity&ResourceInterface $resource The path's team or department
     * @param string $jwt The path's token
     * @param \PDO $db
     * @return Entity The stored link
     *
     * @throws Exception\Forbidden
     * @throws Exception\Unauthorized Expired
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    public static function verify(Request $request, DatabaseEntity&ResourceInterface $resource, string $jwt, \PDO $db): Entity
    {
        try {
            $token = \Auth\Jwt::parse($jwt);
        } catch (\Exception $e) {
            throw new Exception\Forbidden('Token is invalid');
        }

        if (!$token->hasBeenIssuedBy($request->getUri()->getHost())) {
            throw new Exception\Forbidden('Token has been issued for another service');
        }
        if ($token->isExpired(new \DateTime())) {
            throw new Exception\Unauthorized('Token has expired');
        }

        if (
            $token->claims()->get('resource') !== $resource->getResourceId()
            || $token->claims()->get('resource-id') !== $resource->getId()
        ) {
            throw new Exception\Forbidden('Resource not allowed via this token');
        }

        //--- Revoked or replaced: only the stored token opens the chart
        $mapper = new Mapper($db);
        try {
            $stored = $resource->getResourceId() === \Auth\Acl::RESOURCE_ORGANIZATIONS
                ? $mapper->getByOrganization($resource->getId())
                : $mapper->getByTeam($resource->getId());
        } catch (Exception\NotFound $e) {
            throw new Exception\Forbidden('Token has been revoked');
        }
        if (!hash_equals((string) $stored->getJwt(), $jwt)) {
            throw new Exception\Forbidden('Token has been revoked');
        }

        return $stored;
    }
}
