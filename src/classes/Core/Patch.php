<?php
/**
 * Class Patch
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\Range;

/**
 * Class Patch
 *
 * @package Core
 */
class Patch extends Entity
{
    public const string OP_TEST    = 'test';
    public const string OP_REMOVE  = 'remove';
    public const string OP_ADD     = 'add';
    public const string OP_REPLACE = 'replace';
    public const string OP_MOVE    = 'move';
    public const string OP_COPY    = 'copy';

    private const array AUTHORIZED_OPS = [
        self::OP_TEST,
        self::OP_REMOVE,
        self::OP_ADD,
        self::OP_REPLACE,
        self::OP_MOVE,
        self::OP_COPY
    ];

    /** Operation: one of {@see self::AUTHORIZED_OPS} */
    protected string $op;
    /** From: copy and move only */
    protected ?string $from = null;
    /** Path, f.e. /is_active */
    protected string $path;
    /** Value: any JSON value (a text, a number, a boolean, a list...); none with remove, copy and move */
    protected mixed $value = null;


    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array<mixed> $data The data to use to create
     *
     * @throws Range
     */
    public function __construct(array $data) {
        //### op
        if (!array_key_exists('op', $data)) {
            throw new Range(__CLASS__ . ': op attribute is mandatory');
        }
        if (!in_array($data['op'], self::AUTHORIZED_OPS, true)) {
            throw new Range(__CLASS__ . ": operation '" . (is_scalar($data['op']) ? $data['op'] : gettype($data['op'])) . "' is not authorized");
        }
        $this->op = $data['op'];

        //### from
        if (in_array($this->op, [self::OP_COPY, self::OP_MOVE], true)) {
            if (!array_key_exists('from', $data)) {
                throw new Range(__CLASS__ . ': from attribute is mandatory with copy or move ops');
            }
            if (!is_string($data['from'])) {
                throw new Range(__CLASS__ . ': from attribute must be a string');
            }
            $this->from = $data['from'];
        }

        //### path
        if (!array_key_exists('path', $data)) {
            throw new Range(__CLASS__ . ': path attribute is mandatory');
        }
        if (!is_string($data['path'])) {
            throw new Range(__CLASS__ . ': path attribute must be a string');
        }
        $this->path = $data['path'];

        //### value
        if (in_array($this->op, [self::OP_REMOVE, self::OP_COPY, self::OP_MOVE], true)) {
            if (array_key_exists('value', $data)) {
                throw new Range(__CLASS__ . ': value attribute must be avoided with remove, copy or move ops');
            }
        } else {
            if (!array_key_exists('value', $data)) {
                throw new Range(__CLASS__ . ': value attribute is mandatory with non remove op');
            }
            $this->value = $data['value'];
        }
    }

    /**
     * @return string
     */
    public function getOp(): string
    {
        return $this->op;
    }

    /**
     * @return string|null null: not a copy nor a move
     */
    public function getFrom(): ?string
    {
        return $this->from;
    }

    /**
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @return mixed Any JSON value; null with remove, copy and move
     */
    public function getValue(): mixed
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true): array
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
    public function __toString(): string
    {
        $v = is_scalar($this->value) || $this->value === null ? (string) $this->value : json_encode($this->value);
        return $this->op
            . ($this->from ? ' from: ' . $this->from : '')
            . ' path: ' . $this->path
            . ($v ? ' value: ' . $v : '');
    }
}