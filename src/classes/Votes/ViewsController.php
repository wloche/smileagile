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

/**
 * Class ViewsController
 *
 * @package Votes
 */
class ViewsController extends \Core\Controller\Views
{

    /**
     * Show the webview to Vote on a given survey_uuid
     *
     * @uses Votes::getHappyVotes()
     * @uses Votes::getUnhappyVotes()
     * @uses Votes::getSurveyByUuid()
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws Conflict Survey is closed
     * @throws NotFound Survey does not exist
     * @throws Runtime  Missing {survey_id} in the path
     */
    public function form(Request $request, Response $response, array $args): Response
    {
        $survey = Votes::getSurveyByUuid($this, $args);
        if ($survey->getIsClosed()) {
            // @todo valid_from / valid_to not taken yet
            // 405 Method Not Allowed
            $this->getModule('logger')->addError("POST vote for survey #{$args['survey_uuid']} is closed");
            throw new Conflict('Survey is closed');
        }

        $this->getModule('view')->render($response, 'vote.html', [
            'votes_happy'   => Votes::getHappyVotes(),
            'votes_unhappy' => Votes::getUnhappyVotes(),
            'page_title'    => $survey->getName(),
            'survey'        => $survey
        ]);

        return $response;
    }

}
