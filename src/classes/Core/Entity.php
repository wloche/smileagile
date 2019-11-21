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
     * @param bool $includeKey Should include the primary key or not?
     *                         Useful for POST or PUT
     * @return array
     */
    abstract public function toArray($includeKey = true);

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
