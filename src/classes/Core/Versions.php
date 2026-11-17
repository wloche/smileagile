<?php
/**
 * Class Versions
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Versions
 *
 * @uses Version
 *
 * @package Core
 */
class Versions
{

    /**
     * Compare 2 versions
     *
     * @param Version $v1 Version 1
     * @param Version $v2 Version 2
     *
     * @return int 1, 0, -1
     */
    public static function compare(Version $v1, Version $v2): int
    {
        return $v1->toArray() <=> $v2->toArray();
    }

    /**
     * Are 2 versions equal?
     *
     * @param Version $v1 Version 1
     * @param Version $v2 Version 2
     *
     * @return bool
     */
    public static function isEqual(Version $v1, Version $v2): bool
    {
        return self::compare($v1, $v2) === 0;
    }

    /**
     * Get the max version
     *
     * @param Version $v1 Version 1
     * @param Version $v2 Version 2
     *
     * @return Version
     */
    public static function max(Version $v1, Version $v2): Version
    {
        return (self::compare($v1, $v2) >= 1) ? $v1 : $v2;
    }

    /**
     * Get the next (patch) version
     *
     * @param Version      $v1 Version 1
     * @param Version|null $v2 Version 2
     *
     * @return Version
     *
     * @throws Exception\Runtime
     */
    public static function next(Version $v1, ?Version $v2 = null): Version
    {
        if ($v2 === null) {
            $v = $v1;
        } else {
            $v = self::max($v1, $v2);
        }

        return new Version([$v->getMajor(), $v->getMinor(), $v->getPatch() + 1]);
    }

}
