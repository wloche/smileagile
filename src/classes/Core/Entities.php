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
abstract class Entities implements \Iterator
{

    const START_WITH_ZERO = 0x01;
    const START_WITH_ONE = 0x02;
    const KEEP_INDEXES = 0x02;

    private $_options;

    /**
     * @var array Entities
     */
    private $_entities = [];

    final public function __construct($options = self::KEEP_INDEXES)
    {
        $this->setOptions($options);
    }

    final public function setOptions($options)
    {
        switch ($options) {
            case self::START_WITH_ZERO:
            case self::START_WITH_ONE:
            case self::KEEP_INDEXES:
                $this->_options = $options;
                break;
            default:
                throw new \OutOfRangeException('Invalid optiop');
        }
    }

    final protected function _getEntities(): array
    {
        return $this->_entities;
    }

    final protected function _setEntities(array $entities)
    {
        switch ($this->_options) {
            case self::START_WITH_ZERO:
                $entities = array_values($entities);
                break;
            case self::START_WITH_ONE:
                $entities = array_combine (range(1, count($entities)) , array_values($entities));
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