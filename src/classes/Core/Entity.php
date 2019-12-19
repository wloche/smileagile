<?php
/**
 * Class Entity
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\NotImplemented;

/**
 * Class Entity
 *
 * @package Core
 */
abstract class Entity
{

    /**
     * To a JSON string
     *
     * @return string
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * To Array
     *
     * @param bool  $includeKey Should include the primary key or not?
     *                          Useful for POST or PUT
     * @param array $cols       Columns to extract
     * @return array
     */
    final public function toArray($includeKey = true, array $cols = []): array
    {
        $values = $this->_toArray($includeKey);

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
     * Internal toArray()
     * @param bool $includeKey
     * @return array
     */
    abstract protected function _toArray($includeKey = true): array;

    /**
     * From Array
     *
     * - Must return a new instance
     * - Must be overridden w/ the specificity of the Entity (not all the attributes are update-able)
     *
     * @param array $entity
     *
     * @return Entity
     *
     * @throws NotImplemented Not implemented by default
     */
    public function fromArray(array $entity): Entity
    {
        throw new NotImplemented(get_class($this) . '::' . __FUNCTION__);
    }

    /**
     * Generic getter
     *
     * To be used with parsimony due to performance: use explicit getters whenever possible
     *
     * @param $attribute
     *
     * @return mixed
     *
     * @throws \ReflectionException
     * @throws NotImplemented
     */
    final public function get($attribute)
    {
        $attribute = trim($attribute);
        if (!$attribute) {
            throw new NotImplemented(get_class($this) . '::' . __METHOD__ . "(): attribute cannot be empty");
        }

        $reflect = new \ReflectionClass($this);

        try {
            $getter = 'get' . self::toSnakeCase($attribute);
            $method = $reflect->getMethod($getter);
            return $method->invoke($this);
        } catch (\ReflectionException $e) {
            throw new NotImplemented(get_class($this) . '::' . __METHOD__ . "('$attribute'): unknown getter '$getter()'");
        }
    }

    /**
     * From under_scores to SnakeCase
     *
     * @param $string
     *
     * @return mixed
     *
     * @see https://stackoverflow.com/questions/2791998/convert-dashes-to-camelcase-in-php
     */
    public static function toSnakeCase($string)
    {
        return str_replace('_', '', ucwords($string, '_'));
    }

    /**
     * From under_scores to camelCase
     *
     * @param $string
     *
     * @return mixed
     *
     * @see https://stackoverflow.com/questions/2791998/convert-dashes-to-camelcase-in-php
     */
    public static function toCamelCase($string)
    {
        return lcfirst(self::toSnakeCase($string));
    }

}
