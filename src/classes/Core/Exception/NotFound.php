<?php
/**
 * Class NotFound
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class NotFound
 *
 * @package Core\Exception
 */
class NotFound extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 404;
}