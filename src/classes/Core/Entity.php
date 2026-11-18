<?php
/**
 * Class Entity
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\NotImplemented;
use Core\Exception\Runtime;

/**
 * Class Entity
 *
 * @package Core
 */
abstract class Entity implements \ArrayAccess
{

    /**
     * @var string[] Fields never sent to a client, f.e. a password hash: left out by {@see self::toPublicArray()}.
     * Each entity with secrets declares its own; {@see self::toArray()} keeps them (the mappers save with it).
     */
    public const array SECRET_FIELDS = [];

    /**
     * For Debug purpose only!
     *
     * @return string
     */
    public function __toString(): string
    {
        if (!\Core\Env::isDev()) {
            return '';
        }
        return json_encode($this->toArray(), JSON_PRETTY_PRINT) ?: '';
    }

    /**
     * To a JSON string
     *
     * @return string
     */
    public function toJson(): string
    {
        return (string) json_encode($this->toArray());
    }

    /**
     * As sent to a client: without the {@see self::SECRET_FIELDS}
     *
     * @return array
     */
    final public function toPublicArray(): array
    {
        return array_diff_key($this->toArray(), array_flip(static::SECRET_FIELDS));
    }

    /**
     * As sent to a client, in JSON: without the {@see self::SECRET_FIELDS}
     *
     * @return string
     */
    final public function toPublicJson(): string
    {
        return (string) json_encode($this->toPublicArray());
    }

    /**
     * Implements \ArrayAccess
     * @param mixed $offset
     * @return bool
     */
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->toArray()[$offset]);
    }

    /**
     * Implements \ArrayAccess: getter as an array
     * @usedBy \Twig via the templates (chaining objects are not working)
     * @param mixed $offset
     * @return mixed
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->toArray()[$offset];
    }

    /**
     * Implements \ArrayAccess: setter as an array
     *
     * @param mixed $offset
     * @param mixed $value
     * @return void
     *
     * @throws Runtime
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new Runtime(static::class . ': does not accept direct set');
    }

    /**
     * Implements \ArrayAccess: getter as an array
     *
     * @param mixed $offset
     * @return void
     *
     * @throws Runtime
     */
    public function offsetUnset(mixed $offset): void
    {
        throw new Runtime(static::class . ': does not accept direct unset');
    }

    /**
     * To Array
     *
     * @param bool  $includeKey Should include the primary key or not?
     *                          Useful for POST or PUT
     * @param array $cols       Columns to extract
     * @return array
     */
    final public function toArray(bool $includeKey = true, array $cols = []): array
    {
        $values = $this->fields($includeKey);

        if (count($cols)) {
            $strippedValues = $values;
            foreach ($values as $col => $value) {
                if (!in_array($col, $cols, true)) {
                    unset($strippedValues[$col]);
                }
            }
            return $strippedValues;
        }

        return $values;
    }

    /**
     * The entity's fields, by their names: {@see toArray()} filters them
     *
     * @param bool $includeKey With the primary key or not (f.e. an insert)
     * @return array
     */
    abstract protected function fields(bool $includeKey = true): array;

    /**
     * From Array
     *
     * - Must return a new instance
     * - Must be overridden w/ the specificity of the Entity (not all the attributes are update-able)
     *
     * @param array $values The fields to update (the overrides' name too: the named arguments)
     *
     * @return Entity
     *
     * @throws NotImplemented Not implemented by default
     */
    public function fromArray(array $values): Entity
    {
        throw new NotImplemented(get_class($this) . '::' . __FUNCTION__);
    }

    /**
     * Generic getter
     *
     * To be used with parsimony due to performance: use explicit getters whenever possible
     *
     * @param string $attribute F.e. team_id
     *
     * @return mixed
     *
     * @throws \ReflectionException
     * @throws NotImplemented
     */
    final public function get(string $attribute): mixed
    {
        $attribute = trim($attribute);
        if (!$attribute) {
            throw new NotImplemented(get_class($this) . '::' . __METHOD__ . "(): attribute cannot be empty");
        }

        $reflect = new \ReflectionClass($this);

        $getter = 'get' . self::toSnakeCase($attribute);
        try {
            $method = $reflect->getMethod($getter);
            return $method->invoke($this);
        } catch (\ReflectionException $e) {
            throw new NotImplemented(get_class($this) . '::' . __METHOD__ . "('$attribute'): unknown getter '$getter()'");
        }
    }

    /**
     * From under_scores to SnakeCase
     *
     * @param string $string F.e. team_id
     *
     * @return string F.e. TeamId
     *
     * @see https://stackoverflow.com/questions/2791998/convert-dashes-to-camelcase-in-php
     */
    public static function toSnakeCase(string $string): string
    {
        return str_replace('_', '', ucwords($string, '_'));
    }

    /**
     * From under_scores to camelCase
     *
     * @param string $string F.e. team_id
     *
     * @return string F.e. teamId
     *
     * @see https://stackoverflow.com/questions/2791998/convert-dashes-to-camelcase-in-php
     */
    public static function toCamelCase(string $string): string
    {
        return lcfirst(self::toSnakeCase($string));
    }

}
