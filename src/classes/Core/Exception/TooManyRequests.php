<?php

declare(strict_types=1);

namespace Core\Exception;

/**
 * Over a limit (f.e. an account's daily creations, Users\Limits): retry later; with its seconds, the answer's Retry-After
 */
class TooManyRequests extends \Core\Exception
{
    /** @var int Status Code */
    protected $code = 429;

    /** The seconds before a retry, 0 when not said */
    private int $retryAfter = 0;

    /**
     * @param int $seconds
     *
     * @return $this
     */
    public function setRetryAfter(int $seconds): self
    {
        $this->retryAfter = $seconds;
        return $this;
    }

    /**
     * @return int
     */
    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }
}
