<?php
/**
 * Class LocalStorage
 *
 * @package Teams\Pictures
 */

declare(strict_types=1);

namespace Teams\Pictures;

use Core\Exception\Runtime;

/**
 * Class LocalStorage
 *
 * The teams' pictures in the local folder (`public/assets/images/teams`), served by Apache: dev, UAT, tests, and the pictures
 * uploaded before S3. A name is a file's name, f.e. `12_0f3a…c4.jpg`.
 *
 * @package Teams\Pictures
 */
class LocalStorage implements Storage
{
    /** @var string Its web path, from /public */
    public const WEB_PATH = '/assets/images/teams/';

    private string $directory;

    /**
     * @param string|null $directory The folder, `public/assets/images/teams` by default
     */
    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, ['public', 'assets', 'images', 'teams']);
    }

    /** @inheritDoc */
    public function put(string $path, \Teams\Entity $team, string $extension, string $mimeType, int $width, int $height): string
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new Runtime("'{$this->directory}' cannot be created");
        }

        $name = $team->getId() . '_' . Storages::hash($path, $team) . '.' . $extension;
        if (!copy($path, $this->directory . DIRECTORY_SEPARATOR . $name)) {
            throw new Runtime("Cannot keep the picture '$name'");
        }

        return $name;
    }

    /** @inheritDoc */
    public function delete(string $name): void
    {
        $file = $this->directory . DIRECTORY_SEPARATOR . basename($name);
        if (is_file($file) && !@unlink($file)) {
            trigger_error(__METHOD__ . "(): cannot delete $file", E_USER_WARNING);
        }
    }

}
