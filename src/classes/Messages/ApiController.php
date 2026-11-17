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
    public function getOne(Request $request, Response $response, array $args): Response
    {
        $resource = self::_message($request);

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
    public function create(Request $request, Response $response, array $args): Response
    {
        $parsedBody = self::_body($request);
        unset($parsedBody['message_id']);

        $message = (new Entity([], true))->fromArray($parsedBody);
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
    public function delete(Request $request, Response $response, array $args): Response
    {
        $resource = self::_message($request);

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
    public function update(Request $request, Response $response, array $args): Response
    {
        $resource = self::_message($request);
        $message = $resource->fromArray(self::_body($request));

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
    public function send(Request $request, Response $response, array $args): Response
    {
        $resource = self::_message($request);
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
    private static function _message(Request $request): Entity
    {
        $resource = $request->getAttribute('resource');
        if (!$resource instanceof Entity) {
            throw new Runtime('\Messages\Entity expected, got ' . get_debug_type($resource));
        }

        return $resource;
    }

    /**
     * The request's body: a message's fields
     *
     * @param Request $request
     * @return array
     *
     * @throws BadRequestException Not a JSON body
     * @throws Range Not an object
     */
    private static function _body(Request $request): array
    {
        $parsedBody = \Core\Request::getParsedBody($request);
        if (!is_array($parsedBody)) {
            throw new Range('A message is expected');
        }

        return $parsedBody;
    }

}
