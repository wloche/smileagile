<?php
/**
 * Class AugmentProperties
 *
 * @package ApiDocs
 */

declare(strict_types=1);

namespace ApiDocs;

use OpenApi\Annotations as OA;

/**
 * Class AugmentProperties
 *
 * swagger-php's, without the class's docblock as its first property's description: the descriptions are the
 * attributes' only (the docblocks are internal)
 *
 * @package ApiDocs
 */
class AugmentProperties extends \OpenApi\Processors\AugmentProperties
{

    /** @inheritDoc */
    public function isDocblockRoot(OA\AbstractAnnotation $annotation): bool
    {
        return false;
    }

}
