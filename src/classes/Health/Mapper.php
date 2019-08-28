<?php
/**
 * Class Mapper
 *
 * @package Health
 */

namespace Health;

/**
 * Class Mapper
 *
 * @package Health
 */
class Mapper extends \Core\Mapper
{
    /** @var Exception */
    private $_error;

    /**
     * Get last n closed surveys
     *
     * @return boolean
     */
    public function check() {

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
     * @return Exception
     */
    public function getError()
    {
        return $this->_error;
    }

}
