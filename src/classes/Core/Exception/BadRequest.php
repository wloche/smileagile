<?php
/**
 * Class BadRequest
 *
 * @package Core\Exception
 */

namespace Core\Exception;

/**
 * Class BadRequest
 *
 * @package Core\Exception
 */
class BadRequest extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 400;
    /** @var string Message */
    protected $message = 'Bad Request error';
}