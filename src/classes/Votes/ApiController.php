<?php
/**
 * Class ApiController
 *
 * @package Votes
 */

declare(strict_types=1);

namespace Votes;

use Core\Exception\Conflict;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \Slim\Exception\HttpBadRequestException;
use OpenApi\Spec as OAS;

/**
 * Class ApiController
 *
 * A survey's votes, the REST routes the vote page calls (anonymous, under /surveys)
 *
 * @package Votes
 */
class ApiController extends \Core\Controller\Api
{
    /**
     * Create a Vote on a given survey_uuid
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws Runtime  Missing {survey_id} in the path
     * @throws NotFound Survey does not exist
     * @throws Range    Vote cannot be inserted
     */
    #[OAS\Operation\Post(
        path: '/surveys/{survey_uuid}/votes',
        operationId: 'vote',
        summary: 'Vote',
        description: 'Anonymous, from the voting link: no sign-in. The survey open',
        security: [],
        tags: ['Votes'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/survey_uuid')],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/VoteInput')),
        responses: [
            new OAS\Response(
                response: 201,
                description: 'The vote, its undo token to change it',
                headers: [new OAS\Header(header: 'X-Total-Count', description: "The survey's votes so far", schema: new OAS\Schema(type: 'integer'))],
                content: new OAS\MediaType\Json(ref: '#/components/schemas/Vote'),
            ),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'The survey is closed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, description: 'A score not from 0 to 5, a comment over 500 characters', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function post(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        if ($survey->getIsClosed()) {
            $this->getModule('logger')->error("POST vote for survey #{$args['survey_uuid']} is closed");
            throw new Conflict('Survey is closed');
        }

        try {
            $vote = new Entity(['survey_id' => $survey->getSurveyId()] + self::voteFields($request));

            $mapper = new Mapper($this->getModule('db'));
            $newVote = $mapper->save($vote);
        } catch (Range $e) {
            $this->getModule('logger')->error($e->getMessage());
            throw new Range('Vote cannot be inserted: ' . $e->getMessage());
        } catch (\Exception $e) {
            $this->getModule('logger')->error($e->getMessage());
            throw new Range('Vote cannot be inserted');
        }

        $nbVotes = 0;
        try {
            $nbVotes = $mapper->getCountBySurveyId($survey->getSurveyId());
        } catch (\Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
        }

        $response->getBody()->write($newVote->toJson());

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Total-Count', (string) $nbVotes)
            ->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Update a Vote on a given survey_uuid and an undo_token
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws Runtime  Missing {survey_id} in the path
     * @throws NotFound Survey does not exist
     * @throws Range    Vote cannot be inserted
     */
    #[OAS\Operation\Put(
        path: '/surveys/{survey_uuid}/votes/{undo_token}',
        operationId: 'changeVote',
        summary: 'Change your vote',
        description: 'With the undo token its vote gave, the survey open',
        security: [],
        tags: ['Votes'],
        parameters: [
            new OAS\Parameter(ref: '#/components/parameters/survey_uuid'),
            new OAS\Parameter(name: 'undo_token', description: "The vote's undo token", in: 'path', required: true, schema: new OAS\Schema(type: 'string', pattern: '^[a-z0-9]{36}$')),
        ],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/VoteInput')),
        responses: [
            new OAS\Response(
                response: 200,
                description: 'The vote changed',
                headers: [new OAS\Header(header: 'X-Total-Count', description: "The survey's votes so far", schema: new OAS\Schema(type: 'integer'))],
                content: new OAS\MediaType\Json(ref: '#/components/schemas/Vote'),
            ),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'The survey is closed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
            new OAS\Response(response: 416, description: 'An unknown undo token, a score not from 0 to 5, a comment over 500 characters', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function put(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        if ($survey->getIsClosed()) {
            $this->getModule('logger')->error("PUT vote for survey #{$args['survey_uuid']} is closed");
            throw new Conflict('Survey is closed');
        }

        if (!array_key_exists('undo_token', $args)) {
            throw new Runtime('Missing undo_token in path');
        }

        try {
            $vote = new Entity(
                [
                    'survey_id'  => $survey->getSurveyId(),
                    'undo_token' => $args['undo_token']
                ]
                + self::voteFields($request)
            );

            $mapper = new Mapper($this->getModule('db'));
            $newVote = $mapper->update($vote);
        } catch (\Exception $e) {
            $this->getModule('logger')->error($e->getMessage());
            throw new Range('Vote cannot be updated: ' . $e->getMessage());
        }

        $nbVotes = 0;
        try {
            $nbVotes = $mapper->getCountBySurveyId($survey->getSurveyId());
        } catch (\Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
        }

        $response->getBody()->write($newVote->toJson());

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Total-Count', (string) $nbVotes)
            ->withStatus(200);
    }

    /**
     * Count on Vote for a given survey_uuid
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Runtime  Missing {survey_id} in the path
     * @throws NotFound Survey does not exist
     */
    #[OAS\Operation\Get(
        path: '/surveys/{survey_uuid}/votes/count',
        operationId: 'countVotes',
        summary: "Count a survey's votes",
        security: [],
        tags: ['Votes'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/survey_uuid')],
        responses: [
            new OAS\Response(response: 200, description: 'Its votes so far', content: new OAS\MediaType\Json(properties: [new OAS\Property(property: 'count', schema: new OAS\Schema(type: 'integer'))])),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function count(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        $this->getModule('logger')->info("COUNT votes #{$args['survey_uuid']}");

        $mapper = new Mapper($this->getModule('db'));
        $count = $mapper->getCountBySurveyId($survey->getSurveyId());

        $response->getBody()->write(json_encode(['count' => $count]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Delete all the votes of an open survey: a voter changes their own vote with its undo token only ({@see put()})
     *
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict The survey closed
     * @throws Runtime  Missing {survey_id} in the path, or no team resource
     * @throws NotFound Survey does not exist, or another team's
     */
    #[OAS\Operation\Delete(
        path: '/api/teams/{team_id}/surveys/{survey_uuid}/votes',
        operationId: 'deleteVotes',
        summary: "Delete an open survey's votes",
        description: "All of them: the team's owners only",
        tags: ['Votes'],
        parameters: [new OAS\Parameter(ref: '#/components/parameters/team_id'), new OAS\Parameter(ref: '#/components/parameters/survey_uuid')],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, description: 'The survey is closed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function deleteAll(Request $request, Response $response, array $args): Response
    {
        $team = $request->getAttribute('resource');
        if (!$team instanceof \Teams\Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_debug_type($team));
        }
        $survey = Votes::getSurveyByUuid($this, $args);
        if ($survey->getTeamId() !== $team->getTeamId()) {
            throw new NotFound('Survey does not exist');
        }
        $this->getModule('logger')->info("DELETE votes #{$args['survey_uuid']} of team #{$team->getTeamId()}");

        $mapper = new Mapper($this->getModule('db'));
        $mapper->deleteBySurveyId($survey);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * A vote's fields from the request's body: its score and comment only. Never who votes (anonymity), its ID nor its
     * undo token (the app's)
     *
     * @param Request $request
     *
     * @return array{happiness?: mixed, comment?: mixed}
     *
     * @throws \Core\Exception\BadRequest Not a JSON body
     */
    private static function voteFields(Request $request): array
    {
        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            return [];
        }

        return array_intersect_key($parsedBody, array_flip(['happiness', 'comment']));
    }

}
