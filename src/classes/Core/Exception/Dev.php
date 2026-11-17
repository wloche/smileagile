<?php
/**
 * Class Dev
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class Dev
 *
 * @package Core\Exception
 */
class Dev extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 500;
    /** @var string Message */
    protected $message = 'Development error';
}