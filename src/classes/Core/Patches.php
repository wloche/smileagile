<?php
/**
 * Class Patches
 *
 * @package Core
 */

namespace Core;

/**
 * Class Patches
 *
 * @uses Patch
 *
 * @package Core
 *
 * @todo Why not using \Core\Entities?
 */
class Patches implements \Iterator
{

    /** @var array Collection */
    private $_collection = [];

    /**
     * Patches constructor.
     *
     * @param array $data
     */
    public function __construct(array $data)
    {
        foreach ($data as $v) {
            $this->_collection[] = new Patch($v);
        }
    }

    /**
     * @inheritDoc
     */
    public function current(): mixed
    {
        return current($this->_collection);
    }

    /**
     * @inheritDoc
     */
    public function next(): void
    {
        next($this->_collection);
    }

    /**
     * @inheritDoc
     */
    public function key(): mixed
    {
        return key($this->_collection);
    }

    /**
     * @inheritDoc
     */
    public function valid(): bool
    {
        $key = $this->key();
        return ($key !== null && $key !== false);
    }

    /**
     * @inheritDoc
     */
    public function rewind(): void
    {
        reset($this->_collection);
    }

    /**
     * To String
     *
     * @return string
     */
    public function __toString()
    {
        $s = '';
        foreach ($this as $k => $v) {
            $s .= (string) $v . "\n";
        }
        return $s;
    }

}