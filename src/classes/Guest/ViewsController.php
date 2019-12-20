<?php
/**
 * Class ViewsController
 *
 * @package Guest
 */

declare(strict_types=1);

namespace Guest;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ViewsController
 *
 * @package Guest
 */
class ViewsController extends \Core\Controller\Views
{

    /**
     * Show the pricing
     *
     * @param Request  $request
     * @param Response $response
     * @param array    $args
     *
     * @return Response
     */
    public function pricing(Request $request, Response $response, array $args): Response
    {
        $this->getModule('view')->render($response, 'guest.pricing.html', [
            'page_title'    => _('Pricing')
        ]);

        return $response;
    }

}
