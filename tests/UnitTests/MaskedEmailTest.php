<?php
/**
 * Class MaskedEmailTest
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;
use Users\Entity;

/**
 * An email masked (Users\Entity::getMaskedEmail()), on the account workflow page: its first letter and its domain
 *
 * @package Tests\UnitTests
 */
final class MaskedEmailTest extends UnitTest
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function emails(): array
    {
        return [
            'an email'          => ['jane.doe@example.com', 'j***@example.com'],
            'one letter'        => ['j@example.com', 'j***@example.com'],
            'accented'          => ['élodie@example.fr', 'é***@example.fr'],
            'the last @'        => ['"a@b"@example.com', '"***@example.com'],
            'no @'              => ['not-an-email', '***'],
            'nothing before @'  => ['@example.com', '***'],
        ];
    }

    #[Test]
    #[DataProvider('emails')]
    public function masked(string $email, string $expected): void
    {
        $this->assertSame($expected, (new Entity(['email' => $email, 'firstname' => 'Jane', 'lastname' => 'Doe']))->getMaskedEmail());
    }
}
