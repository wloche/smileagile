<?php
/**
 * Class Patch
 *
 * @package Core
 */

namespace Core;

/**
 * Class Patch
 *
 * @package Core
 */
class Patch extends Entity
{
    public const OP_TEST    = 'test';
    public const OP_REMOVE  = 'remove';
    public const OP_ADD     = 'add';
    public const OP_REPLACE = 'replace';
    public const OP_MOVE    = 'move';
    public const OP_COPY    = 'copy';

    private const AUTHORIZED_OPS = [
        self::OP_TEST,
        self::OP_REMOVE,
        self::OP_ADD,
        self::OP_REPLACE,
        self::OP_MOVE,
        self::OP_COPY
    ];

    /** @var string Operation */
    protected $op;
    /** @var string From */
    protected $from;
    /** @var string Path */
    protected $path;
    /** @var string|null Value */
    protected $value;


    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     */
    public function __construct(array $data) {
        //### op
        if (!array_key_exists('op', $data)) {
            throw new \RuntimeException(__CLASS__ . ': op attribute is mandatory');
        }
        if (!in_array($data['op'], self::AUTHORIZED_OPS, true)) {
            throw new \RuntimeException(__CLASS__ . ": operation '{$data['op']}' is not authorized");
        }
        $this->op = $data['op'];

        //### from
        if (in_array($this->op, [self::OP_COPY, self::OP_MOVE], true)) {
            if (!array_key_exists('from', $data)) {
                throw new \RuntimeException(__CLASS__ . ': from attribute is mandatory with copy or move ops');
            }
            $this->from = $data['from'];
        }

        //### path
        if (!array_key_exists('path', $data)) {
            throw new \RuntimeException(__CLASS__ . ': path attribute is mandatory');
        }
        $this->path = $data['path'];

        //### value
        if (in_array($this->op, [self::OP_REMOVE, self::OP_COPY, self::OP_MOVE], true)) {
            if (array_key_exists('value', $data)) {
                throw new \RuntimeException(__CLASS__ . ': value attribute must be avoided with remove, copy or move ops');
            }
        } else {
            if (!array_key_exists('value', $data)) {
                throw new \RuntimeException(__CLASS__ . ': value attribute is mandatory with non remove op');
            }
            $this->value = $data['value'];
        }
    }

    /**
     * @return string
     */
    public function getOp()
    {
        return $this->op;
    }

    /**
     * @return string
     */
    public function getFrom()
    {
        return $this->from;
    }

    /**
     * @return string
     */
    public function getPath()
    {
        return $this->path;
    }

    /**
     * @return string|null
     */
    public function getValue()
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function toArray($includeKey = true)
    {
        return [
            'op'    => $this->getOp(),
            'from'  => $this->getFrom(),
            'path'  => $this->getPath(),
            'value' => $this->getValue()
        ];
    }

    /**
     * To String
     *
     * @return string
     */
    public function __toString()
    {
        $v = is_array($this->value) ? implode(', ', $this->value) : $this->value;
        return $this->op
            . ($this->from ? ' from: ' . $this->from : '')
            . ' path: ' . $this->path
            . ($v ? ' value: ' . $v : '');
    }
}