<?php

declare(strict_types=1);

namespace Core\Exception;

/**
 * Over a limit (f.e. an account's daily creations, Users\Limits): retry later
 */
class TooManyRequests extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 429;
}
