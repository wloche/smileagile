<?php
declare(strict_types=1);
namespace Poker;

use Poker\Sequence\Fibonacci;

abstract class Sequence implements \Iterator, \Countable
{
    public const int QUESTION_MARK = 0b01;
    public const int INFINITY = 0b10;

    public const string FIBONACCI = 'Fibonacci';

    /** {@see QUESTION_MARK}, {@see INFINITY} */
    private int $flags = 0;
    /** @var int[] The cards: each subclass's */
    protected static array $sequence = [ ];

    /** @var array<int|SequenceItem> The cards with the flags' ones, set by {@see init()} */
    private array $seq = [];
    private int $index = 0;

    private function __construct()
    {
        if (count(static::$sequence) === 0) {
            throw new \Core\Exception\Runtime("The class '" . static::class . "' has to redefine \$sequence");
        }
    }

    /**
     * @param string $sequence {@see FIBONACCI}
     * @return self
     * @throws \Core\Exception\Range Not supported
     */
    public static function factory(string $sequence): self
    {
        switch ($sequence) {
            case self::FIBONACCI:
                return new Fibonacci();
            default:
                throw new \Core\Exception\Range("Sequence '$sequence' is not supported");
        }
    }

    public function withQuestionMark(): static
    {
        $seq = clone $this;
        $seq->addFlag(self::QUESTION_MARK);
        return $seq;
    }

    public function withInfinity(): static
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

    private function addFlag(int $flag): void
    {
        $this->flags |= $flag;
    }

    private function init(): void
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

    public function current(): SequenceItem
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
