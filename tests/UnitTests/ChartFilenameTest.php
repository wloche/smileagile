<?php
/**
 * Class ChartFilenameTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Charts\ViewsController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class ChartFilenameTest
 *
 * A chart's Content-Disposition: its file name cleaned, never the request's raw text
 *
 * @package Tests\UnitTests
 */
class ChartFilenameTest extends UnitTest
{
    /**
     * @return array<string, array{0: string|null, 1: string, 2: string}> The name asked for, the image's type, the header
     */
    public static function names(): array
    {
        return [
            'As it is'                  => ['just-be-happy.png', 'image/png', 'inline; filename="just-be-happy.png"'],
            'The image\'s extension'    => ['morale.png', 'image/svg+xml', 'inline; filename="morale.svg"'],
            'An extension added'        => ['Sprint_1.2', 'image/png', 'inline; filename="Sprint_1.2.png"'],
            'The spaces as "-"'         => ['  My   team morale.svg ', 'image/svg+xml', 'inline; filename="My-team-morale.svg"'],
            'A quote: no parameter'     => ['a";x=y.png', 'image/png', 'inline; filename="axy.png"'],
            'A line break'              => ["a\r\nSet-Cookie: x=y.png", 'image/png', 'inline; filename="a-Set-Cookie-xy.png"'],
            'No path'                   => ['../../etc/passwd', 'image/png', 'inline; filename="etcpasswd.png"'],
            'Zero, a name'              => ['0', 'image/png', 'inline; filename="0.png"'],
            'Nothing left: the default' => ['";\\', 'image/png', 'inline; filename="happiness.png"'],
            'None: the default'         => [null, 'image/svg+xml', 'inline; filename="happiness.svg"'],
            'Not UTF-8: the default'    => ["\xff\xfe.png", 'image/png', 'inline; filename="happiness.png"'],
            'Accents: filename*'        => ['Chimère morale', 'image/png', "inline; filename=\"Chim_re-morale.png\"; filename*=UTF-8''Chim%C3%A8re-morale.png"],
            'No ASCII: filename* only'  => ['Химера', 'image/png', "inline; filename=\"chart.png\"; filename*=UTF-8''%D0%A5%D0%B8%D0%BC%D0%B5%D1%80%D0%B0.png"],
        ];
    }

    #[Test]
    #[DataProvider('names')]
    public function theFilenameIsCleaned(?string $filename, string $contentType, string $expected): void
    {
        $this->assertSame($expected, ViewsController::contentDisposition($filename, $contentType));
    }

    #[Test]
    public function aLongNameIsCapped(): void
    {
        $header = ViewsController::contentDisposition(str_repeat('é', 300), 'image/png');

        preg_match("/filename\\*=UTF-8''(.+)$/", $header, $matches);
        $this->assertSame(ViewsController::MAX_FILENAME, mb_strlen(rawurldecode($matches[1])), 'Its extension included');
    }
}
