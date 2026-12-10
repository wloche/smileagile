<?php
/**
 * Class ApiController
 *
 * @package Messages
 */

declare(strict_types=1);

namespace Messages;

use Core\Controller\Api;

use Core\Exception\BadRequest as BadRequestException;
use Core\Exception\Unprocessable as UnprocessableException;

use Core\Exception\Conflict;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\NotImplemented;
use Core\Exception\Runtime;

use Core\Message\EmailValidation;
use Core\Message\Post;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Spec as OAS;

/**
 * Class Messages
 *
 * @package Messages
 */
class ApiController extends Api
{

    /**
     * Get all Messages of a @link ResourceInterface
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     *
     * @throws NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     * @link ResourceInterface
     */
    #[OAS\Operation\Get(
        path: '/api/messages',
        operationId: 'listMessages',
        summary: 'List the messages',
        tags: ['Administration'],
        responses: [
            new OAS\Response(response: 200, description: 'The messages', content: new OAS\MediaType\Json(type: 'array', items: new OAS\Schema\Items(ref: '#/components/schemas/Message'))),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function getAll(Request $request, Response $response, array $args): Response
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entities) {
            throw new Runtime('\Messages\Entities expected, got ' . get_debug_type($resource));
        }

        $response->getBody()->write(json_encode($resource->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get one Message of a @link ResourceInterface
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    #[OAS\Operation\Get(
        path: '/api/messages/{id}',
        operationId: 'getMessage',
        summary: 'Get a message',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'The message', content: new OAS\MediaType\Json(ref: '#/components/schemas/Message')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function getOne(Request $request, Response $response, array $args): Response
    {
        $resource = self::message($request);

        $response->getBody()->write(json_encode($resource->toArray()));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create a Message
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws BadRequestException
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     * @throws UnprocessableException
     */
    #[OAS\Operation\Post(
        path: '/api/messages',
        operationId: 'createMessage',
        summary: 'Write a message',
        tags: ['Administration'],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/Message')),
        responses: [
            new OAS\Response(response: 201, description: 'The message created', content: new OAS\MediaType\Json(ref: '#/components/schemas/Message')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 422, description: 'It exists already', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function create(Request $request, Response $response, array $args): Response
    {
        $parsedBody = \Core\Request::getParsedObject($request);
        unset($parsedBody['message_id']);

        $message = Entity::factory()->fromArray($parsedBody);
        $message->setOwnerId((int) $request->getAttribute('loggedUserId'));

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newMessage = $mapper->save($message);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new UnprocessableException("Message already exists");
            }

            throw $e;
        }

        $response->getBody()->write($newMessage->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(StatusCodeInterface::STATUS_CREATED);
    }

    /**
     * Delete a Message
     *
     * @param Request $request
     * @param Response $response
     *
     * @param array $args
     *
     * @return Response
     *
     * @throws NotFound
     * @throws Runtime
     * @throws Range
     */
    #[OAS\Operation\Delete(
        path: '/api/messages/{id}',
        operationId: 'deleteMessage',
        summary: 'Delete a message',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 204, description: 'Deleted'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function delete(Request $request, Response $response, array $args): Response
    {
        $resource = self::message($request);

        $mapper = new Mapper($this->getModule('db'));
        $mapper->delete($resource);

        return $response->withStatus(StatusCodeInterface::STATUS_NO_CONTENT);
    }

    /**
     * Update a message
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     * @return Response
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws NotImplemented
     * @throws \ReflectionException
     * @throws Conflict
     * @throws UnprocessableException|BadRequestException
     */
    #[OAS\Operation\Put(
        path: '/api/messages/{id}',
        operationId: 'updateMessage',
        summary: 'Update a message',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        requestBody: new OAS\RequestBody(required: true, content: new OAS\MediaType\Json(ref: '#/components/schemas/Message')),
        responses: [
            new OAS\Response(response: 200, description: 'The message updated', content: new OAS\MediaType\Json(ref: '#/components/schemas/Message')),
            new OAS\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 409, ref: '#/components/responses/Conflict'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
            new OAS\Response(response: 422, description: 'Its ID or author changed', content: new OAS\MediaType\Json(ref: '#/components/schemas/Error')),
        ],
    )]
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = self::message($request);
        $message = $resource->fromArray(\Core\Request::getParsedObject($request));

        if ($resource->getId() !== $message->getId()) {
            throw new UnprocessableException('message_id are not consistent');
        }

        if ((int) $request->getAttribute('loggedUserId') !== $message->getOwnerId()) {
            throw new UnprocessableException('owner_id are not consistent');
        }

        try {
            $mapper = new Mapper($this->getModule('db'));
            $newMessage = $mapper->update($message);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->getModule('logger')->error($e->getMessage());
                throw new Conflict('Message already exist');
            }

            throw $e;
        }

        $response->getBody()->write($newMessage->toJson());
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * Send one Message of a
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     *
     * @throws NotImplemented
     * @throws Range
     * @throws Runtime
     * @throws \Core\Exception\Dev
     * @throws \ReflectionException
     * @link ResourceInterface
     */
    #[OAS\Operation\Post(
        path: '/api/messages/{id}/send',
        operationId: 'sendMessage',
        summary: 'Send a message',
        description: 'By email, to the users with its roles',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'Sent', content: new OAS\MediaType\Json(ref: '#/components/schemas/MessageSent')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    #[OAS\Operation\Post(
        path: '/api/messages/{id}/send/{user_id}',
        operationId: 'sendMessageToUser',
        summary: 'Send a message to one user',
        tags: ['Administration'],
        parameters: [new OAS\Parameter(name: 'id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer')), new OAS\Parameter(name: 'user_id', in: 'path', required: true, schema: new OAS\Schema(type: 'integer'))],
        responses: [
            new OAS\Response(response: 200, description: 'Sent', content: new OAS\MediaType\Json(ref: '#/components/schemas/MessageSent')),
            new OAS\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OAS\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OAS\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OAS\Response(response: 416, ref: '#/components/responses/Range'),
        ],
    )]
    public function send(Request $request, Response $response, array $args): Response
    {
        $resource = self::message($request);
        //--- Optional: one recipient only
        $userId = isset($args['user_id']) ? (int) $args['user_id'] : null;

        $usersMapper = new \Users\Mapper($this->getModule('db'));
        $users = $usersMapper->getByRoles(explode(',', $resource->getRoles()));

        $messagesUsersMapper = new \MessagesUsers\Mapper($this->getModule('db'));

        $message = new Post($request, EmailValidation::TRANSPORT_EMAIL);
        $message->setMessage($resource);

        $sentTo = new \Users\Entities();
        /** @var \Users\Entity $user */
        foreach ($users as $user) {
            if ($userId && $userId !== $user->getId()) {
                continue;
            }

            $sentTo->addEntity($user);

            //--- Send validation email
            $message
                ->setToUSer($user)
                ->send();

            try {
                $messageUser = new \MessagesUsers\Entity(['message_id' => (int) $resource->getId(), 'user_id' => $user->getId()]);
                $messagesUsersMapper->save($messageUser);
            } catch (\Exception $e) {
                trigger_error('Error while saving sent info: ' . $e->getMessage(), E_USER_WARNING);
            }
        }

        $response->getBody()->write(json_encode(['emails' => $sentTo->toArray('email')]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * The path's message, as loaded by the ACL
     *
     * @param Request $request
     * @return Entity
     *
     * @throws Runtime Not a message
     */
    private static function message(Request $request): Entity
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Messages\Entity expected, got ' . get_debug_type($resource));
        }

        return $resource;
    }

}
