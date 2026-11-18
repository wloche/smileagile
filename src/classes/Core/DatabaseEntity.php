<?php
/**
 * Class DatabaseEntity
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\Range;

/**
 * Class DatabaseEntity
 *
 * @package Core
 */
abstract class DatabaseEntity extends Entity
{

    /** @var array<string, mixed> Attributes: the data a view adds (f.e. a team's owners), not saved */
    private array $attributes = [];

    /**
     * An entity from its data, or empty (its data not checked: f.e. {@see factory()}, a resource to check)
     *
     * Declared here, so every entity's constructor is the same (PHP checks it): {@see factory()}'s `new static()` safe
     *
     * @param array<mixed> $data The data to use to create
     * @param bool $empty An empty entity; refused by the entities whose data are mandatory (f.e. a user)
     *
     * @throws \Exception The data not valid (f.e. \Core\Exception\Range), an empty one refused
     */
    abstract public function __construct(array $data, bool $empty = false);

    /**
     * Get the primary key's value
     *
     * @return int|null Null until saved (some entities)
     */
    abstract public function getId(): ?int;

    /**
     * Set an attribute
     *
     * @param string $name
     * @param mixed $value
     * @return DatabaseEntity
     */
    final public function setAttribute(string $name, mixed $value): self
    {
        $this->attributes[$name] = $value;
        return $this;
    }

    /**
     * Get a previously set attribute
     *
     * @param string $name
     * @param mixed $default
     *
     * @return mixed $default when not set
     */
    final public function getAttribute(string $name, mixed $default = null): mixed
    {
        if (array_key_exists($name, $this->attributes)) {
            return $this->attributes[$name];
        }
        return $default;
    }

    /**
     * UUID generation
     * @return string
     */
    protected final function generateUuid(): string
    {
        try {
            $uuid = bin2hex(random_bytes(18));
        } catch (\Exception $e) {
            $uuid = uniqid('', true);
        }
        return $uuid;
    }

    /**
     * Factory of empty resources: the entity's class (f.e. \Teams\Entity::factory() a team)
     *
     * @return static
     * @throws Range The entity has no empty one (its constructor requires its data)
     */
    public static function factory(): static
    {
        try {
            return new static([], true);
        } catch (\Exception $e) {
            throw new Range(static::class . ' does not support Entity factory');
        }
    }

}