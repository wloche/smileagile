<?php
/**
 * Class Mapper
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use PDO;

/**
 * Class Mapper
 *
 * @package Core
 */
abstract class Mapper
{


    /**
     * Mapper constructor.
     *
     * @param PDO $db
     */
    public function __construct(protected readonly PDO $db)
    {
    }

}
