<?php
/**
 * Class Runtime
 *
 * @package Core\Exception
 */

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