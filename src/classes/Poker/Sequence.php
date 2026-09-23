<?php
declare(strict_types=1);
namespace Poker;

use Poker\Sequence\Fibonacci;

abstract class Sequence implements \Iterator, \Countable
{
    const QUESTION_MARK = 0b01;
    const INFINITY = 0b10;

    const FIBONACCI = 'Fibonacci';

    private $flags = 0;
    protected static $sequence = [ ];

    private $seq = [];
    private $index = 0;

    private function __construct()
    {
        if (count(static::$sequence) === 0) {
            throw new \Core\Exception\Runtime("The class '" . get_class($this) . "' has to redefine \$sequence");
        }
    }

    public static function factory($sequence)
    {
        switch ($sequence) {
            case self::FIBONACCI:
                return new Fibonacci();
            default:
                throw new \Core\Exception\Range("Sequence '$sequence' is not supported");
        }
    }

    public function withQuestionMark()
    {
        $seq = clone $this;
        $seq->addFlag(self::QUESTION_MARK);
        return $seq;
    }

    public function withInfinity()
    {
        $seq = clone $this;
        $seq->addFlag(self::INFINITY);
        return $seq;
    }

//    /**
//     * @param int $flags
//     * @return int[]
//     */
//    static public function getFibonacciSequence($flags = 0): array
//    {
//        return self::addFlags(static::$sequence, $flags);
//    }

    private function addFlag($flag)
    {
        $this->flags |= $flag;
    }

    private function init()
    {
        $this->seq = static::$sequence;
        if (($this->flags & self::QUESTION_MARK) === self::QUESTION_MARK) {
            array_unshift(
                $this->seq,
                new SequenceItem('?')
//                '?'
            );
        }
        if (($this->flags & self::INFINITY) === self::INFINITY) {
            array_push(
                $this->seq,
                new SequenceItem('&infin;')
//                '&infin;'
            );
        }
    }

//    static private function addFlags($sequence, $flags): array
//    {
//        $s = $sequence;
//        if (($flags & self::QUESTION_MARK) === self::QUESTION_MARK) {
//            array_unshift($s, '?');
//        }
//        if (($flags & self::INFINITY) === self::INFINITY) {
//            array_push($s, '&infin;');
//        }
//        return $s;
//    }

    public function current(): mixed
    {
        if ($this->seq[$this->index] instanceof SequenceItem) {
            return $this->seq[$this->index];
        }

        return new SequenceItem($this->seq[$this->index]);
    }

    public function next(): void
    {
        ++$this->index;
    }

    public function key(): int
    {
        return $this->index;
    }

    public function valid(): bool
    {
        return isset($this->seq[$this->index]);
    }

    public function rewind(): void
    {
        $this->init();
        $this->index = 0;
    }

    public function count(): int
    {
        $this->rewind();
        return count(static::$sequence);
    }



}
