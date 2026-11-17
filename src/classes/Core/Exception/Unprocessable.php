<?php
/**
 * Class Unprocessable
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class Unprocessable
 *
 * @package Core\Exception
 */
class Unprocessable extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 422;
}