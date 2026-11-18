<?php
/**
 * Class EntitiesTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Entities;
use Core\Exception\Runtime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Roles\Entity;
use Tests\Core\UnitTest;

/**
 * Class EntitiesTest
 *
 * {@see Entities}' options: the keys of the entities set, reindexed from 0, from 1, or kept as they are (the default)
 *
 * @package Tests\UnitTests
 */
class EntitiesTest extends UnitTest
{

    /**
     * The options and the keys expected for entities set with the keys 'a', 'b' and 'c'
     *
     * @return array<string, array{int, array<int|string>}>
     */
    public static function optionsProvider(): array
    {
        return [
            'from 0'           => [Entities::START_WITH_ZERO, [0, 1, 2]],
            'from 1'           => [Entities::START_WITH_ONE, [1, 2, 3]],
            'the keys kept'    => [Entities::KEEP_INDEXES, ['a', 'b', 'c']],
            'the default kept' => [Entities::DEFAULT, ['a', 'b', 'c']],
        ];
    }

    /**
     * The entities' keys as the option says
     *
     * @param int $options
     * @param array<int|string> $keys
     */
    #[Test]
    #[DataProvider('optionsProvider')]
    public function keysAsTheOptionSays(int $options, array $keys): void
    {
        $entities = self::entities(['a' => self::role(1), 'b' => self::role(2), 'c' => self::role(3)], $options);

        $this->assertSame($keys, array_keys(iterator_to_array($entities)));
        $this->assertSame([1, 2, 3], array_values($entities->toArray('user_id')), 'The order kept');
    }

    /**
     * Without an option: the keys kept
     */
    #[Test]
    public function keysKeptByDefault(): void
    {
        $entities = self::entities([5 => self::role(1), 9 => self::role(2)]);

        $this->assertSame([5, 9], array_keys(iterator_to_array($entities)));
    }

    /**
     * Each option its own value: the default (keeping the keys) is none of the others
     */
    #[Test]
    public function optionsDistinct(): void
    {
        $options = [Entities::START_WITH_ZERO, Entities::START_WITH_ONE, Entities::KEEP_INDEXES];

        $this->assertSame($options, array_unique($options));
        $this->assertSame(Entities::KEEP_INDEXES, Entities::DEFAULT);
    }

    /**
     * An unknown option refused
     */
    #[Test]
    public function unknownOptionRefused(): void
    {
        $this->expectException(Runtime::class);
        self::entities([], 0x08);
    }

    /**
     * Entities set through their protected setter (as \Surveys\Entities does)
     *
     * @param array<int|string, \Core\Entity> $set The entities, by their keys
     * @param int $options
     *
     * @return Entities
     */
    private static function entities(array $set, int $options = Entities::DEFAULT): Entities
    {
        $entities = new class ($options) extends Entities {
            /** @param array<int|string, \Core\Entity> $entities */
            public function set(array $entities): static
            {
                $this->replaceEntities($entities);
                return $this;
            }
        };

        return $entities->set($set);
    }

    /**
     * A role: an entity
     *
     * @param int $userId
     *
     * @return Entity
     */
    private static function role(int $userId): Entity
    {
        return new Entity(['user_id' => $userId, 'role' => \Auth\Acl::ROLE_TEAMS_OWNER]);
    }

}
