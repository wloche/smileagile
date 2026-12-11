<?php
/**
 * Class Logger
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;

/**
 * Class Logger
 *
 * The app's log: a file a day, logs/app-YYYY-MM-DD.log, the last {@see DAYS} kept (the privacy policy's period); the
 * container's `logger` ({@see App}).
 *
 * @package Core
 */
class Logger
{

    /** Days kept (a file a day); the server's logs too (.platform/hooks/postdeploy/10_logrotate.sh) */
    public const int DAYS = 30;
    /** Its channel, in each line: `app.ERROR: …` */
    public const string CHANNEL = 'app';
    /** Its file, before the date Monolog adds ({@see file()}) */
    private const string FILE = 'logs/app.log';

    /**
     * The logger: from Info, a file a day
     *
     * @return \Monolog\Logger
     */
    public static function create(): \Monolog\Logger
    {
        return (new \Monolog\Logger(self::CHANNEL))
            ->pushHandler(new RotatingFileHandler(dirname(__DIR__, 3) . '/' . self::FILE, self::DAYS, Level::Info));
    }

    /**
     * The file of a day, as Monolog's RotatingFileHandler names it
     *
     * @param \DateTimeInterface|null $day Today by default
     *
     * @return string Its path
     */
    public static function file(?\DateTimeInterface $day = null): string
    {
        return dirname(__DIR__, 3) . '/' . str_replace('.log', '-' . ($day ?? new \DateTimeImmutable())->format('Y-m-d') . '.log', self::FILE);
    }

}
