<?php
/**
 * Class HealthControllerTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Health\Controller;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class HealthControllerTest
 *
 * /health must answer even when the database is down
 *
 * @package Tests\UnitTests
 */
class HealthControllerTest extends UnitTest
{

    /**
     * @param callable $read
     * @return bool|null
     */
    private function orNull(callable $read): ?bool
    {
        return (new \ReflectionMethod(Controller::class, '_orNull'))->invoke(null, $read);
    }

    #[Test]
    public function aReadableSettingIsReturned(): void
    {
        $this->assertTrue($this->orNull(static fn () => true));
        $this->assertFalse($this->orNull(static fn () => false));
    }

    #[Test]
    public function aSettingThatCannotBeReadIsUnknown(): void
    {
        $notFound = static function () {
            throw new \DI\NotFoundException("No entry or class found for 'db'");
        };
        $this->assertNull($this->orNull($notFound));
    }

    #[Test]
    public function anErrorIsUnknownToo(): void
    {
        $this->assertNull($this->orNull(static fn () => throw new \Error('Boom')));
    }

    #[Test]
    public function theServiceIsAvailableWhenTheDatabaseIsConnected(): void
    {
        $status = (new \ReflectionMethod(Controller::class, '_getStatusCode'))->invoke(null, ['success' => true]);

        $this->assertSame(200, $status);
    }

    #[Test]
    public function theServiceIsUnavailableWhenTheDatabaseIsNot(): void
    {
        $status = (new \ReflectionMethod(Controller::class, '_getStatusCode'))
            ->invoke(null, ['message' => '2002: Cannot connect to DataBase', 'success' => false]);

        $this->assertSame(503, $status);
    }
}
