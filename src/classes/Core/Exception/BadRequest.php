<?php
/**
 * Class BadRequest
 *
 * @package Core\Exception
 */

declare(strict_types=1);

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