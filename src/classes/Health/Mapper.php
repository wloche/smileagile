<?php
/**
 * Class Mapper
 *
 * @package Health
 */

declare(strict_types=1);

namespace Health;

use PDOException;

/**
 * Class Mapper
 *
 * @package Health
 */
class Mapper
{
    /** The database: null when it can't be reached (not a \Core\Mapper: its connection is never null) */
    private ?\PDO $db;

    /** The last error, set by {@see check()} */
    private ?PDOException $_error = null;

    /**
     * Mapper constructor: no database (null) when it can't be reached
     *
     * @param \PDO|null $db
     */
    public function __construct(?\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Is the database reachable? A transaction begun and committed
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
     * Get the last PDO error: after a failed {@see check()}
     * @return PDOException
     */
    public function getError(): PDOException
    {
        return $this->_error ?? new PDOException('No error');
    }

}
