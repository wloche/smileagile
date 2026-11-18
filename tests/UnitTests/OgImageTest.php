<?php
/**
 * Class OgImageTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Env;
use Core\Exception\NotFound;
use Core\Image;
use Core\Twig\AppExtension;
use PhpMyAdmin\Twig\Extensions\I18nExtension;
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

        return $twig->render('vote-og.html', ['page_title' => 'Sprint 12', 'og_image' => $ogImage] + self::seo());
    }

    #[Test]
    public function aTeamWithoutPictureGetsTheDefaultImage(): void
    {
        $image = Image::factoryOrDefault($this->team(''), Env::getDefaultOgImage());

        $this->assertSame(Env::getDefaultOgImage(), $image->getUrl());
        $this->assertSame('image/png', $image->getMimeType());
        $this->assertSame(1200, $image->getWidth());
        $this->assertSame(630, $image->getHeight());
    }

    #[Test]
    public function theDefaultImageIsInTheLanguage(): void
    {
        $this->assertSame('/assets/images/og-SmileAgile-v5-en.png', Env::getDefaultOgImage());
        $this->assertSame('/assets/images/og-SmileAgile-v5-en.png', Env::getDefaultOgImage('en-US'));
        $this->assertSame('/assets/images/og-SmileAgile-v5-fr.png', Env::getDefaultOgImage('fr-FR'));
        $this->assertSame('/assets/images/og-SmileAgile-v5-en.png', Env::getDefaultOgImage('de-DE'), 'A vote page language: English');
        foreach (['en', 'fr'] as $language) {
            $this->assertFileExists(dirname(__DIR__, 2) . '/public' . Env::getDefaultOgImage($language));
        }
    }

    #[Test]
    public function aTeamWhosePictureIsMissingGetsTheDefaultImage(): void
    {
        $image = Image::factoryOrDefault($this->team('does-not-exist.jpg'), Env::getDefaultOgImage());

        $this->assertSame(Env::getDefaultOgImage(), $image->getUrl());
    }

    #[Test]
    public function aTeamKeepsItsPicture(): void
    {
        $pictures = glob(dirname(__DIR__, 2) . '/public/assets/images/teams/*.{jpg,png}', GLOB_BRACE);
        if (!$pictures) {
            $this->markTestSkipped('No team picture in public/assets/images/teams');
        }
        $name = basename($pictures[0]);

        $image = Image::factoryOrDefault($this->team($name), Env::getDefaultOgImage());

        $this->assertSame('/assets/images/teams/' . $name, $image->getUrl());
    }

    #[Test]
    public function aMissingDefaultImageIsAnError(): void
    {
        $this->expectException(NotFound::class);

        Image::factoryOrDefault($this->team(''), '/assets/images/does-not-exist.png');
    }

    #[Test]
    public function allTheImageTagsAreAbsoluteUrls(): void
    {
        $html = $this->render(Image::factoryOrDefault($this->team(''), Env::getDefaultOgImage()));

        $url = 'https://www.smileagile.io' . Env::getDefaultOgImage();
        foreach (['og:image', 'og:image:url', 'og:image:secure_url'] as $property) {
            $this->assertStringContainsString('<meta property="' . $property . '" content="' . $url . '" />', $html);
        }
        $this->assertStringContainsString('<meta property="og:image:type" content="image/png" />', $html);
        $this->assertStringContainsString('<meta property="og:image:width" content="1200" />', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="630" />', $html);
        $this->assertStringNotContainsString('content=""', $html);
    }

    #[Test]
    public function noImageTagIsEmpty(): void
    {
        $html = $this->render(null);

        $this->assertStringNotContainsString('og:image', $html);
        $this->assertStringNotContainsString('content=""', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Sprint 12 | SmileAgile: team morale for Scrum Masters" />', $html);
    }

    #[Test]
    public function theDefaultImageOfTheSiteExists(): void
    {
        // The only place of its path is Env: a renamed or removed file has to fail here, not in the previews
        $image = Image::factory(Env::getDefaultOgImage());

        $this->assertTrue($image->isValid());
        $this->assertSame('image/png', $image->getMimeType());
    }

    #[Test]
    public function theLayoutUsesTheDefaultImageOfTheSite(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2) . '/src/templates'));
        $twig->addExtension(new AppExtension());
        $twig->addExtension(new I18nExtension());

        $html = $twig->render('layout-og.html', self::seo());

        $url = 'https://www.smileagile.io' . Env::getDefaultOgImage();
        foreach (['og:image', 'og:image:url', 'og:image:secure_url'] as $property) {
            $this->assertStringContainsString('<meta property="' . $property . '" content="' . $url . '" />', $html);
        }
        $this->assertStringContainsString('<meta property="og:image:width" content="1200" />', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="630" />', $html);
        $this->assertStringContainsString('<meta property="og:image:alt" content="Keep a pulse on your team&#039;s happiness." />', $html);
        $this->assertStringNotContainsString('content=""', $html);
    }

    /**
     * The page's values computed by layout.html (seo_*), used by the tags' templates
     *
     * @return array
     */
    private static function seo(): array
    {
        return [
            'seo_url'         => 'https://www.smileagile.io/views/surveys/abc/votes',
            'seo_title'       => 'Sprint 12 | SmileAgile: team morale for Scrum Masters',
            'seo_description' => 'Time to go voting!',
        ];
    }
}
