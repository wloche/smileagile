<?php
/**
 * Class ViewsController
 *
 * @package Votes
 */

namespace Votes;

use Core\Exception\Conflict;
use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Teams\Mapper as TeamsMapper;
use Core\Image;

/**
 * Class ViewsController
 *
 * @package Votes
 */
class ViewsController extends \Core\Controller\Views
{
    /** @var string Open Graph image (web path from /public) of a Team without picture: same as `layout-og.html` */
    private const DEFAULT_OG_IMAGE = '/images/og-SmileAgile-en-v4.png';


    /**
     * Show the webview to Vote on a given survey_uuid
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws NotFound Survey does not exist
     * @throws Runtime Missing {survey_id} in the path
     * @throws \Core\Exception\NotImplemented
     * @throws \Core\Exception\Range
     *
     * @uses Votes::getHappyVotes()
     * @uses Votes::getUnhappyVotes()
     * @uses Votes::getSurveyByUuid()
     */
    public function form(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $this->getModule('logger')->error("GET form for survey #{$args['survey_uuid']} is closed");
            throw new Conflict('Survey is closed');
        }

        $mapper = new TeamsMapper($this->getModule('db'));
        $team = $mapper->getById($survey->getTeamId());

        try {
            //--- The picture of the team, or the default one of the site (the Open Graph image can't be empty)
            $ogImage = Image::factoryOrDefault($team, self::DEFAULT_OG_IMAGE);
        } catch (\Core\Exception $e) {
            //--- Not even the default image
            $ogImage = null;
        }

        $this->getModule('view')->render($response, 'vote.html', [
            'votes_happy'        => Votes::getHappyVotes(),
            'votes_unhappy'      => Votes::getUnhappyVotes(),
            'page_title'         => $survey->getName(),
            'team'               => $team,
            'survey'             => $survey,
            'og_image'           => $ogImage,
            'back_url'           => \Core\Request::getQueryParam($request, 'back_url'),
            'show_all_languages' => true
        ]);

        return $response;
    }

    /**
     * View the votes and comments based on a team
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     */
    public function comments(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof \Teams\Entity) {
            throw new Runtime('\Teams\Entity expected, got ' . get_class($resource));
        }

        $team_id = (int) $args['team_id'];
        if ($resource->getId() !== $team_id) {
            throw new NotFound('Team does not exist');
        }

        $mapper = new Mapper($this->getModule('db'));
        $votes = $mapper->getByTeamId($team_id);

        $votesPerSurvey = [];
        $surveys        = [];

        foreach ($votes as $vote) {
            $votesPerSurvey[(int) $vote['survey_id']][] = [
                'happiness' => $vote['happiness'],
                'comment'   => $vote['comment']
            ];
            $surveys[(int) $vote['survey_id']] = [
                'survey_id'  => (int) $vote['survey_id'],
                'name'       => $vote['name'],
                'updated_on' => $vote['updated_on']
            ];
        }

        $this->getModule('view')->render($response, 'teams.comments.html', [
            'page_title' => $resource->getName(),
            'surveys'    => $surveys,
            'votes'      => $votesPerSurvey
        ]);
        return $response;
    }

}
