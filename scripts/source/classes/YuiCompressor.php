<?php


namespace Scripts;


class YuiCompressor
{

    private const VERSION = '2.4.8';

    public static function check()
    {
        exec('java --version', $output, $res);
        if (0 !== $res) {
            throw new \RuntimeException('java is missing');
        }

        if (!file_exists(realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . self::getYui()))) {
            throw new \RuntimeException(self::getYui() . ' is missing');
        }
    }

    private static function getYui()
    {
        return 'yuicompressor-' . self::VERSION . '.jar';
    }

}