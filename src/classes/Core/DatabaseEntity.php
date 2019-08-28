<?php
/**
 * Class DatabaseEntity
 *
 * @package Core
 */

namespace Core;

/**
 * Class DatabaseEntity
 *
 * @package Core
 */
abstract class DatabaseEntity extends Entity
{

    //abstract public function toArray($includeKey = true);

    /**
     * Get the primary key's value
     *
     * @return mixed
     */
    abstract public function getId();

}