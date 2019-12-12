<?php
/**
 * Class RoleTest
 *
 * @package Tests\UnitTests
 */

namespace Tests\UnitTests;

use Core\Exception;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Tests\Core\UnitTest;
use Roles\Entity;
use Roles\Entities;

/**
 * Class RoleTest
 *
 * @package Tests\UnitTests
 */
class RoleTest extends UnitTest
{
    /** @var int User Id for the tests */
    private const USER_ID = 53134;
    /** @var string Invalid role */
    private const INVALID_ROLE = '**NOT_A_ROLE**';

    /**
     * Valid and Invalid Roles
     *
     * @return array
     */
    public function rolesProvider(): array
    {
        return [
            //--- Valid roles
            ['USERS.ADMIN', true],
            ['TEAMS.ADMIN', true],
            ['TEAMS.OWNER', true],
            //--- Invalid roles
            ['', false],
            [null, false],
            ['invalid Role!', false],
        ];
    }

    /**
     * Test Valid and Invalid Roles
     *
     * @test
     * @dataProvider rolesProvider
     *
     * @param string $role Tested role
     * @param bool   $valid Is the tested role valid?
     */
    public function validAndInvalidRoles($role, $valid): void
    {
        try {
            $entity = new Entity(['user_id' => self::USER_ID, 'role' => $role]);
            $this->assertTrue($valid, "Role '$role' is supposed to be valid");
            $this->assertTrue($entity->is($role), "Role '$role' is supposed to be found");
            $this->assertFalse($entity->is(self::INVALID_ROLE), "Role '" . self::INVALID_ROLE . "' is NOT supposed to be found");
        } catch (Exception $e) {
            $this->assertFalse($valid, "Role '$role' is supposed to be invalid");
            $this->assertInstanceOf(Range::class, $e);
        }
    }

    /**
     * Test Valid and Invalid Roles
     *
     * @test
     * @dataProvider rolesProvider
     *
     * @param string $role Tested role
     * @param bool   $valid Is the tested role valid?
     */
    public function runtimeRolesError($role, $valid): void
    {
        try {
            $entity = new Entity([self::USER_ID, $role]);
            $this->fail('Should have raised a Runtime exception');
        } catch (Exception $e) {
            $this->assertInstanceOf(Runtime::class, $e);
        }

        try {
            $entity = new Entity(['user_id' => self::USER_ID, $role]);
            $this->fail('Should have raised a Runtime exception');
        } catch (Exception $e) {
            $this->assertInstanceOf(Runtime::class, $e);
        }
    }

    /**
     * Test Entities
     *
     * @test
     *
     * @throws Runtime
     */
    public function entities(): void
    {
        $entities = new Entities();
        $this->assertFalse($entities->has('USERS.ADMIN'), "Role 'USERS.ADMIN' is NOT supposed to be in the empty list");

        foreach (['USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER'] as $role) {
            try {
                $entities->addEntity(new Entity(['user_id' => self::USER_ID, 'role' => $role]));
                $this->assertTrue($entities->has($role), "Role '$role' is supposed to be in");
            } catch (Exception $e) {
                $this->fail("Role '$role' should be valid");
            }
        }

        $this->assertTrue($entities->has('USERS.ADMIN'), "Role 'USERS.ADMIN' is supposed to be in");
        $this->assertTrue($entities->has('TEAMS.ADMIN'), "Role 'TEAMS.ADMIN' is supposed to be in");
        $this->assertTrue($entities->has('TEAMS.OWNER'), "Role 'TEAMS.OWNER' is supposed to be in");
        $this->assertFalse($entities->has(self::INVALID_ROLE), "Role '" . self::INVALID_ROLE . "' is NOT supposed to be in");
        $this->assertEquals(3, count($entities));
    }

    /**
     * Test toArray
     *
     * @test
     *
     * @throws NotImplemented
     */
    public function toArray(): void
    {
        foreach (['USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER'] as $role) {
            try {
                $entity = new Entity(['user_id' => self::USER_ID, 'role' => $role]);
            } catch (Exception $e) {
                $this->fail("Role '$role' should be valid");
                continue;
            }

            try {
                $entity->toArray(false);
                $this->fail("'NotImplemented' exception should have been raised");
            } catch (\Exception $e) {
                $this->assertInstanceOf(NotImplemented::class, $e);
            }

            $this->assertEquals(
                [
                    'user_id' => self::USER_ID,
                    'role'    => $role
                ],
                $entity->toArray()
            );
        }
    }

    /**
     * Test claim
     *
     * @test
     *
     * @throws NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     */
    public function claim(): void
    {
        $entities = new Entities();
        foreach (['USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER'] as $role) {
            try {
                $entity = new Entity(['user_id' => self::USER_ID, 'role' => $role]);
            } catch (Exception $e) {
                $this->fail("Role '$role' should be valid");
                continue;
            }
            $entities->addEntity($entity);
        }

        //--- Test the actual method
        $this->assertEquals(['USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER'], $entities->getRoles());
        //--- Testing the "cool" code that is no longer used in \Roles\Entities::getClaim() ;)
        $this->assertEquals(['USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER'], $entities->toArray('role'));
    }
}