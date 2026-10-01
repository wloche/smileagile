<?php
/**
 * Class OrganizationTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Auth\Acl;
use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Tests\Core\IntegrationTest;
use Organizations\Entity;

use Core\Env;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use \Core\Exception\Range;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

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

    /** @var int Another user, not the owner of the test organization */
    private const USER_2 = 2;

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
     * @return Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    public function postOrganization(): Entity
    {
        return $this->postOneOrganization(self::getOrganizationName());
    }

    /**
     * Test GET /organizations: the owner gets the organization (s)he created
     *
     * @param Entity $organization
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizations(Entity $organization): void
    {
        $organizationIds = $this->getOrganizationIds($this->getHttp()->get('/api/organizations'));
        $this->assertContains($organization->getId(), $organizationIds, 'Could not find the created organization');
    }

    /**
     * Test GET /organizations: a user without any ORGANIZATIONS role is not allowed
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizationsWithoutRole(): void
    {
        $roles = (new \Roles\Mapper(Env::getDb()))->getByUserId(self::USER_2);
        if ($roles->has(Acl::ROLE_ORGANIZATIONS_OWNER) || $roles->has(Acl::ROLE_ORGANIZATIONS_ADMIN)) {
            $this->markTestSkipped('User #' . self::USER_2 . ' has an ORGANIZATIONS role');
        }

        $this->_userId = self::USER_2;
        try {
            $this->getHttp()->get('/api/organizations');
            $this->fail('Expected a 403');
        } catch (ClientException $e) {
            $this->assertEquals(StatusCodeInterface::STATUS_FORBIDDEN, $e->getCode());
        }
    }

    /**
     * Test GET /organizations: only the organizations of the logged in user (#929)
     *
     * @param Entity $organization Created by user #1: user #2 is not the owner
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizationsOfAnotherUser(Entity $organization): void
    {
        $this->_userId = self::USER_2;
        $response = $this->withTemporaryRoles(
            self::USER_2,
            [Acl::ROLE_ORGANIZATIONS_OWNER],
            fn () => $this->getHttp()->get('/api/organizations')
        );

        $this->assertNotContains($organization->getId(), $this->getOrganizationIds($response), 'The organization of another user is returned');
    }

    /**
     * Test GET /organizations: ORGANIZATIONS.ADMIN gets all the organizations, not only the ones (s)he owns (#929)
     *
     * @param Entity $organization Created by user #1: user #2 is not the owner
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function getOrganizationsAsOrganizationsAdmin(Entity $organization): void
    {
        $this->_userId = self::USER_2;
        $response = $this->withTemporaryRoles(
            self::USER_2,
            [Acl::ROLE_ORGANIZATIONS_ADMIN],
            fn () => $this->getHttp()->get('/api/organizations')
        );

        $this->assertContains($organization->getId(), $this->getOrganizationIds($response), 'ORGANIZATIONS.ADMIN should get the organizations (s)he does not own');
    }

    /**
     * Test DELETE /teams/{team_id}
     *
     * @use Env::isDev() to check whether the delete is authorized
     *
     * @param Entity $organization
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    #[Test]
    #[Depends('postOrganization')]
    public function deleteOrganization(Entity $organization): void
    {
        if (Env::isProd()) {
            $this->markTestSkipped('Cannot delete organizations by Env settings');
        }
        $response = $this->getHttp()->delete('/api/organizations/' . $organization->getId());
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
    }

    /**
     * Organization IDs of a GET /organizations response
     *
     * @param \Psr\Http\Message\ResponseInterface $response
     *
     * @return int[]
     */
    private function getOrganizationIds(\Psr\Http\Message\ResponseInterface $response): array
    {
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());

        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
            $this->fail('Expected a valid JSON list');
        }

        return array_column($json, 'organization_id');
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