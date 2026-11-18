<?php
/**
 * Class AssetDevTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Env;
use Core\Twig\AssetExtension;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class AssetDevTest
 *
 * {@see AssetExtension::asset()} in dev: the source file (not its .min one), its modification time in the address, so
 * that a changed script or stylesheet is fetched again (the browsers keep the assets a month). Without it, a page could
 * run with an older script (f.e. an old click handler on a new footer: `?lang=undefined`)
 *
 * @package Tests\UnitTests
 */
class AssetDevTest extends UnitTest
{

    /**
     * The source file, its modification time; a missing file left as is
     */
    #[Test]
    public function devAddress(): void
    {
        if (!Env::isDev()) {
            $this->markTestSkipped('Dev only: production versions the path with the release');
        }
        $asset = new AssetExtension();
        $public = dirname(__DIR__, 2) . '/public';

        $this->assertEquals('/assets/js/main.js?v=' . filemtime($public . '/assets/js/main.js'), $asset->asset('/assets/js/main.min.js'), 'The source file');
        $this->assertEquals('/assets/css/smileagile.css?v=' . filemtime($public . '/assets/css/smileagile.css'), $asset->asset('/assets/css/smileagile.min.css'));
        $this->assertEquals('/assets/js/does-not-exist.min.js', $asset->asset('/assets/js/does-not-exist.min.js'), 'Missing: as is');
        $this->assertEquals('http://example.com/a.js', $asset->asset('http://example.com/a.js'), 'Not a local file');
    }

}
