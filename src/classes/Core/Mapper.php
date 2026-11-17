<?php
/**
 * Class Mapper
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use PDO;

/**
 * Class Mapper
 *
 * @package Core
 */
abstract class Mapper
{

    /** Connection to the database server */
    protected PDO $db;

    /**
     * Mapper constructor.
     *
     * @param PDO $db
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

}
