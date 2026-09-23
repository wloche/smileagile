<?php
/**
 * Class TokenTest
 *
 * @package Tests\UnitTests
 */

namespace Tests\UnitTests;

use Auth\Acl;
use Core\Exception;
use Core\Exception\Range;
use Tests\Core\UnitTest;
use Tokens\Entity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class TokenTest
 *
 * @package Tests\UnitTests
 */
class TokenTest extends UnitTest
{
    /** @var string Token ID */
    private const TOKEN_ID = 19750513;
    /** @var string Invalid resource */
    private const INVALID_RESOURCE = '**NOT_A_RESOURCE**';
    /** @var string Resource ID */
    private const RESOURCE_ID = 19750612;
    /** @var string JWT */
    private const JWT = '456fds131fdsvcx';

    /**
     * Valid and Invalid Resources
     *
     * @return array
     */
    public static function resourcesProvider(): array
    {
        $provider = [];
        foreach (Acl::RESOURCES as $resource) {
            $provider[] = [$resource, true];
        }

        return array_merge(
            $provider,
            [
                ['null', false],
                ['', false],
                [self::INVALID_RESOURCE, false],
            ]
        );
    }

    /**
     * Test missing `resource` attribute
     */
    #[Test]
    public function missingResource(): void
    {
        try {
            $entity = new Entity(['token_id' => self::TOKEN_ID, 'resource_id' => self::RESOURCE_ID, 'jwt' => self::JWT]);
            $this->fail('A token with an empty resource should not be instantiable');
        } catch (Exception\Runtime $e) {
            $this->assertEquals('resource attribute is mandatory', $e->getMessage());
        }
    }

    /**
     * Test empty token
     */
    #[Test]
    public function emptyResources(): void
    {
        $entity = new Entity([], true);
        $this->assertInstanceOf(Entity::class, $entity);
        $this->assertEquals(Acl::RESOURCE_NULL, $entity->getResource());
        // TypeError // $this->assertEquals(0, $entity->getResourceId());
        $this->assertEquals('', $entity->getJwt());
    }

    /**
     * Test Valid and Invalid Resources
     *
     * @param ?string $resource  Tested resource
     * @param bool $valid Is the tested role valid?
     */
    #[Test]
    #[DataProvider('resourcesProvider')]
    public function validAndInvalidResources(?string $resource, bool $valid): void
    {
        try {
            $entity = new Entity(['token_id' => self::TOKEN_ID, 'resource' => $resource, 'resource_id' => self::RESOURCE_ID, 'jwt' => self::JWT]);
            $this->assertTrue($valid, "Resource '$resource' is supposed to be valid");
            $this->assertEquals(self::TOKEN_ID, $entity->getId());
            $this->assertEquals($resource, $entity->getResource());
            $this->assertEquals(self::RESOURCE_ID, $entity->getResourceId());
            $this->assertEquals(self::JWT, $entity->getJwt());
        } catch (Exception $e) {
            $this->assertFalse($valid, "Resource '$resource' is supposed to be invalid");
            $this->assertInstanceOf(Range::class, $e);
        }
    }

}