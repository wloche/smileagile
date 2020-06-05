<?php
/**
 * Class Changelog
 * @package Guest
 */
declare(strict_types=1);

namespace Guest;

use Core\Exception\Env as EnvException;
use SplFileInfo;
use Parsedown;

/**
 * Class Changelog
 * @package Guest
 */
class Changelog
{

    /** @var SplFileInfo */
    private $file;

    /**
     * Changelog constructor.
     * @param SplFileInfo $file
     * @throws EnvException
     */
    public function __construct(SplFileInfo $file)
    {
        if (!$file->isFile() || !$file->isReadable()) {
            $error = sprintf(_('The file "%s" is missing, hence cannot be parsed.'), $file->getFilename());
            throw new EnvException($error);
        }
        $this->file = $file;
    }

    /**
     * @return string
     */
    public function getHtml(): string
    {
        $parsedown = new Parsedown();
        return $parsedown->text(file_get_contents((string) $this->file));
    }

}