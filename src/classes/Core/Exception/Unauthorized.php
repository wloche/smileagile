<?php
/**
 * Class Unauthorized
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class Unauthorized
 *
 * @package Core\Exception
 */
class Unauthorized extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 401;
}