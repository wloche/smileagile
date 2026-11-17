<?php
/**
 * Class NotImplemented
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class Conflict
 *
 * @package Core\Exception
 */
class NotImplemented extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 501;
}