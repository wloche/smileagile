<?php
/**
 * Class Mapper
 *
 * @package Core
 */

namespace Core;

use PDO;

/**
 * Class Mapper
 *
 * @package Core
 */
abstract class Mapper
{

    /** @var PDO Connection to the database server */
    protected $db;

    /**
     * Mapper constructor.
     *
     * @param PDO $db
     */
    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

}
