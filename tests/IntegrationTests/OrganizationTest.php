<?php
/**
 * Class OrganizationTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Tests\Core\IntegrationTest;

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
        ['/views/organizations'],
    ];

    /**
     * Test POST /organizations
     *
     * @test
     *
     * @return \Organizations\Entity
     *
     * @throws Range
     * @throws NotFound
     * @throws Runtime
     */
    public function postOrganization(): \Organizations\Entity
    {
        return $this->postOneOrganization(self::getOrganizationName());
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