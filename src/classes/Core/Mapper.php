<?php
namespace Core;

abstract class Mapper {
    /** @var PDO */
    protected $db;

    public function __construct(\PDO $db) {
        $this->db = $db;
    }

}
