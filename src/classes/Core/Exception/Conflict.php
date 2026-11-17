<?php
/**
 * Class Conflict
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
class Conflict extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 409;
}