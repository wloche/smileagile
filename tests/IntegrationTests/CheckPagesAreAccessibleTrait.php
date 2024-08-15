<?php
/**
 * Trait CheckPagesAreAccessibleTrait
 *
 * Generic Check that Pages Are Accessible test
 */
namespace Tests\IntegrationTests;

use Core\Env;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Fig\Http\Message\StatusCodeInterface;
use Tests\Core\IntegrationTest;

/**
 * Trait CheckPagesAreAccessibleTrait
 *
 * Generic Check that Pages Are Accessible test
 *
 * Declare `ACCESSIBLE_PAGES_PROVIDER` as an array of
 * `[ string $url, bool $isAuth = false, bool $keepUser = false ]`
 *
 * ```php
 *     // Generic Check Pages Are Accessible test
 *     use CheckPagesAreAccessibleTrait;
 *     // @var string[][] Accessible Pages
 *     private const ACCESSIBLE_PAGES_PROVIDER = [
 *         ['/views/guest/documentation'],
 *         ['/views/teams', true],            // Protected page
 *         ['/views/teams', false, true],     // Should pass with current user_id
 * ```
 *
 * @package Tests\IntegrationTests
 * Must implement the constant @see ACCESSIBLE_PAGES_PROVIDER
 */
trait CheckPagesAreAccessibleTrait
{

    /**
     * Accessible Pages Provider, declared via the constant `ACCESSIBLE_PAGES_PROVIDER`
     *
     * @uses ACCESSIBLE_PAGES_PROVIDER
     *
     * @return array
     */
    public static function accessiblePagesProvider(): array
    {
//        trigger_error(static::class, E_USER_NOTICE);
//
//        $accessiblePagesConstant = new \ReflectionClassConstant(new \Tests\IntegrationTests\LocalesTest('name'), 'ACCESSIBLE_PAGES_PROVIDER');
//        trigger_error($accessiblePagesConstant, E_USER_NOTICE);

        $reflectionClass = new \ReflectionClass(static::class);
        try {
            $test = $reflectionClass->newInstanceArgs(['name' => 'name']);

            $accessiblePagesConstant = new \ReflectionClassConstant($test, 'ACCESSIBLE_PAGES_PROVIDER');
            return $accessiblePagesConstant->getValue();
        } catch (\ReflectionException $e) {
            trigger_error($e->getMessage(), E_USER_NOTICE);
            /** @var $reflectionClass IntegrationTest */
            $reflectionClass->markTestSkipped("Constant 'ACCESSIBLE_PAGES_PROVIDER' is not provided, not proceeding with checkPageIsAccessible() test");
        }
    }

    /**
     * Check the Page/URI is NOT accessible
     *
     * @test
     * @dataProvider accessiblePagesProvider
     *
     * @param string $url      URL to be tested from @see accessiblePagesProvider()
     * @param bool $isAuth   Is this URL the authentication page from @see accessiblePagesProvider()
     * @param bool $keepUser Is the current user should bee kept or use anonymous from @see accessiblePagesProvider()
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function checkPageIsAccessible(string $url, bool $isAuth = false, bool $keepUser = false): void
    {
        try {
            if (!$keepUser) {
                $this->unsetUserId();
            }
            $response = $this->getHttp()->request('GET', $url);
            if (!$keepUser) {
                $this->resetUserId();
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $this->assertStringStartsWith('/api', $url);
            if ($isAuth) {
                $this->assertEquals(401, $e->getCode());
                return;
            }
        }
        if ($isAuth) {
            //--- Checks the authentication is required
            $this->assertEquals(StatusCodeInterface::STATUS_FOUND, $response->getStatusCode());
            $this->assertStringContainsString('/views/users/auth?back_uri=', $response->getHeaderLine('Location'));
        } else {
            //--- Checks the authentication is not required
            $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

            //--- Checks the service name is in the title
            $this->assertMatchesRegularExpression('/<title>.*' . Env::getName() . '.*<\/title>/i', $response->getBody());
            //--- Checks the service name is NOT TWICE in the title
            $this->assertDoesNotMatchRegularExpression('/<title>.*' . Env::getName() . '.+' . Env::getName() . '.*<\/title>/i', $response->getBody());

            if (strpos($url, '/auth') === false) {
                $this->assertDoesNotMatchRegularExpression('/<title>.*Authentication.*<\/title>/i', $response->getBody());
            } else {
                //--- Auth page requested!
                $this->assertMatchesRegularExpression('/<title>.*Authentication.*<\/title>/i', $response->getBody());
            }
        }

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);
    }

}