<?php
/**
 * Class ApiController
 *
 * @see https://blog.logrocket.com/how-to-secure-a-rest-api-using-jwt-7efd83e71432/
 * @see https://github.com/lcobucci/jwt/blob/3.3/README.md
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;


use Lcobucci\JWT\Builder;
use Lcobucci\JWT\Signer\Key;
use Lcobucci\JWT\Signer\Hmac\Sha256;

use Core\Env;
use Core\Exception\Range;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class ApiController
 *
 * @package Users
 */
class ApiController extends \Core\Controller\Api
{

    /**
     * Authenticate a user
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function auth(Request $request, Response $response, array $args): Response
    {

        ///
        ///
        /// CHECK USER CREDS HERE
        ///
        ///

        $host = $request->getUri()->getHost();
        $time = time();
        $signer = new Sha256();
        $secret = getenv('JWT_SECRET') ?: 'JWT_SECRET';

        $token = (new Builder())
            ->issuedBy($host) // Configures the issuer (iss claim)
            ->permittedFor($host) // Configures the audience (aud claim)
            ->identifiedBy('4f1g23a12aa', true) // Configures the id (jti claim), replicating as a header item
            ->issuedAt($time) // Configures the time that the token was issue (iat claim)
    //        ->canOnlyBeUsedAfter($time + 60) // Configures the time that the token can be used (nbf claim)
            ->expiresAt($time + 3600) // Configures the expiration time of the token (exp claim)
            ->withClaim('user-id', 12) // Configures a new claim, called "user-id"
            ->withClaim('roles', 'admin') // Configures a new claim, called "roles"
            ->getToken($signer, new Key($secret)); // Retrieves the generated token


        $token->getHeaders(); // Retrieves the token headers
        $token->getClaims(); // Retrieves the token claims

//        echo $token->getHeader('jti'); // will print "4f1g23a12aa"
//        echo "\n\n";
//        echo $token->getClaim('iss'); // will print "http://example.com"
//        echo "\n\n";
//        echo $token->getClaim('user-id'); // will print "1"
//        echo $token->getClaim('roles'); // will print "1"
//        echo "\n\n";
//        echo $token; // The string representation of the object is a JWT string (pretty easy, right?)

        //$response->getBody()->write((string) $token);
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Authorization', (string) $token)
            ->withStatus(201);

//        try {
//            /* @var $parsedBody array */
//            $parsedBody = \Core\Request::getParsedBody($request);
//            var_dump($parsedBody);
//
//            $vote = new Entity(['survey_id' => $survey->getSurveyId()] + $parsedBody);
//
//            $mapper = new Mapper($this->getModule('db'));
//            $newVote = $mapper->save($vote);
//        } catch (\OutOfBoundsException $e) {
//            $this->getModule('logger')->addError($e->getMessage());
//            throw new Range('Vote cannot be inserted: ' . $e->getMessage());
//        } catch (\Exception $e) {
//            $this->getModule('logger')->addError($e->getMessage());
//            throw new Range('Vote cannot be inserted');
//        }
//
//        $response->getBody()->write($newVote->toJson());
//
//        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);

//        $this->getModule('logger')->addInfo('/Root');
//        $message = [ 'service_name' => Env::getName() ];
//
//        $response->getBody()->write(json_encode($message));
//        return $response->withHeader('Content-Type', 'application/json');
    }

}