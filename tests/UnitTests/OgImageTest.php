<?php
/**
 * Class OgImageTest
 *
 * @package Tests\UnitTests
 */

namespace Tests\UnitTests;

use Core\Exception\NotFound;
use Core\Image;
use Core\Twig\I18nExtension;
use PHPUnit\Framework\Attributes\Test;
use Teams\Entity as Team;
use Tests\Core\UnitTest;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/**
 * Class OgImageTest
 *
 * The Open Graph image of the votes page: the picture of the team, or the default one of the site, always an absolute URL
 *
 * @package Tests\UnitTests
 */
class OgImageTest extends UnitTest
{
    private const DEFAULT_IMAGE = '/images/og-SmileAgile-en-v4.png';

    /**
     * @param string $pictureName
     * @return Team
     */
    private function team(string $pictureName): Team
    {
        return new Team(['name' => 'Team', 'picture_name' => $pictureName]);
    }

    /**
     * @param Image|null $ogImage
     * @return string The `<meta>` tags of vote-og.html
     */
    private function render(?Image $ogImage): string
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2) . '/src/templates'));
        $twig->addExtension(new I18nExtension());
        $twig->addFunction(new TwigFunction('current_url', static fn () => '/views/surveys/abc/votes'));

        return $twig->render('vote-og.html', ['page_title' => 'Sprint 12', 'og_image' => $ogImage]);
    }

    #[Test]
    public function aTeamWithoutPictureGetsTheDefaultImage(): void
    {
        $image = Image::factoryOrDefault($this->team(''), self::DEFAULT_IMAGE);

        $this->assertSame(self::DEFAULT_IMAGE, $image->getUrl());
        $this->assertSame('image/png', $image->getMimeType());
        $this->assertSame(1200, $image->getWidth());
        $this->assertSame(1200, $image->getHeight());
    }

    #[Test]
    public function aTeamWhosePictureIsMissingGetsTheDefaultImage(): void
    {
        $image = Image::factoryOrDefault($this->team('does-not-exist.jpg'), self::DEFAULT_IMAGE);

        $this->assertSame(self::DEFAULT_IMAGE, $image->getUrl());
    }

    #[Test]
    public function aTeamKeepsItsPicture(): void
    {
        $pictures = glob(dirname(__DIR__, 2) . '/public/images/teams/*.{jpg,png}', GLOB_BRACE);
        if (!$pictures) {
            $this->markTestSkipped('No team picture in public/images/teams');
        }
        $name = basename($pictures[0]);

        $image = Image::factoryOrDefault($this->team($name), self::DEFAULT_IMAGE);

        $this->assertSame('/images/teams/' . $name, $image->getUrl());
    }

    #[Test]
    public function aMissingDefaultImageIsAnError(): void
    {
        $this->expectException(NotFound::class);

        Image::factoryOrDefault($this->team(''), '/images/does-not-exist.png');
    }

    #[Test]
    public function allTheImageTagsAreAbsoluteUrls(): void
    {
        $html = $this->render(Image::factoryOrDefault($this->team(''), self::DEFAULT_IMAGE));

        $url = 'https://www.smileagile.io' . self::DEFAULT_IMAGE;
        foreach (['og:image', 'og:image:url', 'og:image:secure_url'] as $property) {
            $this->assertStringContainsString('<meta property="' . $property . '" content="' . $url . '" />', $html);
        }
        $this->assertStringContainsString('<meta property="og:image:type" content="image/png" />', $html);
        $this->assertStringContainsString('<meta property="og:image:width" content="1200" />', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="1200" />', $html);
        $this->assertStringNotContainsString('content=""', $html);
    }

    #[Test]
    public function noImageTagIsEmpty(): void
    {
        $html = $this->render(null);

        $this->assertStringNotContainsString('og:image', $html);
        $this->assertStringNotContainsString('content=""', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Sprint 12" />', $html);
    }
}
