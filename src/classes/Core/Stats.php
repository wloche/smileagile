<?php
/**
 * Class Stats
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Stats
 *
 * @package Core
 */
class Stats
{

    /**
     * This user-land implementation follows the implementation quite strictly;
     * it does not attempt to improve the code or algorithm in any way. It will
     * raise a warning if you have fewer than 2 values in your array, just like
     * the extension does (although as an E_USER_WARNING, not E_WARNING).
     *
     * @param array $a
     * @param bool $sample [optional] Defaults to false
     * @return float|bool The standard deviation or false on error.
     *
     * @see https://www.php.net/manual/en/function.stats-standard-deviation.php#114473
     * @see stats_standard_deviation()
     */
    public static function standardDeviation(array $a, $sample = false)
    {
        $n = count($a);
        if ($n === 0) {
            throw new \OutOfBoundsException("The array has zero elements");
            return false;
        }
        if ($sample && $n === 1) {
            trigger_error("The array has only 1 element", E_USER_WARNING);
            return false;
        }
        $mean = array_sum($a) / $n;
        $carry = 0.0;
        foreach ($a as $val) {
            $d = ((double)$val) - $mean;
            $carry += $d * $d;
        };
        if ($sample) {
            --$n;
        }
        return sqrt($carry / $n);
    }

    /**
     * Get the regression of a series
     *
     * @see https://www.mathportal.org/calculators/statistics-calculator/correlation-and-regression-calculator.php
     *
     * @param array $a [x(n) => y(n), x(n+1) => y(n+1), ...]
     * @return array [(float) $a, (float) $b] y = a + b.x
     */
    public static function regression(array $a)
    {
        $n = (float) count($a);

        $x = array_keys($a);
        $y = array_values($a);

        $xy = array_map(static function ($x, $y) {return $x * $y;}, $x, $y);
        $x2 = array_map(static function ($x) {return $x * $x;}, $x);

        $d = $n * array_sum($x2) - array_sum($x) * array_sum($x);

        @$a = (array_sum($y) * array_sum($x2) - array_sum($x) * array_sum($xy)) / $d;
        @$b = ($n * array_sum($xy) - array_sum($x) * array_sum($y)) / $d;

        //var_dump($a, $reg);

        return ['a' => $a, 'b' => $b];
    }

}