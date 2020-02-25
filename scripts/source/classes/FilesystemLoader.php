<?php
/**
 * Class FilesystemLoader
 * @package Scripts
 */

namespace Scripts;

use Twig\Source;

/**
 * Class FilesystemLoader
 * @package Scripts
 */
class FilesystemLoader extends \Twig\Loader\FilesystemLoader
{
    /** @inheritDoc */
    public function getSourceContext($name): Source
    {
        if (null === ($path = $this->findTemplate($name)) || false === $path) {
            return new Source('', $name, '');
        }

        $content = file_get_contents($path);
        $content = str_replace('current_url', 'currentLocale', $content);

        return new Source($content, $name, $path);
    }
}