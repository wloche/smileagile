<?php
/**
 * Class OrganizationTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Fig\Http\Message\StatusCodeInterface;
use Tests\Core\IntegrationTest;
use Organizations\Entity;

use Core\Env;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class OrganizationTest
 *
 * @uses CheckPagesAreAccessibleTrait::checkPageIsAccessible()
 *
 * @package Tests\IntegrationTests
 */
class OrganizationTest extends IntegrationTest
{
    /** Generic methods for Teams */
    use OrganizationTrait;
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string Team name for tests */
    private const ORGANIZATION_NAME = 'OrgUnitTest';

    /** @var string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/organizations', true],        // Protected page
        ['/views/organizations', false, true], // Should pass with current user_id

        ['/views/organizations/new', true],        // Protected page
        ['/views/organizations/new', false, true], // Should pass with current user_id
    ];

    /**
     * Test POST /organizations
     *
     * @test
     *
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function postOrganization(): Entity
    {
        return $this->postOneOrganization(self::getOrganizationName());
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @test
     * @depends postOrganization
     *
     * @param Entity $organization
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     *
     */
    public function deleteOrganization(Entity $organization): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete organizations by Env settings');
        }
        $response = $this->getHttp()->delete('/api/organizations/' . $organization->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Get the team test's name
     *
     * @return string
     */
    public static function getOrganizationName(): string
    {
        return self::ORGANIZATION_NAME;
    }
}