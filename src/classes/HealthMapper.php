<?php

class HealthMapper extends Mapper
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
        } catch (PDOException $e) {
            $this->_error = $e;
            return false;
        }

        return true;
    }

    public function getError()
    {
        return $this->_error;
    }

}
