<?php
/**
 * Class OwnershipTest
 *
 * @package Tests\UnitTests
 */

namespace Tests\UnitTests;

use Auth\Acl;
use Core\Exception;
use Core\Exception\Runtime;
use Tests\Core\UnitTest;
use Ownership\Entity;
use Ownership\Entities;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class OwnershipTest
 *
 * @package Tests\UnitTests
 */
class OwnershipTest extends UnitTest
{

    /**
     * Test Empty Ownership
     */
    #[Test]
    public function emptyOwnership(): void
    {
        try {
            $entity = new Entity([], true);
            $this->assertInstanceOf(Entity::class, $entity);
            $this->assertNull($entity->getOwnershipId(), "ownership_id is expected to be null");
            $this->assertNull($entity->getUserId(), "user_id is expected to be null");
            $this->assertEquals(Acl::RESOURCE_NULL, $entity->getResource(), "resource is expected to be 'null'");
            $this->assertNull($entity->getTeamId(), "team_id is expected to be null");
            $this->assertNull($entity->getOrganizationId(), "organisation_id is expected to be null");
        } catch (Exception $e) {
            $this->fail("Cannot get an empty Ownership: " . $e->getMessage());
            return;
        }

        try {
            $entity->getResourceId();
            $this->fail("resource_id on a null ownership is supposed to fail");
        } catch (\Exception $e) {
            $this->assertInstanceOf(Runtime::class, $e);
            $this->assertEquals("Resource must be either teams or organizations", $e->getMessage());
        }
    }

    /**
     * Valid Ownership Provider
     *
     * @return array
     */
    public static function validOwnershipProvider(): array
    {
        return [
            [['ownership_id' => 15, 'user_id' => 156, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 453, 'organization_id' => null, 'is_favorite' => 0]],
            [['ownership_id' => 15, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => null, 'organization_id' => 43, 'is_favorite' => 0]],
            [['ownership_id' => 15, 'user_id' => 156, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 453, 'organization_id' => null, 'is_favorite' => 1]],
            [['ownership_id' => 15, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => null, 'organization_id' => 43, 'is_favorite' => 1]],
        ];
    }

    /**
     * Test Valid ownerships
     *
     * @param array $data Comes from @see validOwnershipProvider()
     */
    #[Test]
    #[DataProvider('validOwnershipProvider')]
    public function validAndInvalidRoles($data): void
    {
        try {
            $entity = new Entity($data);
            $this->assertEquals($data, $entity->toArray(), "Mismatched entry data and entity values");
            $this->assertEquals($data['ownership_id'], $entity->getId(), "getId() is supposedly to be an alias to getOwnershipId()");

            switch ($entity->getResource()) {
                case Acl::RESOURCE_ORGANIZATIONS:
                    $this->assertEquals($entity->getOrganizationId(), $entity->getResourceId(), "Mismatched organization_id and resource_id");
                    break;
                case Acl::RESOURCE_TEAMS:
                    $this->assertEquals($entity->getTeamId(), $entity->getResourceId(), "Mismatched team_id and resource_id");
                    break;
                default:
                    $this->fail("Resource must be either teams or organizations");
            }

        } catch (Exception $e) {
            $this->fail("This test is supposed to pass: " . $e->getMessage());
        }
    }

