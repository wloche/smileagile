<?php
/**
 * Class SpecBuilder
 *
 * @package ApiDocs
 */

declare(strict_types=1);

namespace ApiDocs;

use OpenApi\Augmenter\Docblocks;
use OpenApi\Builder;

/**
 * Class SpecBuilder
 *
 * swagger-php's builder, without the docblocks' summaries and descriptions: the descriptions are the attributes' only
 * (the docblocks are internal)
 *
 * @package ApiDocs
 */
final class SpecBuilder extends Builder
{

    /** @inheritDoc */
    protected function getDefaultAugmenters(): array
    {
        return array_values(array_filter(
            parent::getDefaultAugmenters(),
            static fn (object $augmenter): bool => !$augmenter instanceof Docblocks
        ));
    }

}
