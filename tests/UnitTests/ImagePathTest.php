<?php
/**
 * Class ImagePathTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Env;
use Core\Exception\NotFound;
use Core\Image;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class ImagePathTest
 *
 * {@see Image}: a local image read from public/ only, whatever the path it's given: a `../` or an absolute path out of
 * it refused, even to a valid image (the tests' fixture)
 *
 * @package Tests\UnitTests
 */
class ImagePathTest extends UnitTest
{

    /** A valid image out of public/ */
    private const string FIXTURE = 'tests/fixtures/team-picture-1200x630.jpg';

    /**
     * The images of public/: read
     */
    #[Test]
    public function inPublic(): void
    {
        foreach ([Env::getDefaultOgImage('en-US'), Env::getDefaultOgImage('fr-FR'), '/assets/images/favicon-v2-512.png'] as $url) {
            $image = Image::factory($url);
            $this->assertTrue($image->isValid(), $url);
            $this->assertSame('image/png', $image->getMimeType(), $url);
        }
    }

    /**
     * The paths out of public/ (the sets' names without a slash: the coverage's file names): [path]
     *
     * @return array<string, array{string}>
     */
    public static function outOfPublic(): array
    {
        $root = dirname(__DIR__, 2);

        return [
            'the parent folder, an image' => ['/../' . self::FIXTURE],
            'the parent folder, a file'   => ['/../composer.json'],
            'up from a folder of public'  => ['/assets/../../' . self::FIXTURE],
            'an absolute path'            => [$root . '/' . self::FIXTURE],
            'a system file'               => ['/../../../../../../etc/hostname'],
        ];
    }

    /**
     * Out of public/: refused, as a missing file
     */
    #[Test]
    #[DataProvider('outOfPublic')]
    public function refused(string $url): void
    {
        $this->assertFileExists(dirname(__DIR__, 2) . '/' . self::FIXTURE, 'The fixture: a valid image');

        $this->expectException(NotFound::class);
        Image::factory($url);
    }

    /**
     * Out of public/, a team's sharing image falls back to the default one
     */
    #[Test]
    public function defaultInstead(): void
    {
        $image = Image::factoryOrDefault('/../' . self::FIXTURE, Env::getDefaultOgImage());

        $this->assertSame(Env::getDefaultOgImage(), $image->getUrl());
    }

}
