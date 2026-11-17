<?php
/**
 * Class UserProfile
 *
 * @package Core\Middleware
 */

declare(strict_types=1);

namespace Core\Middleware;

use Core\Exception\Runtime;
use Users\Mapper;

use Auth\Jwt;
use Lcobucci\JWT\Validation\RequiredConstraintsViolated;
use Psr\Http\Server\MiddlewareInterface;
use DI\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class UserProfile
 *
 * @package Core\Middleware
 */
class UserProfile implements MiddlewareInterface
{

    /** @var Container */
    private $_container;

    /**
     * ResourcesMiddleware constructor
     *
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->_container = $container;
    }

    /**
     * Check for the 'userLanguage' attribute
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getAttribute('userLanguage')) {
            $this->updateLanguage($request);
        }

        return $handler->handle($request);
    }

    /**
     * Update the user's language
     *
     * @param ServerRequestInterface $request
     * @throws Runtime
     * @throws \Core\Exception\NotFound
     * @throws \Core\Exception\Range
     * @throws \DI\DependencyException
     * @throws \DI\NotFoundException
     */
    private function updateLanguage(ServerRequestInterface $request): void
    {
        $isLogged = (array_key_exists('token', $request->getCookieParams()));

        if ($isLogged) {
            try {
                $token = $request->getCookieParams()['token'];

                $token = Jwt::parse($token);
                $userId = (int) $token->claims()->get('user-id');

                $mapper = new Mapper($this->_container->get('db'));
                $user = $mapper->getById($userId);
                $user->setLanguage($request->getAttribute('userLanguage'));
                $mapper->updateLanguage($user);
            } catch (RequiredConstraintsViolated $e) {
                //--- Not signed by us: nobody to update (Error::error() clears the cookie)
                $this->_container->get('logger')->warning('Token with an invalid signature: ' . $e->getMessage());
            } catch (\Exception $e) {
                $this->_container->get('logger')->error($e->getMessage());
                throw new Runtime('Cannot update the lang for the user');
            }
        }
    }

}