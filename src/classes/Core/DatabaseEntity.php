<?php
/**
 * Class DatabaseEntity
 *
 * @package Core
 */

namespace Core;

use Core\Exception\Range;
use Core\Exception\Runtime;

/**
 * Class DatabaseEntity
 *
 * @package Core
 */
abstract class DatabaseEntity extends Entity
{

    /** @var array Attributes */
    private $attributes = [];

    /**
     * Get the primary key's value
     *
     * @return mixed
     */
    abstract public function getId();

    /**
     * Set an attribute
     *
     * @param string $name
     * @param mixed $value
     * @return DatabaseEntity
     *
     * @throws Runtime
     */
    final public function setAttribute($name, $value): self
    {
        if (!is_string($name)) {
            throw new Runtime(get_class($this) . '::' . __FUNCTION__ . '(): name must be a string');
        }

        $this->attributes[$name] = $value;
        return $this;
    }

    /**
     * Get a previously set attribute
     *
     * @param string $name
     * @param mixed $default
     *
     * @return mixed|null
     *
     * @throws Runtime
     */
    final public function getAttribute($name, $default = null)
    {
        if (!is_string($name)) {
            throw new Runtime(get_class($this) . '::' . __FUNCTION__ . '(): name must be a string');
        }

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
     * Factory of empty resources
     *
     * @return DatabaseEntity
     * @throws Range
     */
    public static function factory()
    {
        try {
            return new static([], true);
        } catch (\Exception $e) {
            throw new Range(static::class . ' does not support Entity factory');
        }
    }

}