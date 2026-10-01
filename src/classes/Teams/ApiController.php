<?php
/**
 * Class Controller
 *
 * @package Teams
 */

namespace Teams;

use Core\Env;
use Core\Image;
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
     * Update the team's picture
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws NotFound
     * @throws Range
     * @throws Runtime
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

        $dir = dirname(dirname(dirname(__DIR__))) . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, ['public', 'images', 'teams']); // '/Users/qxr9211/git-clone/team_happiness_service/public/images/teams';

        if (!is_dir($dir) && !mkdir($dir) && !is_dir($dir)) {
            throw new Runtime("'$dir' cannot be created");
        }

        $uploadedFiles = $request->getUploadedFiles();
        $uploadedFile = $uploadedFiles['picture'];

        if ($uploadedFile->getError() === UPLOAD_ERR_OK) {
            $filename = $this->moveUploadedFile($dir, $uploadedFile, $resource);
            $response->getBody()->write(json_encode([ 'picture_name' => $resource->getPictureName() ]));

            $mapper = new Mapper($this->getModule('db'));
            $mapper->updatePicture($resource->setPictureName($filename));
        }

        return $response->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Moves the uploaded file to the upload directory and assigns it a name
     * based on the team ID + UUID
     *
     * @param string $directory directory to which the file is moved
     * @param UploadedFileInterface $uploadedFile file uploaded file to move
     * @param Entity $resource
     * @return string filename of moved file
     * @throws Range
     *
     * @todo Try to validate the image via the {@see UploadedFileInterface}, before having to move it locally
     */
    private function moveUploadedFile($directory, UploadedFileInterface $uploadedFile, Entity $resource): string
    {
        $extension = pathinfo($uploadedFile->getClientFilename(), PATHINFO_EXTENSION);
        $filename = $resource->getId() . '_' . $resource->getUuid() . '.' . $extension;
        $filenameTemp = $resource->getId() . '_' . $resource->getUuid() . '-temp.' . $extension;

        $pathTemp = $directory . DIRECTORY_SEPARATOR . $filenameTemp;
        $uploadedFile->moveTo($pathTemp);

        try {
//            $image = Image::factory($uploadedFile);
            $image = Image::factory($pathTemp);
        } catch (\Exception $e) {
            unlink($pathTemp);
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new Range($e->getMessage());
        }

        if (!rename($pathTemp, $directory . DIRECTORY_SEPARATOR . $filename)) {
            trigger_error("Cannot move '$pathTemp'", E_USER_WARNING);
            throw new Range("Cannot move '$pathTemp'");
        }

        return $filename;
    }

}