    /**
     * Valid Ownership Provider
     *
     * @return array
     */
    public static function invalidOwnershipProvider(): array
    {
        return [
            //- Null resource
            [
                ['ownership_id' => 453, 'user_id' => 156, 'resource' => Acl::RESOURCE_NULL, 'team_id' => 453, 'organization_id' => 38, 'is_favorite' => 0],
                'Core\Exception\Range',
                "Unknown resource 'null'"
            ],
            //- Null ids
            [
                ['ownership_id' => 1557, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 453, 'organization_id' => null, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                "user_id attribute is mandatory"
            ],
            [
                ['ownership_id' => 1556, 'user_id' => 156, 'team_id' => 453, 'organization_id' => null, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                "resource attribute is mandatory"
            ],
            //- Teams resource
            [
                ['ownership_id' => 155, 'user_id' => 156, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 453, 'organization_id' => 38, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                'organization_id attribute is forbidden for a teams'
            ],
            [
                ['ownership_id' => 145, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => null, 'organization_id' => 38, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                'user_id attribute is mandatory'
            ],
            [
                ['ownership_id' => 5215, 'user_id' => 156, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => null, 'organization_id' => null, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                'team_id attribute is mandatory for a teams'
            ],
            //- Organization resource
            [
                ['ownership_id' => 2515, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => 453, 'organization_id' => 38, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                'team_id attribute is forbidden for a organizations'
            ],
            [
                ['ownership_id' => 4115, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => 453, 'organization_id' => null, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                'organization_id attribute is mandatory for a organizations'
            ],
            [
                ['ownership_id' => 915, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => null, 'organization_id' => null, 'is_favorite' => 0],
                'Core\Exception\Runtime',
                'organization_id attribute is mandatory for a organizations'
            ],
        ];
    }

    /**
     * Test Invalid ownerships
     *
     * @param array  $data             Comes from @see invalidOwnershipProvider()
     * @param array  $exceptionClass   Comes from @see invalidOwnershipProvider()
     * @param string $exceptionMessage Comes from @see invalidOwnershipProvider()
     */
    #[Test]
    #[DataProvider('invalidOwnershipProvider')]
    public function invalidAndInvalidRoles($data, $exceptionClass, $exceptionMessage): void
    {
        try {
            $entity = new Entity($data);
            $this->fail("This test is NOT supposed to pass: " . $entity->toJson());
        } catch (Exception $e) {
            $this->assertEquals($exceptionClass, get_class($e));
            $this->assertEquals($exceptionMessage, $e->getMessage());
        }
    }

    /**
     * Test an empty Entities
     *
     * @throws Exception\NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     */
    #[Test]
    public function emptyEntities(): void
    {
        $entities = new Entities();
        $this->assertCount(0, $entities, "An created entities should be empty");
        $this->assertCount(0, $entities->toArray(), "An created entities should result in an empty array");

        $this->assertCount(0, $entities->getUserIds(Acl::RESOURCE_TEAMS), "An created entities should result in an empty array of user_id (teams)");
        $this->assertCount(0, $entities->getUserIds(Acl::RESOURCE_ORGANIZATIONS), "An created entities should result in an empty array of user_id (organizations)");
        $this->assertCount(0, $entities->getUserIds(Acl::RESOURCE_USERS), "An created entities should result in an empty array of user_id (users)");
        $this->assertCount(0, $entities->getUserIds(Acl::RESOURCE_NULL), "An created entities should result in an empty array of user_id (null)");

        foreach ($entities as $entity) {
            $this->fail("Not supposed to iterate over an empty entities");
        }
    }


    /**
     * Get entities
     *
     * @throws Runtime
     * @throws Exception\Range
     */
    private function getEntities(): Entities
    {
        $entities = new Entities();

        $ownerships = [
            //- Single-owned team by user #10
            ['ownership_id' => 1, 'user_id' => 10, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 200, 'organization_id' => null],
            //- Co-owned team by user #10 & #11
            ['ownership_id' => 2, 'user_id' => 10, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 201, 'organization_id' => null],
            ['ownership_id' => 3, 'user_id' => 11, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 201, 'organization_id' => null],
            //- Single-owned organizations
            ['ownership_id' => 4, 'user_id' => 10, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => null, 'organization_id' => 300],
            ['ownership_id' => 5, 'user_id' => 11, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => null, 'organization_id' => 301],
        ];

        foreach ($ownerships as $ownership) {
            $entity = new Entity($ownership);
            $this->assertEquals($ownership['ownership_id'], $entity->getOwnershipId());
            $entities->addEntity($entity);
        }

        return $entities;
    }

    /**
     * Test teams owners
     *
     * @throws Runtime
     * @throws Exception\Range
     */
    #[Test]
    public function checkTeamsOwners()
    {
        $entities = $this->getEntities();

        //- Check team #200 (single-owned)
        $team200 = new \Teams\Entity(['team_id' => 200, 'name' => 'Team 200']);
        $this->assertEquals([10], $entities->getUserIds($team200));

        //- Check team #201 (co-owned)
        $team201 = new \Teams\Entity(['team_id' => 201, 'name' => 'Team 201']);
        $this->assertEquals([10, 11], $entities->getUserIds($team201));
    }

    /**
     * Test organizations owners
     *
     * @throws Runtime
     * @throws Exception\Range
     */
    #[Test]
    public function checkOrganizationsOwners()
    {
        $entities = $this->getEntities();

        //- Check any organizations
        $this->assertEquals([10, 11], $entities->getUserIds(Acl::RESOURCE_ORGANIZATIONS));

        //- Check any teams
        $this->assertEquals([10, 10, 11], $entities->getUserIds(Acl::RESOURCE_TEAMS));

        //- Check organization #300 (single-owned)
        $organization300 = new \Organizations\Entity(['organization_id' => 300, 'name' => 'Organization 300', 'user_id' => 10]);
        $this->assertEquals([10], $entities->getUserIds($organization300));

        //- Check organization #300 (single-owned)
        $organization301 = new \Organizations\Entity(['organization_id' => 301, 'name' => 'Organization 301', 'user_id' => 11]);
        $this->assertEquals([11], $entities->getUserIds($organization301));
    }

}