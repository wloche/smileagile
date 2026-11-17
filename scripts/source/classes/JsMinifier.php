<?php
/**
 * Class JsMinifier
 *
 * @package Scripts
 *
 * @see https://terser.org/docs/cli-usage/
 */

declare(strict_types=1);

namespace Scripts;

/**
 * Class JsMinifier
 *
 * The JavaScript minified locally by terser, its version pinned in the build image (Dockerfile-build): the code never
 * leaves the machine, a release depends on no online service
 *
 * @package Scripts
 */
class JsMinifier
{

    /**
     * Check terser is there
     *
     * @throws \RuntimeException
     */
    public static function check(): void
    {
        exec('terser --version 2>&1', $output, $res);
        if ($res !== 0) {
            throw new \RuntimeException('terser is missing (npm install -g terser, see Dockerfile-build)');
        }
    }

    /**
     * Minify the JS: compressed and mangled, the license comments kept
     *
     * @param \SplFileInfo $file
     *
     * @return MinimizeFileObject
     * @throws \RuntimeException
     */
    public static function minify(\SplFileInfo $file): MinimizeFileObject
    {
        $fm = $file->getPath() . DIRECTORY_SEPARATOR . (new MinimizeFileObject($file))->getMinified();
        exec('terser ' . escapeshellarg((string) $file->getRealPath()) . ' --compress --mangle --comments some --output ' . escapeshellarg($fm) . ' 2>&1', $output, $res);
        if ($res !== 0) {
            @unlink($fm);
            throw new \RuntimeException("Minify '{$file->getFilename()}' has failed: " . implode("\n", $output));
        }

        return new MinimizeFileObject(new \SplFileInfo($fm));
    }

}
