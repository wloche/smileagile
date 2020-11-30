<?php
declare(strict_types=1);
namespace Poker;

class SequenceItem
{
//    const QUESTION_MARK = 0b01;
//    const INFINITE = 0b10;

    private $value = '';
    private $isSpecial = false;

    public function __construct($value)
    {
        $this->value = $value;
        $this->isSpecial = !is_int($value);
//        switch ($value) {
//            case Sequence::INFINITE:
//
//        }
    }

    public function getValue()
    {
        return $this->value;
    }

    public function getIsSpecial(): bool
    {
        return $this->isSpecial;
    }

}