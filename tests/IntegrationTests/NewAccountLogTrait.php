<?php
/**
 * Trait NewAccountLogTrait
 *
 * The administrators told about a new account (Users\NewAccountNotice), as the app logs it
 */
declare(strict_types=1);

namespace Tests\IntegrationTests;

/**
 * Trait NewAccountLogTrait
 *
 * The app logs each notice: "User #12: new account (awaiting, google), 1 of 1 administrators emailed". In dev, no SMTP
 * credentials: the emails fail at once, the notice is logged all the same. The tests read the log from its size before
 * the request.
 *
 * @package Tests\IntegrationTests
 */
trait NewAccountLogTrait
{

    /**
     * @return string The app's log
     */
    private static function logFile(): string
    {
        return dirname(__DIR__, 2) . '/logs/app2.log';
    }

    /**
     * @return int The log's size now, to read what comes next
     */
    private static function logSize(): int
    {
        clearstatcache();
        return is_file(self::logFile()) ? (int) filesize(self::logFile()) : 0;
    }

    /**
     * The new account notices of a user logged since a size of the log
     *
     * @param int $size {@see logSize()}
     * @param int|string $userId
     *
     * @return string[] Their "(kind, method[, ai-assistant][, surge])", f.e. "(awaiting, google)"
     */
    private static function newAccountNotices(int $size, int|string $userId): array
    {
        clearstatcache();
        $logged = (string) file_get_contents(self::logFile(), false, null, $size);
        preg_match_all('/User #' . (int) $userId . ': new account (\([^)]+\)), \d+ of \d+ administrators emailed/', $logged, $matches);

        return $matches[1];
    }

}
