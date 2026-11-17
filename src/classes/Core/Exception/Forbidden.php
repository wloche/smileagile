<?php
/**
 * Class Forbidden
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class Forbidden
 *
 * @package Core\Exception
 */
class Forbidden extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 403;
}