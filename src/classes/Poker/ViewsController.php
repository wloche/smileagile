<?php
/**
 * Class ViewsController
 *
 * @package Poker
 */

declare(strict_types=1);

namespace Poker;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use Core\Exception\Range;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ViewsController
 *
 * @package Poker
 */
class ViewsController extends \Core\Controller\Views
{

    /**
     * Display the cards
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     */
    public function room(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'poker.cards.html', [
            'page_title' => _('Poker'),
            'sequence'   => (Sequence::factory(Sequence::FIBONACCI))->withInfinity()->withQuestionMark()
//            'sequence'   => (new Sequence())->withInfinity()->withQuestionMark()
//            'sequence'   => Sequence::getFibonacciSequence(Sequence::QUESTION_MARK | Sequence::INFINITE),
        ]);

        return $response;
    }

}
