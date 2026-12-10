<?php
/**
 * Class ApiController
 *
 * @package McpServer\AccessLog
 */

declare(strict_types=1);

namespace McpServer\AccessLog;

use Core\Exception\BadRequest;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Spec as OAS;

/**
 * Class ApiController
 *
 * The access log of the MCP server, for the site administrators.
 *
 * @package McpServer\AccessLog
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * GET /api/mcp/access-logs: the entries, the most recent first
     *
     * Query: `user_id`, `survey_uuid`, `from` and `to` (YYYY-MM-DD, UTC, inclusive), `limit` (50 by default, 1 to 100)
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest
     */
    #[OAS\Operation\Get(
        path: '/api/mcp/access-logs',
        operationId: 'listMcpAccessLogs',
        summary: "The AI assistants' accesses",
        description: 'The reads of comments and the changes made through the MCP server, the latest first',
        tags: ['Administration'],
        parameters: [
            new OAS\Parameter(name: 'user_id', in: 'query', schema: new OAS\Schema(type: 'integer', minimum: 1)),
            new OAS\Parameter(name: 'survey_uuid', in: 'query', schema: new OAS\Schema(type: 'string')),
            new OAS\Parameter(name: 'from', description: 'UTC, inclusive', in: 'query', schema: new OAS\Schema(type: 'string', format: 'date')),
            new OAS\Parameter(name: 'to', description: 'UTC, inclusive', in: 'query', schema: new OAS\Schema(type: 'string', format: 'date')),
            new OAS\Parameter(name: 'limit', in: 'query', schema: new OAS\Schema(type: 'integer', default: 50, maximum: 100, minimum: 1)),
        ],
        responses: [
            new OAS\Response(response: 200, description: 'The entries', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(properties: [
                new OAS\Property(property: 'mcp_access_log_id', schema: new OAS\Schema(type: 'integer')),
                new OAS\Property(property: 'created_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
                new OAS\Property(property: 'tool', schema: new OAS\Schema(type: 'string', example: 'get_survey_comments')),
                new OAS\Property(property: 'user', schema: new OAS\Schema(type: 'object', properties: [
                    new OAS\Property(property: 'user_id', schema: new OAS\Schema(type: 'integer')),
                    new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
                    new OAS\Property(property: 'email', schema: new OAS\Schema(type: 'string')),
                ])),
                new OAS\Property(property: 'token', schema: new OAS\Schema(type: 'object', properties: [
                    new OAS\Property(property: 'api_token_id', schema: new OAS\Schema(type: 'integer')),
                    new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
                    new OAS\Property(property: 'token_prefix', schema: new OAS\Schema(type: 'string')),
                ])),
                new OAS\Property(property: 'survey', schema: new OAS\Schema(type: ['object', 'null'], properties: [
                    new OAS\Property(property: 'survey_uuid', schema: new OAS\Schema(type: 'string')),
                    new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
                    new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer')),
                    new OAS\Property(property: 'team_name', schema: new OAS\Schema(type: 'string')),
                ])),
                new OAS\Property(property: 'team', schema: new OAS\Schema(type: ['object', 'null'], properties: [
                    new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer')),
                    new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
                ])),
            ]))),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $query = $request->getQueryParams();
        $filters = [];

        if (isset($query['user_id'])) {
            $filters['user_id'] = self::positiveInt($query['user_id'], 'user_id');
        }
        if (isset($query['survey_uuid'])) {
            if (!is_string($query['survey_uuid']) || !preg_match('/^[A-Za-z0-9-]{1,64}$/', $query['survey_uuid'])) {
                throw new BadRequest('"survey_uuid" is invalid');
            }
            $filters['survey_uuid'] = $query['survey_uuid'];
        }
        foreach (['from', 'to'] as $date) {
            if (isset($query[$date])) {
                $parsed = is_string($query[$date]) ? \DateTime::createFromFormat('!Y-m-d', $query[$date]) : false;
                if ($parsed === false || $parsed->format('Y-m-d') !== $query[$date]) {
                    throw new BadRequest("\"$date\" must be a date: YYYY-MM-DD");
                }
                $filters[$date] = $query[$date];
            }
        }

        $limit = isset($query['limit']) ? self::positiveInt($query['limit'], 'limit') : Mapper::DEFAULT_LIMIT;
        if ($limit > Mapper::MAX_LIMIT) {
            throw new BadRequest('"limit" must be from 1 to ' . Mapper::MAX_LIMIT);
        }

        $entries = (new Mapper($this->getModule('db')))->search($filters, $limit);

        $response->getBody()->write((string) json_encode($entries));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * A positive integer from the query string
     *
     * @param mixed $value
     * @param string $name
     *
     * @return int
     *
     * @throws BadRequest
     */
    private static function positiveInt($value, string $name): int
    {
        if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
            throw new BadRequest("\"$name\" must be a positive integer");
        }

        return (int) $value;
    }

}
