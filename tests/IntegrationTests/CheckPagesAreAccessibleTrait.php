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

/**
 * Trait CheckPagesAreAccessibleTrait
 *
 * Generic methods for Teams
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
    public function accessiblePagesProvider(): array
    {
        try {
            $accessiblePagesConstant = new \ReflectionClassConstant(get_class($this), 'ACCESSIBLE_PAGES_PROVIDER');
            return $accessiblePagesConstant->getValue();
        } catch (\ReflectionException $e) {
            $this->markTestSkipped("Constant 'ACCESSIBLE_PAGES_PROVIDER' is not provided, not proceeding with checkPageIsAccessible() test");
        }
    }

    /**
     * Check the Page/URI is NOT accessible
     *
     * @test
     * @dataProvider accessiblePagesProvider
     *
     * @param string $url      URL to be tested from @see accessiblePagesProvider()
     * @param bool   $isAuth   Is this URL the authentication page from @see accessiblePagesProvider()
     * @param bool   $keepUser Is the current user should bee kept or use anonymous from @see accessiblePagesProvider()
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function checkPageIsAccessible($url, $isAuth = false, $keepUser = false): void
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
        $this->assertEquals(200, $response->getStatusCode());

        $contentType = $response->getHeaders()['Content-Type'][0];
        $this->assertEquals('text/html; charset=UTF-8', $contentType);

        //--- Checks the service name is in the title
        $this->assertRegExp('/<title>.*' . Env::getName() . '.*<\/title>/i', $response->getBody());
        //--- Checks the service name is NOT TWICE in the title
        $this->assertNotRegExp('/<title>.*' . Env::getName() . '.+' . Env::getName() . '.*<\/title>/i', $response->getBody());

        if ($isAuth) {
            //--- Checks the authentication is required
            $this->assertRegExp('/<title>.*Authentication.*<\/title>/i', $response->getBody());
        } else {
            //--- Checks the authentication is not required
            $this->assertNotRegExp('/<title>.*Authentication.*<\/title>/i', $response->getBody());
        }
    }

}