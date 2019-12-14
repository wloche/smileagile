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
     * @param \SplFileInfo $b
     * @param \SplFileInfo $a
     * @return int Positive number if $a >= $b
     */
    public function compare(\SplFileInfo $b, \SplFileInfo $a): int
    {
        return strcmp($a->getRealpath(), $b->getRealpath());
    }
}
