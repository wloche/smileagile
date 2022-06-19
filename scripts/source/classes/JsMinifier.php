<?php
/**
 * Class JsMinifier
 *
 * @package Scripts
 *
 * @see https://javascript-minifier.com/
 * @see https://www.toptal.com/developers/javascript-minifier/php
 */

namespace Scripts;

/**
 * Class JsMinifier
 *
 * @package Scripts
 */
class JsMinifier
{

    /** @var string URL */
    private const URL = 'https://www.toptal.com/developers/javascript-minifier/api/raw';

    /**
     * Minifiy the JS
     *
     * @param \SplFileInfo $file
     *
     * @return MinimizeFileObject
     * @throws \RuntimeExceptionthe
     */
    public static function minify(\SplFileInfo $file): MinimizeFileObject
    {
        $js = file_get_contents($file);

        // init the request, set various options, and send it
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => self::URL,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_HTTPHEADER => ["Content-Type: application/x-www-form-urlencoded"],
            CURLOPT_POSTFIELDS => http_build_query([ "input" => $js ])
        ]);

        $minified = curl_exec($ch);
        if ($minified === false || curl_error($ch)) {
            throw new \RuntimeException('Curl error: ' . curl_error($ch));
        }

        $info = curl_getinfo($ch);
        if ($info['http_code'] === 308) {
            throw new \RuntimeException('Curl error: New API URL ' . $info['redirect_url']);
        } elseif ($info['http_code'] !== 200) {
            throw new \RuntimeException('Curl error: Status ' . $info['http_code']);
        }
        // finally, close the request
        curl_close($ch);

//        $json = @json_decode($minified);
//
//        echo $minified;
//
//        if ($json !== null) {
//            throw new \RuntimeException('Curl error: ' . ($json['alert'] ?? ' unknown'));
//        }

        $fm = $file->getPath() . DIRECTORY_SEPARATOR . (new MinimizeFileObject($file))->getMinified();
        file_put_contents($fm, $minified);

        return new MinimizeFileObject(new \SplFileInfo($fm));
    }

}
