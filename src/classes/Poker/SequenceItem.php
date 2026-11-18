<?php
declare(strict_types=1);
namespace Poker;

class SequenceItem
{
    /** A special card ("?", "&infin;"), not a number */
    private readonly bool $isSpecial;

    /**
     * @param int|string $value A number, or a special card: "?", "&infin;"
     */
    public function __construct(private readonly int|string $value)
    {
        $this->isSpecial = !is_int($value);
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