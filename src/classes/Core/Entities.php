<?php
/**
 * Class Entities
 *
 * @package Core
 */

namespace Core;

/**
 * Class Entities
 *
 * @package Core
 */
abstract class Entities implements \Iterator, \Countable
{

    public const START_WITH_ZERO = 0x01;
    public const START_WITH_ONE = 0x02;
    public const KEEP_INDEXES = 0x02;
    public const DEFAULT = self::KEEP_INDEXES;

    private $_options;
    private $_database;

    /**
     * @var array Entities
     */
    private $_entities = [];

    final public function __construct($options = self::KEEP_INDEXES, \PDO $database = null)
    {
        $this->setOptions($options);
        if (null !== $database) {
            $this->_database = $database;
        }
    }

    final public function setOptions($options)
    {
        switch ($options) {
            case self::DEFAULT:
            case self::START_WITH_ZERO:
            case self::START_WITH_ONE:
            case self::KEEP_INDEXES:
                $this->_options = $options;
                break;
            default:
                throw new \OutOfRangeException('Invalid option');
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

    final protected function _getDatabase(): \PDO
    {
        return $this->_database;
    }

    final protected function _getEntities(): array
    {
        return $this->_entities;
    }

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
    final public function valid()
    {
        $key = $this->key();
        return ($key !== null && $key !== false);
    }

    /**
     * @inheritDoc
     */
    final public function rewind()
    {
        reset($this->_entities);
    }

}