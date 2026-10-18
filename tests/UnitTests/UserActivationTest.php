<?php
/**
 * Class UserActivationTest
 *
 * @package Tests\UnitTests
 */

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;
use Users\Activation;

/**
 * Class UserActivationTest
 *
 * A Google Workspace account, activated at once: the ID token's hosted domain (`hd`) is the email's domain, not a
 * public one
 *
 * @package Tests\UnitTests
 */
class UserActivationTest extends UnitTest
{

    /**
     * @return array [claims, email, a Workspace account]
     */
    public static function accountsProvider(): array
    {
        return [
            'Workspace'                    => [['hd' => 'acme.example'], 'jane@acme.example', true],
            'Workspace, case'              => [['hd' => 'Acme.Example'], 'Jane@ACME.example', true],
            'Consumer account, no hd'      => [[], 'jane@acme.example', false],
            'Empty hd'                     => [['hd' => ''], 'jane@acme.example', false],
            'Not a string'                 => [['hd' => ['acme.example']], 'jane@acme.example', false],
            'Another domain'               => [['hd' => 'acme.example'], 'jane@other.example', false],
            'A subdomain'                  => [['hd' => 'acme.example'], 'jane@eu.acme.example', false],
            'A public domain'              => [['hd' => 'gmail.com'], 'jane@gmail.com', false],
            'No email domain'              => [['hd' => 'acme.example'], 'jane', false],
        ];
    }

    /**
     * @param array $claims
     * @param string $email
     * @param bool $expected
     */
    #[Test]
    #[DataProvider('accountsProvider')]
    public function isWorkspaceAccount(array $claims, string $email, bool $expected): void
    {
        $this->assertSame($expected, Activation::isWorkspaceAccount($claims, $email));
    }

}
