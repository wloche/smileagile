<?php
/**
 * Class RoleTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Auth\Acl;
use Core\Exception;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Tests\Core\UnitTest;
use Roles\Entity;
use Roles\Entities;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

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
    public static function rolesProvider(): array
    {
        return [
            //--- Valid roles
            [Acl::ROLE_USERS_ADMIN, true],
            [Acl::ROLE_TEAMS_ADMIN, true],
            [Acl::ROLE_TEAMS_OWNER, true],
            //--- Invalid roles
            ['', false],
            [null, false],
            ['invalid Role!', false],
        ];
    }

    /**
     * Test Valid and Invalid Roles
     *
     * @param string|null $role Tested role
     * @param bool   $valid Is the tested role valid?
     */
    #[Test]
    #[DataProvider('rolesProvider')]
    public function validAndInvalidRoles(?string $role, bool $valid): void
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
     * @param string|null $role Tested role
     * @param bool   $valid Is the tested role valid?
     */
    #[Test]
    #[DataProvider('rolesProvider')]
    public function runtimeRolesError(?string $role, bool $valid): void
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
     * @throws Runtime
     */
    #[Test]
    public function entities(): void
    {
        $entities = new Entities();
        $this->assertFalse(
            $entities->has(Acl::ROLE_USERS_ADMIN),
            "Role Acl::ROLE_USERS_ADMIN is NOT supposed to be in the empty list"
        );

        foreach ([Acl::ROLE_USERS_ADMIN, Acl::ROLE_TEAMS_ADMIN, Acl::ROLE_TEAMS_OWNER] as $role) {
            try {
                $entities->addEntity(new Entity(['user_id' => self::USER_ID, 'role' => $role]));
                $this->assertTrue($entities->has($role), "Role '$role' is supposed to be in");
            } catch (Exception $e) {
                $this->fail("Role '$role' should be valid");
            }
        }

        $this->assertTrue(
            $entities->has(Acl::ROLE_USERS_ADMIN),
            "Role Acl::ROLE_USERS_ADMIN is supposed to be in"
        );
        $this->assertTrue(
            $entities->has(Acl::ROLE_TEAMS_ADMIN),
            "Role Acl::ROLE_TEAMS_ADMIN is supposed to be in"
        );
        $this->assertTrue(
            $entities->has(Acl::ROLE_TEAMS_OWNER),
            "Role Acl::ROLE_TEAMS_OWNER is supposed to be in"
        );
        $this->assertFalse(
            $entities->has(self::INVALID_ROLE), "Role '" . self::INVALID_ROLE . "' is NOT supposed to be in");
        $this->assertEquals(3, count($entities));
    }

    /**
     * Test toArray
     *
     * @throws NotImplemented
     */
    #[Test]
    public function toArray(): void
    {
        foreach ([Acl::ROLE_USERS_ADMIN, Acl::ROLE_TEAMS_ADMIN, Acl::ROLE_TEAMS_OWNER] as $role) {
            try {
                $entity = new Entity(['user_id' => self::USER_ID, 'role' => $role]);
            } catch (Exception $e) {
                $this->fail("Role '$role' should be valid");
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
     * @throws NotImplemented
     * @throws Runtime
     * @throws \ReflectionException
     */
    #[Test]
    public function claim(): void
    {
        $entities = new Entities();
        foreach ([Acl::ROLE_USERS_ADMIN, Acl::ROLE_TEAMS_ADMIN, Acl::ROLE_TEAMS_OWNER] as $role) {
            try {
                $entity = new Entity(['user_id' => self::USER_ID, 'role' => $role]);
            } catch (Exception $e) {
                $this->fail("Role '$role' should be valid");
            }
            $entities->addEntity($entity);
        }

        //--- Test the actual method
        $this->assertEquals(
            [Acl::ROLE_USERS_ADMIN, Acl::ROLE_TEAMS_ADMIN, Acl::ROLE_TEAMS_OWNER],
            $entities->getRoles()
        );
        //--- Testing the "cool" code that is no longer used in \Roles\Entities::getClaim() ;)
        $this->assertEquals(
            [Acl::ROLE_USERS_ADMIN, Acl::ROLE_TEAMS_ADMIN, Acl::ROLE_TEAMS_OWNER],
            $entities->toArray('role')
        );
    }
}