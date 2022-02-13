<?php
/**
 * Class Mapper
 *
 * @package Health
 */

namespace Health;

use PDOException;

/**
 * Class Mapper
 *
 * @package Health
 */
class Mapper extends \Core\Mapper
{
    /** @var PDOException Error reported */
    private $_error;

    /**
     * Mapper constructor (may be null).
     *
     * @param PDO $db
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Get last n closed surveys
     *
     * @return bool
     */
    public function check(): bool
    {
        if ($this->db === null) {
            $this->_error = new \PDOException('Cannot connect to database');
            return false;
        }
        try {
            $this->db->beginTransaction();
            $this->db->commit();
        } catch (\PDOException $e) {
            $this->_error = $e;
            return false;
        }

        return true;
    }

    /**
     * Get the last PDO error
     * @return PDOException
     */
    public function getError(): PDOException
    {
        return $this->_error;
    }

}
