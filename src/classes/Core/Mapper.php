<?php
/**
 * Class Mapper
 *
 * @package Core
 */

namespace Core;

/**
 * Class Mapper
 *
 * @package Core
 */
abstract class Mapper {

    /** @var PDO */
    protected $db;

    /**
     * Mapper constructor.
     * @param \PDO $db
     */
    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

}
