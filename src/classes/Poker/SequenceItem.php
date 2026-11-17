<?php
declare(strict_types=1);
namespace Poker;

class SequenceItem
{
//    const QUESTION_MARK = 0b01;
//    const INFINITE = 0b10;

    /** A number, or a special card: "?", "&infin;" */
    private int|string $value = '';
    private bool $isSpecial = false;

    public function __construct(int|string $value)
    {
        $this->value = $value;
        $this->isSpecial = !is_int($value);
//        switch ($value) {
//            case Sequence::INFINITE:
//
//        }
    }

    public function getValue(): int|string
    {
        return $this->value;
    }

    public function getIsSpecial(): bool
    {
        return $this->isSpecial;
    }

}