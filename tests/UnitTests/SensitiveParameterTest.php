<?php
/**
 * Class SensitiveParameterTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\Jwt;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class SensitiveParameterTest
 *
 * The parameters holding a password, a token, a key or a secret are out of the stack traces (`#[\SensitiveParameter]`:
 * a {@see \SensitiveParameterValue} instead of the value), wherever a trace goes (an exception logged, an error page in
 * dev, a test's failure)
 *
 * @package Tests\UnitTests
 */
class SensitiveParameterTest extends UnitTest
{

    /**
     * The marked parameters: [class, method, parameter]
     *
     * @return array<string, array{class-string, string, string}>
     */
    public static function parameters(): array
    {
        $parameters = [
            [\ApiTokens\Entity::class, 'hash', 'token'],
            [\ApiTokens\Mapper::class, 'getActiveByToken', 'token'],
            [\Auth\Jwt::class, 'parse', 'jwt'],
            [\Core\Middleware\OriginVerify::class, '__construct', 'secrets'],
            [\DevTools\OidcKeys::class, 'fromCode', 'code'],
            [\OAuth\Controller::class, 'isValidConsent', 'token'],
            [\OAuth\Keys::class, 'parsePrivateKey', 'value'],
            [\OAuth\Repositories\ClientRepository::class, 'validateClient', 'clientSecret'],
            [\SocialLogin\OidcClient::class, 'getClaims', 'code'],
            [\SocialLogin\OidcClient::class, 'validateIdToken', 'idToken'],
            [\SocialLogin\OidcClient::class, 'validateIdToken', 'nonce'],
            [\SocialLogin\OidcClient::class, 'decode', 'idToken'],
            [\SocialLogin\Transaction::class, '__construct', 'state'],
            [\SocialLogin\Transaction::class, '__construct', 'nonce'],
            [\SocialLogin\Transaction::class, '__construct', 'verifier'],
            [\Tokens\Entity::class, 'setJwt', 'jwt'],
            [\Users\ApiController::class, 'getCheckUserEmailPassword', 'parsedBody'],
            [\Users\ApiController::class, 'validPassword', 'fields'],
            [\Users\Entity::class, 'checkPassword', 'password'],
            [\Users\Entity::class, 'computeHash', 'password'],
            [\Users\Mapper::class, 'getByUuid', 'uuid'],
        ];

        $sets = [];
        foreach ($parameters as [$class, $method, $parameter]) {
            //--- The sets' names without a backslash: the coverage's file names
            $sets[str_replace('\\', ' ', $class) . " $method $parameter"] = [$class, $method, $parameter];
        }

        return $sets;
    }

    /**
     * Each one marked
     *
     * @param class-string $class
     */
    #[Test]
    #[DataProvider('parameters')]
    public function marked(string $class, string $method, string $parameter): void
    {
        $parameters = array_filter(
            (new \ReflectionMethod($class, $method))->getParameters(),
            fn(\ReflectionParameter $p): bool => $p->getName() === $parameter
        );
        $this->assertCount(1, $parameters, "$class::$method(\$$parameter)");

        $this->assertCount(1, current($parameters)->getAttributes(\SensitiveParameter::class), "$class::$method(\$$parameter): #[\\SensitiveParameter]");
    }

    /**
     * A failure below a marked parameter (a login cookie that can't be decoded): the app's frames without the value. The
     * library's own (lcobucci/jwt's Parser) don't mark theirs: production's `zend.exception_ignore_args` keeps them out
     */
    #[Test]
    public function outOfTheTrace(): void
    {
        $ignoreArgs = ini_get('zend.exception_ignore_args');
        ini_set('zend.exception_ignore_args', '0');
        $jwt = 'secret-1244.not-base64.signature';
        try {
            Jwt::parse($jwt);
            $this->fail('Not a JWT: refused');
        } catch (\Lcobucci\JWT\Exception $e) {
            $frames = array_values(array_filter($e->getTrace(), fn(array $f): bool => ($f['class'] ?? '') === Jwt::class && $f['function'] === 'parse'));
            $this->assertCount(1, $frames, 'Auth\\Jwt::parse() in the trace');
            $this->assertInstanceOf(\SensitiveParameterValue::class, $frames[0]['args'][0], 'Its argument replaced');
            //--- The app's frames' arguments, the texts: the whole trace printed (its objects, PHPUnit's) exhausts the memory
            $texts = [];
            foreach ($e->getTrace() as $frame) {
                if (!str_starts_with($frame['class'] ?? '', 'Lcobucci\\')) {
                    $texts = array_merge($texts, array_filter($frame['args'] ?? [], 'is_string'));
                }
            }
            $this->assertNotContains($jwt, $texts, "The value in none of the app's frames");
        } finally {
            ini_set('zend.exception_ignore_args', (string) $ignoreArgs);
        }
    }

}
