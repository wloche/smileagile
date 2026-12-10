<?php
/**
 * Class OAuthClientsApiController
 *
 * @package Admin
 */

declare(strict_types=1);

namespace Admin;

use Core\Exception\BadRequest;
use Core\Exception\NotFound;
use Fig\Http\Message\StatusCodeInterface;
use OAuth\Controller as OAuthController;
use OAuth\Repositories\ClientRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Spec as OAS;

/**
 * Class OAuthClientsApiController
 *
 * The confidential OAuth clients, a site administrator's: an AI assistant connecting with a client ID and a secret
 * entered by its own administrator (f.e. a company's Gemini Enterprise: no dynamic registration). The secret is shown
 * once, at the creation and at each rotation, stored hashed; deleting a client disconnects its users. The users still
 * sign in and allow the access (the consent page), as with the other clients
 *
 * @package Admin
 */
#[OAS\Schema(
    schema: 'OAuthClient',
    description: 'A confidential OAuth client: never its secret',
    required: ['client_id', 'name', 'redirect_uris', 'created_on', 'consents'],
    properties: [
        new OAS\Property(property: 'client_id', schema: new OAS\Schema(type: 'string', pattern: '^[0-9a-f]{32}$')),
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', example: 'Gemini Enterprise, Acme')),
        new OAS\Property(property: 'redirect_uris', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'string'))),
        new OAS\Property(property: 'secret_created_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
        new OAS\Property(property: 'created_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
        new OAS\Property(property: 'created_by', schema: new OAS\Schema(type: ['string', 'null'], description: 'The administrator who created it')),
        new OAS\Property(property: 'consents', schema: new OAS\Schema(type: 'integer', description: 'Its users connected')),
        new OAS\Property(property: 'last_used_on', schema: new OAS\Schema(ref: '#/components/schemas/Timestamp')),
    ],
)]
#[OAS\Schema(
    schema: 'OAuthClientSecret',
    description: 'A confidential client\'s ID and secret: the secret shown this once',
    required: ['client_id', 'client_secret'],
    properties: [
        new OAS\Property(property: 'client_id', schema: new OAS\Schema(type: 'string', pattern: '^[0-9a-f]{32}$')),
        new OAS\Property(property: 'client_secret', schema: new OAS\Schema(type: 'string', pattern: '^[0-9a-f]{64}$')),
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'redirect_uris', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'string'))),
    ],
)]
class OAuthClientsApiController extends \Core\Controller\Api
{

    /**
     * The confidential clients
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    #[OAS\Operation\Get(
        path: '/api/admin/oauth-clients',
        operationId: 'listOAuthClients',
        summary: 'List the confidential OAuth clients',
        description: 'The clients created by an administrator (f.e. Gemini Enterprise\'s), never their secret: their users connected, their last use',
        tags: ['Administration'],
        responses: [
            new OAS\Response(response: 200, description: 'The clients', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/OAuthClient'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $response->getBody()->write((string) json_encode((new ClientRepository($this->getModule('db')))->listConfidential()));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * A confidential client created: its secret in the response only
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequest A name or a redirect URI refused
     * @throws \Random\RandomException
     */
    #[OAS\Operation\Post(
        path: '/api/admin/oauth-clients',
        operationId: 'createOAuthClient',
        summary: 'Create a confidential OAuth client',
        description: 'Its client ID and secret, for the AI assistant\'s administrator: the secret in this response only',
        tags: ['Administration'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(
            required: ['name', 'redirect_uris'],
            properties: [
                new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', maxLength: OAuthController::MAX_NAME_LENGTH, example: 'Gemini Enterprise, Acme')),
                new OAS\Property(property: 'redirect_uris', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'string'), maxItems: OAuthController::MAX_REDIRECT_URIS, example: ['https://vertexaisearch.cloud.google.com/oauth-redirect'])),
            ],
        )),
        responses: [
            new OAS\Response(response: 201, description: 'The client, its secret included', content: new OAS\MediaType\Json(ref: '#/components/schemas/OAuthClientSecret')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $body = \Core\Request::getParsedObject($request);
        $name = is_string($body['name'] ?? null) ? trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $body['name']) ?? '') : '';
        if ($name === '' || mb_strlen($name) > OAuthController::MAX_NAME_LENGTH) {
            throw new BadRequest('"name" is mandatory, ' . OAuthController::MAX_NAME_LENGTH . ' characters maximum');
        }
        $uris = $body['redirect_uris'] ?? null;
        if (!is_array($uris) || !$uris || count($uris) > OAuthController::MAX_REDIRECT_URIS) {
            throw new BadRequest('"redirect_uris": 1 to ' . OAuthController::MAX_REDIRECT_URIS . ' URIs');
        }
        foreach ($uris as $uri) {
            if (!is_string($uri) || !OAuthController::isValidRedirectUri($uri)) {
                throw new BadRequest('Redirect URIs must be https, or http on localhost, without a fragment');
            }
        }

        $created = (new ClientRepository($this->getModule('db')))->createConfidential($name, array_values($uris), (int) $request->getAttribute('loggedUserId'));
        $this->getModule('logger')->info("OAuth client {$created['client_id']} created by user #{$request->getAttribute('loggedUserId')}: $name");

        $response->getBody()->write((string) json_encode($created + ['name' => $name, 'redirect_uris' => array_values($uris)]));

        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * A confidential client's new secret: the previous one refused at once, its users still connected
     *
     * @param Request $request
     * @param Response $response
     * @param array{client_id: string} $args
     *
     * @return Response
     *
     * @throws NotFound Not a confidential client
     * @throws \Random\RandomException
     */
    #[OAS\Operation\Post(
        path: '/api/admin/oauth-clients/{client_id}/secret',
        operationId: 'rotateOAuthClientSecret',
        summary: "Rotate a confidential OAuth client's secret",
        description: 'A new secret, in this response only; the previous one refused at once (to enter in the AI assistant), its users still connected',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'client_id', in: 'path', required: true, schema: new OAS\Schema(type: 'string', pattern: '^[0-9a-f]{32}$'))],
        responses: [
            new OAS\Response(response: 200, description: 'The new secret', content: new OAS\MediaType\Json(ref: '#/components/schemas/OAuthClientSecret')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function rotateSecret(Request $request, Response $response, array $args): Response
    {
        $secret = (new ClientRepository($this->getModule('db')))->rotateSecret($args['client_id']);
        if ($secret === null) {
            throw new NotFound('No confidential client with this ID');
        }
        $this->getModule('logger')->info("OAuth client {$args['client_id']}: its secret rotated by user #{$request->getAttribute('loggedUserId')}");

        $response->getBody()->write((string) json_encode(['client_id' => $args['client_id'], 'client_secret' => $secret]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * A confidential client deleted: its users disconnected
     *
     * @param Request $request
     * @param Response $response
     * @param array{client_id: string} $args
     *
     * @return Response
     *
     * @throws NotFound Not a confidential client
     */
    #[OAS\Operation\Delete(
        path: '/api/admin/oauth-clients/{client_id}',
        operationId: 'deleteOAuthClient',
        summary: 'Delete a confidential OAuth client',
        description: 'Its users disconnected (their connections revoked); the AI assistant can no longer connect with it',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'client_id', in: 'path', required: true, schema: new OAS\Schema(type: 'string', pattern: '^[0-9a-f]{32}$'))],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        if (!(new ClientRepository($this->getModule('db')))->deleteConfidential($args['client_id'])) {
            throw new NotFound('No confidential client with this ID');
        }
        $this->getModule('logger')->info("OAuth client {$args['client_id']} deleted by user #{$request->getAttribute('loggedUserId')}");

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

}
