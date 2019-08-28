<?php
/**
 * Class Entity
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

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

}
