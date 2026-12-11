<?php
/**
 * Class TeamPictureTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\S3\S3Client;
use Core\Exception\Unprocessable;
use Core\Image;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Test;
use Teams\Entity as Team;
use Teams\Picture;
use Teams\Pictures\LocalStorage;
use Teams\Pictures\S3Storage;
use Teams\Pictures\Storages;
use Tests\Core\UnitTest;

/**
 * Class TeamPictureTest
 *
 * A team's picture (the vote page's sharing image): checked at upload (1200×630 at least, a larger one may be cropped
 * by the chats; JPEG or PNG, 5 MB at most; never resized), kept in S3 in production (its size in its name), in the local
 * folder otherwise; the pictures uploaded before S3 keep their address
 *
 * @package Tests\UnitTests
 */
class TeamPictureTest extends UnitTest
{
    /** @var string[] The files made by a test */
    private array $files = [];

    /**
     * Delete the files made by the test
     */
    #[After]
    public function deleteFiles(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        $this->files = [];
    }

    /**
     * An image file: made with GD, a copy of tests/fixtures' JPEG for a JPEG (the dev image's GD can't write one)
     *
     * @param int $width
     * @param int $height
     * @param string $type "png", "jpg" (1200×630 only) or "gif"
     *
     * @return string Its path
     */
    private function image(int $width, int $height, string $type = 'png'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'picture-test-');
        $this->files[] = $path;
        if ($type === 'jpg') {
            copy(dirname(__DIR__) . '/fixtures/team-picture-1200x630.jpg', $path);
            return $path;
        }

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 79, 70, 229));
        $type === 'gif' ? imagegif($image, $path) : imagepng($image, $path);

        return $path;
    }

    /**
     * @param string $pictureName
     *
     * @return Team
     */
    private function team(string $pictureName = ''): Team
    {
        return new Team(['team_id' => 12, 'uuid' => 'a1b2c3', 'name' => 'Team', 'picture_name' => $pictureName]);
    }

    #[Test]
    public function aPictureOfTheOpenGraphSizeIsAccepted(): void
    {
        $this->assertSame(['png', 'image/png', 1200, 630], Picture::check($this->image(1200, 630)));
        $this->assertSame(['jpg', 'image/jpeg', 1200, 630], Picture::check($this->image(1200, 630, 'jpg')));
        $this->assertFalse(Picture::mayBeCropped(1200, 630));
    }

    #[Test]
    public function aLargerPictureIsAcceptedTheChatsMayCropIt(): void
    {
        $this->assertSame(['png', 'image/png', 1600, 900], Picture::check($this->image(1600, 900)));
        $this->assertTrue(Picture::mayBeCropped(1600, 900));
        $this->assertTrue(Picture::mayBeCropped(1200, 700), 'Taller only');
    }

    #[Test]
    public function aSmallerPictureIsRefusedNotResized(): void
    {
        $this->expectException(Unprocessable::class);
        $this->expectExceptionMessageIs('The picture must be 1200×630 px at least, not 1000×500');

        Picture::check($this->image(1000, 500));
    }

    #[Test]
    public function aPictureTooShortIsRefused(): void
    {
        $this->expectException(Unprocessable::class);
        $this->expectExceptionMessageIsOrContains('not 1600×600');

        Picture::check($this->image(1600, 600));
    }

    #[Test]
    public function anotherTypeIsRefused(): void
    {
        $this->expectException(Unprocessable::class);
        $this->expectExceptionMessageIs('The picture must be a JPEG or a PNG');

        Picture::check($this->image(1200, 630, 'gif'));
    }

    #[Test]
    public function aHeavyFileIsRefused(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'picture-test-');
        $this->files[] = $path;
        file_put_contents($path, str_repeat('x', Picture::MAX_BYTES + 1));

        $this->expectException(Unprocessable::class);
        $this->expectExceptionMessageIs('The picture weighs more than 5 MB');

        Picture::check($path);
    }

    #[Test]
    public function theNewPicturesStayLocalOutsideProduction(): void
    {
        //--- Dev: no bucket, even with the property set
        putenv('TEAM_PICTURES_BUCKET=a-bucket');
        try {
            $this->assertNull(Storages::bucket());
            $this->assertInstanceOf(LocalStorage::class, Storages::forUpload());
            $this->assertNull(Storages::forName('media/teams/0123456789abcdef0123.jpg'), 'An S3 picture without a bucket: left alone');
            $this->assertInstanceOf(LocalStorage::class, Storages::forName('12_a1b2c3.jpg'));
        } finally {
            putenv('TEAM_PICTURES_BUCKET');
        }
    }

    #[Test]
    public function aPictureIsServedFromItsStorage(): void
    {
        $this->assertSame('/media/teams/0123456789abcdef-1200x630.jpg', $this->team('media/teams/0123456789abcdef-1200x630.jpg')->getPictureName(true), 'S3: behind CloudFront');
        $this->assertSame('/assets/images/teams/12_a1b2c3.jpg', $this->team('12_a1b2c3.jpg')->getPictureName(true), 'Uploaded before S3: as before');
    }

    #[Test]
    public function anS3PictureIsTheSharingImageWithoutAFile(): void
    {
        $image = Image::factory($this->team('media/teams/0123456789abcdef-1600x900.jpg'));

        $this->assertSame('/media/teams/0123456789abcdef-1600x900.jpg', $image->getUrl());
        $this->assertSame(1600, $image->getWidth(), 'Its size, from its name');
        $this->assertSame(900, $image->getHeight());
        $this->assertSame('image/jpeg', $image->getMimeType());

        $this->assertSame([1200, 630], Picture::sizeFromName('media/teams/0123456789abcdef.jpg'), 'No size in its name: the minimum');
    }

    #[Test]
    public function theLocalStorageKeepsANewNamePerPicture(): void
    {
        $directory = sys_get_temp_dir() . '/team-pictures-' . uniqid();
        $storage = new LocalStorage($directory);

        $first = $storage->put($this->image(1200, 630), $this->team(), 'png', 'image/png', 1200, 630);
        $this->files[] = "$directory/$first";
        $this->assertMatchesRegularExpression('/^12_[0-9a-f]{16}\.png$/', $first);
        $this->assertFileExists("$directory/$first");
        $this->assertLessThanOrEqual(48, strlen($first), 'team.picture_name');

        $second = $storage->put($this->image(1200, 630, 'jpg'), $this->team(), 'jpg', 'image/jpeg', 1200, 630);
        $this->files[] = "$directory/$second";
        $this->assertNotSame($first, $second, 'Another content, another name: no cache to invalidate');

        $storage->delete($first);
        $this->assertFileDoesNotExist("$directory/$first");
        $storage->delete($first);
        @rmdir($directory);
    }

    #[Test]
    public function theS3StorageWritesUnderItsPrefixCachedADay(): void
    {
        $commands = [];
        $mock = new MockHandler();
        $mock->append(function (CommandInterface $command) use (&$commands) {
            $commands[] = $command;

            return new Result([]);
        });
        $mock->append(function (CommandInterface $command) use (&$commands) {
            $commands[] = $command;

            return new Result([]);
        });
        $client = new S3Client(['region' => 'us-east-1', 'version' => '2006-03-01', 'handler' => $mock,
            'credentials' => ['key' => 'test', 'secret' => 'test']]);
        $storage = new S3Storage('a-bucket', $client);

        $name = $storage->put($this->image(1200, 630, 'jpg'), $this->team(), 'jpg', 'image/jpeg', 12000, 6300);
        $this->assertMatchesRegularExpression('#^media/teams/[0-9a-f]{16}-12000x6300\.jpg$#', $name, 'Its size in its name');
        $this->assertLessThanOrEqual(48, strlen($name), 'team.picture_name, even for a huge picture');
        $this->assertTrue(S3Storage::owns($name));

        $put = $commands[0];
        $this->assertSame('PutObject', $put->getName());
        $this->assertSame('a-bucket', $put['Bucket']);
        $this->assertSame($name, $put['Key']);
        $this->assertSame('image/jpeg', $put['ContentType']);
        $this->assertSame('public, max-age=86400, immutable', $put['CacheControl'], 'A removed picture gone from CloudFront within a day');

        $storage->delete($name);
        $this->assertSame('DeleteObject', $commands[1]->getName());
        $this->assertSame($name, $commands[1]['Key']);
    }

    /**
     * Storages::delete() never throws: the instance's credentials not fetched (the SDK's CredentialsException, not an
     * AwsException, S3Storage::delete() lets it through): a warning; no picture: nothing to do
     */
    #[Test]
    public function deletingNeverThrows(): void
    {
        $mock = new MockHandler();
        $mock->append(function (): never {
            throw new \Aws\Exception\CredentialsException('Error retrieving credentials from the instance profile metadata service');
        });
        $storage = new S3Storage('a-bucket', new S3Client(['region' => 'us-east-1', 'version' => '2006-03-01',
            'handler' => $mock, 'credentials' => ['key' => 'test', 'secret' => 'test']]));
        $name = S3Storage::PREFIX . '0123456789abcdef-1200x630.jpg';
        $warnings = [];
        set_error_handler(function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        }, E_USER_WARNING);
        try {
            Storages::delete(null, $storage);
            Storages::delete('', $storage);
            $this->assertSame([], $warnings, 'No picture: nothing to do');

            Storages::delete($name, $storage);
            $this->assertCount(1, $warnings);
            $this->assertStringContainsString("cannot delete $name", (string) reset($warnings));
            $this->assertStringContainsString('CredentialsException', (string) reset($warnings));
        } finally {
            restore_error_handler();
        }
    }

}
