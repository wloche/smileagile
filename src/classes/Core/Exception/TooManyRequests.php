<?php

namespace Core\Exception;

/**
 * Over a limit (f.e. an account's daily creations, Users\Limits): retry later
 */
class TooManyRequests extends \Core\Exception
{
    protected $code = 429;
}
