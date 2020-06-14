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

/**
 * Class OwnershipTest
 *
 * @package Tests\UnitTests
 */
class OwnershipTest extends UnitTest
{

    /**
     * Test Empty Ownership
     *
     * @test
     */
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
    public function validOwnershipProvider(): array
    {
        return [
            [['ownership_id' => 15, 'user_id' => 156, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 453, 'organization_id' => null]],
            [['ownership_id' => 15, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => null, 'organization_id' => 43]],
        ];
    }

    /**
     * Test Valid ownerships
     *
     * @test
     * @dataProvider validOwnershipProvider
     *
     * @param array $data Comes from @see validOwnershipProvider()
     */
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
    public function invalidOwnershipProvider(): array
    {
        return [
            //- Null resource
            [
                ['ownership_id' => 453, 'user_id' => 156, 'resource' => Acl::RESOURCE_NULL, 'team_id' => 453, 'organization_id' => 38],
                'Core\Exception\Range',
                "Unknown resource 'null'"
            ],
            //- Null ids
            [
                ['ownership_id' => 1557, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 453, 'organization_id' => null],
                'Core\Exception\Runtime',
                "user_id attribute is mandatory"
            ],
            [
                ['ownership_id' => 1556, 'user_id' => 156, 'team_id' => 453, 'organization_id' => null],
                'Core\Exception\Runtime',
                "resource attribute is mandatory"
            ],
            //- Teams resource
            [
                ['ownership_id' => 155, 'user_id' => 156, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => 453, 'organization_id' => 38],
                'Core\Exception\Runtime',
                'organization_id attribute is forbidden for a teams'
            ],
            [
                ['ownership_id' => 145, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => null, 'organization_id' => 38],
                'Core\Exception\Runtime',
                'user_id attribute is mandatory'
            ],
            [
                ['ownership_id' => 5215, 'user_id' => 156, 'resource' => Acl::RESOURCE_TEAMS, 'team_id' => null, 'organization_id' => null],
                'Core\Exception\Runtime',
                'team_id attribute is mandatory for a teams'
            ],
            //- Organization resource
            [
                ['ownership_id' => 2515, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => 453, 'organization_id' => 38],
                'Core\Exception\Runtime',
                'team_id attribute is forbidden for a organizations'
            ],
            [
                ['ownership_id' => 4115, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => 453, 'organization_id' => null],
                'Core\Exception\Runtime',
                'organization_id attribute is mandatory for a organizations'
            ],
            [
                ['ownership_id' => 915, 'user_id' => 156, 'resource' => Acl::RESOURCE_ORGANIZATIONS, 'team_id' => null, 'organization_id' => null],
                'Core\Exception\Runtime',
                'organization_id attribute is mandatory for a organizations'
            ],
        ];
    }


//if (!array_key_exists('user_id', $data)) {
//throw new Runtime('user_id attribute is mandatory');
//}
//if (!array_key_exists('resource', $data)) {
//    throw new Runtime('resource attribute is mandatory');
//}

    /**
     * Test Invalid ownerships
     *
     * @test
     * @dataProvider invalidOwnershipProvider
     *
     * @param array  $data             Comes from @see invalidOwnershipProvider()
     * @param array  $exceptionClass   Comes from @see invalidOwnershipProvider()
     * @param string $exceptionMessage Comes from @see invalidOwnershipProvider()
     */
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

}