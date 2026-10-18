<?php
/**
 * Class Controller
 *
 * @package Teams
 */

namespace Teams;

use Core\Env;
use Core\Exception\NotFound;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Core\Exception\BadRequest;
use Core\Exception\NotImplemented;
use Core\Exception\Conflict;
use Core\Exception\Forbidden;
use Core\Exception\Runtime;
use Core\Exception\Range;

use Psr\Http\Message\UploadedFileInterface;
use Fig\Http\Message\StatusCodeInterface;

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
    public function getAll(Request $request, Response $response): Response
    {
        //--- The user's own teams, as loaded and checked by the ACL (Auth\ResourceFactory), never all the teams (#929)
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
    public function create(Request $request, Response $response, array $args): Response
    {
        $this->getModule('logger')->info("POST team");
        $resource = $request->getAttribute('resource');

        /* @var $parsedBody \Core\Patches */
        $parsedBody = \Core\Request::getParsedBody($request);

        //--- Its creator's limits: a new account's quota, the day's teams (Users\Limits)
        $userId = (int) $request->getAttribute('loggedUserId');
        $limits = new \Users\Limits($this->getModule('db'));
        $limits->checkTeamsQuota((new \Users\Mapper($this->getModule('db')))->getById($userId));
        $limits->consume($userId, \Users\Limits::TEAM);

        try {
            $team = new Entity($parsedBody);
            $mapper = new Mapper($this->getModule('db'));
            $newTeam = $mapper->save($team);

            $mapperOwner = new \Ownership\Mapper($this->getModule('db'));
            $mapperOwner->saveTeam($newTeam, $request->getAttribute('loggedUserId'));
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
                'user_id'  => $request->getAttribute('loggedUserId'),
                'resource' => \Auth\Acl::RESOURCE_TEAMS,
                'team_id'  => $team_id
            ]
        );
        $ownerMapper->delete($owner);

        $mapper = new Mapper($this->getModule('db'));
        $mapper->delete($team_id);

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
     * @throws NotImplemented
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
        }

        $team_id = (int) $args['team_id'];
        if ($resource->getId() !== $team_id) {
            throw new NotFound('Team does not exist');
        }

        /* @var $resource Entity */
        $parsedBody = \Core\Request::getParsedBody($request);
        $team = $resource->fromArray($parsedBody);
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
    public function export(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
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
    public function uploadPicture(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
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
        if ($previous !== '' && $previous !== $name) {
            Pictures\Storages::forName($previous)?->delete($previous);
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

}