<?php
/**
 * Class Runtime
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class Runtime
 *
 * @package Core\Exception
 */
class Runtime extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 400;
    /** @var string Message */
    protected $message = 'Generic runtime error';
}