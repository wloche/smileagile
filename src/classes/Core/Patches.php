<?php
/**
 * Class Patches
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\BadRequest;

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

    /** @var Patch[] Collection */
    private array $_collection = [];

    /**
     * Patches constructor.
     *
     * @param array<mixed> $data The operations, each an object (f.e. {"op": "replace", "path": "/is_active", "value": true})
     *
     * @throws BadRequest An operation not an object
     * @throws Exception\Range An operation not valid ({@see Patch})
     */
    public function __construct(array $data)
    {
        foreach ($data as $v) {
            if (!is_array($v)) {
                throw new BadRequest('A JSON list of operations is expected');
            }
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
    public function __toString(): string
    {
        $s = '';
        foreach ($this as $v) {
            $s .= (string) $v . "\n";
        }
        return $s;
    }

}