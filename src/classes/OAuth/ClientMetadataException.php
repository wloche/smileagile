<?php
/**
 * Class ClientMetadataException
 *
 * @package OAuth
 */

declare(strict_types=1);

namespace OAuth;

/**
 * Class ClientMetadataException
 *
 * A client metadata document refused (ClientMetadata): invalid, or its fetch failed. Transient (unreachable, a server
 * error): the document kept meanwhile still serves; otherwise, the client is refused
 *
 * @package OAuth
 */
class ClientMetadataException extends \RuntimeException
{

    /**
     * @param string $message
     * @param bool $transient
     * @param \Throwable|null $previous
     */
    public function __construct(string $message, public readonly bool $transient = false, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

}
