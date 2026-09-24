<?php
/**
 * Class SortedFileIterator
 *
 * @see https://stackoverflow.com/questions/2930405/sort-directory-listing-using-recursivedirectoryiterator
 *
 * @package Scripts
 */

declare(strict_types=1);

namespace Scripts;

use SplHeap;
use Iterator;

/**
 * Class SortedFileIterator
 *
 * @see https://stackoverflow.com/questions/2930405/sort-directory-listing-using-recursivedirectoryiterator
 *
 * @package Scripts
 */
class SortedFileIterator extends SplHeap
{

    /**
     * SortedIterator constructor
     *
     * @param Iterator $iterator
     */
    public function __construct(Iterator $iterator)
    {
        foreach ($iterator as $item) {
            if (!($item instanceof \SplFileInfo)) {
                throw new \RuntimeException('At least an item is not a SplFileInfo');
            }
            $this->insert($item);
        }
    }

    /**
     * Compare the paths
     *
     * @param mixed $value1
     * @param mixed $value2
     * @return int Positive number if $a >= $b
     */
    public function compare(mixed $value1, mixed $value2): int
    {
        /* @var $value1 \SplFileInfo */
        /* @var $value2 \SplFileInfo */
        if (!($value1 instanceof \SplFileInfo) || !($value2 instanceof \SplFileInfo)) {
            throw new \RuntimeException('At least an item is not a SplFileInfo');
        }
        return strcmp($value1->getRealpath(), $value2->getRealpath());
    }
}
