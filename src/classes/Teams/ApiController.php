<?php
/**
 * Class Controller
 *
 * @package Teams
 */

declare(strict_types=1);

namespace Teams;

use Core\Env;
use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Core\Exception\BadRequest;
use Core\Exception\Conflict;
use Core\Exception\Forbidden;
use Core\Exception\Runtime;
use Core\Exception\Range;

use Psr\Http\Message\UploadedFileInterface;
use Fig\Http\Message\StatusCodeInterface;
use OpenApi\Spec as OAS;

/**
 * Class Controller
 *
 * @package Teams
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * Get all Teams
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     * @throws Range
     */
    #[OAS\Operation\Get(
        path: '/api/teams',
        operationId: 'listTeams',
        summary: 'List your teams',
        description: 'The teams you own, and the ones shared with you',
        tags: ['Teams'],
        responses: [
            new OAS\Response(response: 200, description: 'Your teams', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Team'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function getAll(Request $request, Response $response): Response
    {
        //--- The user's own teams, as loaded and checked by the ACL (Auth\ResourceFactory), never all the teams
        $resource = $request->getAttribute('resource');

        $res = [];
        //--- No team yet: Auth\ResourceFactory gives a new, empty team, not Entities
        if ($resource instanceof Entities) {
            /* @var $team Entity */
            foreach ($resource as $team) {
                $res[] = $team->toArray();
            }
        }
        $response->getBody()->write(json_encode($res));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get one Team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Range
     */
    #[OAS\Operation\Get(
        path: '/api/teams/{team_id}',
        operationId: 'getTeam',
        summary: 'Get a team',
        tags: ['Teams'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id')],
        responses: [
            new OAS\Response(response: 200, description: 'The team', content: new OAS\MediaType\Json(ref: '#/components/schemas/Team')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getOne(Request $request, Response $response, array $args): Response
    {
        $team_id = (int) $args['team_id'];
        $mapper = new Mapper($this->getModule('db'));
        $team = $mapper->getById($team_id);

        //$response->withAddedHeader('Content-Type', 'application/json; charset=utf-8');
        $response->getBody()->write($team->toJson());

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create a Team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict
     * @throws Runtime
     * @throws BadRequest
     * @throws Range
     */
    #[OAS\Operation\Post(
        path: '/api/teams',
        operationId: 'createTeam',
        summary: 'Create a team',
        description: 'You become its owner. A new account owns a few teams until an administrator confirms it; a daily limit applies',
        tags: ['Teams'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/TeamInput')),
        responses: [
            new OAS\Response(response: 201, description: 'The team created', content: new OAS\MediaType\Json(ref: '#/components/schemas/Team')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 409, description: 'A team with this name exists', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, description: 'Without a name, or too long', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $this->getModule('logger')->info("POST team");
        $fields = self::teamFields($request);

        //--- Its creator's limits: a new account's quota, the day's teams (Users\Limits)
        $userId = (int) $request->getAttribute('loggedUserId');
        $limits = new \Users\Limits($this->getModule('db'));
        $limits->checkTeamsQuota((new \Users\Mapper($this->getModule('db')))->getById($userId));
        $limits->consume($userId, \Users\Limits::TEAM);

        try {
            $team = new Entity($fields);
            $mapper = new Mapper($this->getModule('db'));
            $newTeam = $mapper->save($team);

            $mapperOwner = new \Ownership\Mapper($this->getModule('db'));
            $mapperOwner->saveTeam($newTeam, $userId);
        } catch (\PDOException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                trigger_error('Cannot create team: ' . $e->getMessage());
                throw new Conflict('Team already exist');
            }
            throw $e;
        }

        $response->getBody()->write($newTeam->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Delete a Team
     *
     * @param Request $request
     * @param Response $response
     *
     * @param array $args
     *
     * @return Response
     *
     * @throws Forbidden
     * @throws NotFound
     * @throws Runtime
     * @throws Range
     */
    #[OAS\Operation\Delete(
        path: '/api/teams/{team_id}',
        operationId: 'deleteTeam',
        summary: 'Delete a team',
        description: 'Not in production (`403`)',
        tags: ['Teams'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id')],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        $team_id = (int) $args['team_id'];
        $this->getModule('logger')->info("DELETE team#$team_id");

        if (Env::isProd()) {
            throw new Forbidden('Teams cannot be deleted in PROD');
        }

        $ownerMapper = new \Ownership\Mapper($this->getModule('db'));
        $owner = new \Ownership\Entity(
            [
                'user_id'  => (int) $request->getAttribute('loggedUserId'),
                'resource' => \Auth\Acl::RESOURCE_TEAMS,
                'team_id'  => $team_id
            ]
        );
        $ownerMapper->delete($owner);

        $mapper = new Mapper($this->getModule('db'));
        $picture = $mapper->getById($team_id)->getPictureName();
        $mapper->delete($team_id);

        //--- Its picture, once the team is deleted (S3 or the local folder)
        Pictures\Storages::delete($picture);

        return $response->withStatus(204);
    }

    /**
     * Update a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws Conflict
     * @throws NotFound
     * @throws Runtime
     * @throws BadRequest
     * @throws Range Without a name, or too long
     */
    #[OAS\Operation\Put(
        path: '/api/teams/{team_id}',
        operationId: 'updateTeam',
        summary: 'Update a team',
        tags: ['Teams'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id')],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/TeamInput')),
        responses: [
            new OAS\Response(response: 200, description: 'The team updated', content: new OAS\MediaType\Json(ref: '#/components/schemas/Team')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'A team with this name exists', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, description: 'Without a name, or too long', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
        }

        $team_id = (int) $args['team_id'];
        if ($resource->getId() !== $team_id) {
            throw new NotFound('Team does not exist');
        }

        $team = $resource->fromArray(self::teamFields($request));
        try {
            $mapper = new Mapper($this->getModule('db'));
            $newTeam = $mapper->update($team);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Team already exist');
            }

            throw $e;
        }

        $response->getBody()->write($newTeam->toJson());

        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * Export a team and its relatives
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[OAS\Operation\Get(
        path: '/api/teams/{team_id}/export',
        operationId: 'exportTeam',
        summary: 'Export a team',
        description: 'The team, its last 52 surveys and their votes (a score and a comment each, never who voted)',
        tags: ['Teams'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id')],
        responses: [
            new OAS\Response(response: 200, description: 'The export', content: new OAS\MediaType\Json(
                properties: [
                    new OAS\Property(property: 'team', schema: new OAS\Schema(type: 'object', properties: [
                        new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer')),
                        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
                        new OAS\Property(property: 'survey_pattern', schema: new OAS\Schema(type: 'string')),
                        new OAS\Property(property: 'chart_filename', schema: new OAS\Schema(type: ['string', 'null'])),
                    ])),
                    new OAS\Property(property: 'surveys', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'object', properties: [
                        new OAS\Property(property: 'survey_id', schema: new OAS\Schema(type: 'integer')),
                        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
                        new OAS\Property(property: 'is_anonymous', schema: new OAS\Schema(type: 'integer', enum: [0, 1])),
                        new OAS\Property(property: 'is_closed', schema: new OAS\Schema(type: 'integer', enum: [0, 1])),
                        new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer')),
                        new OAS\Property(property: 'valid_from', schema: new OAS\Schema(type: ['string', 'null'], format: 'date')),
                        new OAS\Property(property: 'valid_to', schema: new OAS\Schema(type: ['string', 'null'], format: 'date')),
                    ]))),
                    new OAS\Property(property: 'votes', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'object', properties: [
                        new OAS\Property(property: 'survey_id', schema: new OAS\Schema(type: 'integer')),
                        new OAS\Property(property: 'happiness', schema: new OAS\Schema(type: 'integer', minimum: 0, maximum: 5)),
                        new OAS\Property(property: 'comment', schema: new OAS\Schema(type: ['string', 'null'])),
                    ]))),
                ],
            )),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function export(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
        }

        $team_id = (int) $args['team_id'];
        if ($resource->getId() !== $team_id) {
            throw new NotFound('Team does not exist');
        }

        //--- Extracting Surveys
        $surveysMapper = new \Surveys\Mapper($this->getModule('db'));
        $surveys = $surveysMapper->getByTeamId($team_id, null, 52);
        $surveysExport = [];
        /* @var $survey \Surveys\Entity */
        foreach ($surveys as $survey) {
            $surveysExport[] = $survey->toArray(true, [ 'survey_id', 'name', 'is_anonymous', 'is_closed', 'team_id', 'valid_from', 'valid_to' ]);
        }

        //--- Extracting Votes
        $votesMapper = new \Votes\Mapper($this->getModule('db'));
        $votes = $votesMapper->getByTeamId($team_id);
        $votesExport = [];
        foreach ($votes as $vote) {
            $votesExport[] = [
                'survey_id' => $vote['survey_id'],
                'happiness' => $vote['happiness'],
                'comment'   => $vote['comment']
            ];
        }

        //--- Actual data
        $export = [
            'team'    => $resource->toArray(true, [ 'team_id', 'name', 'survey_pattern', 'chart_filename' ]),
            'surveys' => $surveysExport,
            'votes'   => $votesExport,
        ];

        $response->getBody()->write(json_encode($export));

        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * Update the team's picture: checked (Picture::check(), 1200×630 at least, JPEG or PNG, 5 MB at most: never
     * resized), kept by its storage (S3 in production, the local folder otherwise), the previous one deleted; no file:
     * nothing changes
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws NotFound
     * @throws Runtime
     * @throws \Core\Exception\Unprocessable Not a JPEG or PNG of 1200×630 at least, 5 MB at most
     */
    #[OAS\Operation\Post(
        path: '/api/teams/{team_id}/picture',
        operationId: 'uploadTeamPicture',
        summary: "Upload a team's picture",
        description: "The vote page's sharing image: a JPEG or PNG, 1200×630 at least, 5 MB at most, never resized. Without a file, nothing changes (`204`)",
        tags: ['Teams'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id')],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OAS\Schema(properties: [new OAS\Property(property: 'picture', schema: new OAS\Schema(type: 'string', format: 'binary'))]),
        )),
        responses: [
            new OAS\Response(response: 201, description: 'The picture saved', content: new OAS\MediaType\Json(properties: [
                new OAS\Property(property: 'picture_name', schema: new OAS\Schema(type: 'string')),
                new OAS\Property(property: 'url', schema: new OAS\Schema(type: 'string')),
                new OAS\Property(property: 'width', schema: new OAS\Schema(type: 'integer')),
                new OAS\Property(property: 'height', schema: new OAS\Schema(type: 'integer')),
                new OAS\Property(property: 'may_be_cropped', schema: new OAS\Schema(type: 'boolean', description: 'Not 1.91:1: the chats may crop it')),
            ])),
            new OAS\Response(response: 204, description: 'No file: nothing changed'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 422, description: 'Not a JPEG or PNG of 1200×630 at least, 5 MB at most', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function uploadPicture(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
        }

        $team_id = (int) $args['team_id'];
        if ($resource->getId() !== $team_id) {
            throw new NotFound('Team does not exist');
        }

        $uploadedFile = $request->getUploadedFiles()['picture'] ?? null;
        if (!$uploadedFile instanceof UploadedFileInterface || $uploadedFile->getError() === UPLOAD_ERR_NO_FILE) {
            return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
        }
        if ($uploadedFile->getError() !== UPLOAD_ERR_OK) {
            //--- Over PHP's own limits (upload_max_filesize) or an interrupted upload
            throw new \Core\Exception\Unprocessable('The picture could not be uploaded (error ' . $uploadedFile->getError() . ')');
        }

        //--- Checked as uploaded, then kept by its storage
        $temp = tempnam(sys_get_temp_dir(), 'team-picture-');
        try {
            $uploadedFile->moveTo($temp);
            [$extension, $mimeType, $width, $height] = Picture::check($temp);
            (new \Users\Limits($this->getModule('db')))->consume((int) $request->getAttribute('loggedUserId'), \Users\Limits::PICTURE);
            $name = Pictures\Storages::forUpload()->put($temp, $resource, $extension, $mimeType, $width, $height);
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }

        $previous = (string) $resource->getPictureName();
        (new Mapper($this->getModule('db')))->updatePicture($resource->setPictureName($name));
        if ($previous !== $name) {
            Pictures\Storages::delete($previous);
        }

        $response->getBody()->write(json_encode([
            'picture_name'   => $name,
            'url'            => $resource->getPictureName(true),
            'width'          => $width,
            'height'         => $height,
            'may_be_cropped' => Picture::mayBeCropped($width, $height),
        ]));

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Remove the team's picture: deleted from its storage (S3 or the local folder), `picture_name` emptied; the vote
     * link's preview back to the site's image. No picture: nothing to do
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws NotFound
     * @throws Runtime
     */
    #[OAS\Operation\Delete(
        path: '/api/teams/{team_id}/picture',
        operationId: 'deleteTeamPicture',
        summary: "Remove a team's picture",
        description: "The vote page's sharing image goes back to SmileAgile's. No picture: nothing to do (`204` too)",
        tags: ['Teams'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id')],
        responses: [
            new OAS\Response(response: 204, description: 'Removed, or no picture'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function deletePicture(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($resource));
        }

        $team_id = (int) $args['team_id'];
        if ($resource->getId() !== $team_id) {
            throw new NotFound('Team does not exist');
        }

        $picture = $resource->getPictureName();
        if ((string) $picture !== '') {
            //--- The team first: a storage's failure leaves an orphan file, never a team pointing to nothing
            (new Mapper($this->getModule('db')))->updatePicture($resource->setPictureName(null));
            Pictures\Storages::delete($picture);
        }

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * A team's fields from the request's body (creation, update, a team's import): its name, survey pattern, chart's
     * file name and survey wording. Never its ID, its UUID nor its picture: the picture's name is its upload's, the
     * previous one deleted at the next upload
     *
     * @param Request $request
     *
     * @return array{name?: mixed, survey_pattern?: mixed, chart_filename?: mixed, survey_wording?: mixed}
     *
     * @throws BadRequest Not a JSON body
     */
    private static function teamFields(Request $request): array
    {
        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            return [];
        }

        return array_intersect_key($parsedBody, array_flip(['name', 'survey_pattern', 'chart_filename', 'survey_wording']));
    }

}