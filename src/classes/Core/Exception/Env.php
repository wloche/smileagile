<?php
/**
 * Class Env
 *
 * @package Core\Exception
 */

declare(strict_types=1);

namespace Core\Exception;

/**
 * Class Env
 *
 * @package Core\Exception
 */
class Env extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 500;
    /** @var string Message */
    protected $message = 'Environment error';
}