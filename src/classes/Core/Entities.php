<?php
/**
 * Class Entities
 *
 * @package Core
 */

namespace Core;

use Core\Exception\Runtime;

/**
 * Class Entities
 *
 * @package Core
 */
abstract class Entities implements \Iterator, \Countable
{
    /** @var int Reindex the associative array, starting with 0 */
    public const START_WITH_ZERO = 0x01;
    /** @var int Reindex the associative array, starting with 1 */
    public const START_WITH_ONE = 0x02;
    /** @var int DO NOT reindex the associative array: keep the keys as they are */
    public const KEEP_INDEXES = 0x02;
    /** @var int What is the default behavior for the indexes */
    public const DEFAULT = self::KEEP_INDEXES;

    /** @var int One of DEFAULT, START_WITH_ZERO, START_WITH_ONE or KEEP_INDEXES */
    private $_options;
    /** @var \PDO Database instance */
    private $_database;

    /**
     * @var array Entities
     */
    private $_entities = [];

    /**
     * Entities constructor
     *
     * @param int $options One of DEFAULT, START_WITH_ZERO, START_WITH_ONE or KEEP_INDEXES
     *
     * @param \PDO|null $database Database instance
     *
     * @throws Runtime
     */
    final public function __construct($options = self::KEEP_INDEXES, \PDO $database = null)
    {
        $this->setOptions($options);
        if (null !== $database) {
            $this->_database = $database;
        }
    }

    /**
     * Set options
     *
     * @param int $options One of DEFAULT, START_WITH_ZERO, START_WITH_ONE or KEEP_INDEXES
     *
     * @throws Runtime
     */
    final public function setOptions($options): void
    {
        switch ($options) {
            case self::DEFAULT:
            case self::START_WITH_ZERO:
            case self::START_WITH_ONE:
            case self::KEEP_INDEXES:
                $this->_options = $options;
                break;
            default:
                throw new Runtime('Invalid option');
        }
    }

    /**
     * Count elements of an object
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->_entities);
    }

    /**
     * Get Database
     *
     * @return \PDO
     */
    final protected function _getDatabase(): \PDO
    {
        return $this->_database;
    }

    /**
     * Get entities
     *
     * @return array
     */
    final protected function _getEntities(): array
    {
        return $this->_entities;
    }

    /**
     * Set entities
     *
     * @param array $entities
     */
    final protected function _setEntities(array $entities): void
    {
        if (count($entities) === 0) {
            $this->_entities = [];
            return;
        }

        switch ($this->_options) {
            case self::START_WITH_ZERO:
                $entities = array_values($entities);
                break;
            case self::START_WITH_ONE:
                $entities = array_combine(range(1, count($entities)) , array_values($entities));
                break;
        }

        $this->_entities = $entities;
    }

    /**
     * @inheritDoc
     */
    final public function current()
    {
        return current($this->_entities);
    }

    /**
     * @inheritDoc
     */
    final public function next()
    {
        return next($this->_entities);
    }

    /**
     * @inheritDoc
     */
    final public function key()
    {
        return key($this->_entities);
    }

    /**
     * @inheritDoc
     */
    final public function valid(): bool
    {
        $key = $this->key();
        return ($key !== null && $key !== false);
    }

    /**
     * @inheritDoc
     */
    final public function rewind(): void
    {
        reset($this->_entities);
    }

}