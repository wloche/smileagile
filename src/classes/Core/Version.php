<?php
/**
 * Class Version
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\Runtime;

/**
 * Class Version
 *
 * @package Core
 */
class Version
{

    /** Major version */
    private int $major = 0;
    /** Minor version */
    private int $minor = 0;
    /** Patch version */
    private int $patch = 0;

    /** Separator */
    private const string SEPARATOR = '.';

    /**
     * Version constructor.
     *
     * @param string|array<int|string> $v Version, f.e. "1.9.0", "v1.9" or [1, 9, 0]
     *
     * @throws Runtime
     */
    public function __construct(string|array $v)
    {
        if (is_string($v)) {
            $this->fromString($v);
        } else {
            $this->fromArray($v);
        }
    }

    /**
     * Get the Major version
     *
     * @return int
     */
    public function getMajor(): int
    {
        return $this->major;
    }

    /**
     * Get the Minor version
     *
     * @return int
     */
    public function getMinor(): int
    {
        return $this->minor;
    }

    /**
     * Get the Patch version
     *
     * @return int
     */
    public function getPatch(): int
    {
        return $this->patch;
    }

    /**
     * Get the array representation
     *
     * @return array{int, int, int}
     */
    public function toArray(): array
    {
        return [ $this->major, $this->minor, $this->patch ];
    }

    /**
     * Initialize version from a string
     *
     * @param string $v Version, might start with 'V' or 'v'
     *
     * @throws Runtime
     */
    private function fromString(string $v): void
    {
        //--- remove any leading 'V', commonly used
        $v = (string) preg_replace('/^V/i', '', $v);
        $this->fromArray(explode(self::SEPARATOR, $v));
    }

    /**
     * Initialize version from an array
     *
     * @param array<int|string> $v Version, its numbers (texts from a string)
     *
     * @throws Runtime
     */
    private function fromArray(array $v): void
    {
        if (count($v) === 0) {
            throw new Runtime('Version should not be an empty string');
        }
        if (count($v) > 3) {
            throw new Runtime('Version can only be 3 numbers, dot separated');
        }

        $this->major = self::number($v[0], 'Major');

        if (count($v) >= 2) {
            $this->minor = self::number($v[1], 'Minor');
        }

        if (count($v) >= 3) {
            $this->patch = self::number($v[2], 'Patch');
        }
    }

    /**
     * A version's number: a positive integer (a text from a string)
     *
     * @param mixed $number
     * @param string $name Major, Minor or Patch
     *
     * @return int
     *
     * @throws Runtime Not a positive integer
     */
    private static function number(mixed $number, string $name): int
    {
        $int = filter_var($number, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($int === false) {
            throw new Runtime("$name version must be a positive INT");
        }

        return $int;
    }

    /**
     * Get the milestone "{major}.{minor}"
     *
     * @return string
     */
    public function getMilestone(): string
    {
        return $this->major . self::SEPARATOR . $this->getMinor();
    }

    /**
     * String representation
     *
     * @return string
     */
    public function __toString(): string
    {
        return implode(self::SEPARATOR, $this->toArray());
    }

}
