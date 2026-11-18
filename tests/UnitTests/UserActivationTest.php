<?php
/**
 * Class UserActivationTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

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

    /**
     * @return array [back URI, from an AI assistant's connection]
     */
    public static function backUrisProvider(): array
    {
        return [
            'The OAuth authorization'     => ['/oauth/authorize?response_type=code&client_id=abc', true],
            'Without its query'           => ['/oauth/authorize', true],
            'None'                        => [null, false],
            'My teams'                    => ['/views/teams', false],
            'Another OAuth endpoint'      => ['/oauth/token', false],
            'A longer path'               => ['/oauth/authorize/more', false],
            'In the query only'           => ['/views/teams?next=/oauth/authorize', false],
        ];
    }

    /**
     * @param string|null $backUri
     * @param bool $expected
     */
    #[Test]
    #[DataProvider('backUrisProvider')]
    public function isAiAssistantSignUp(?string $backUri, bool $expected): void
    {
        $this->assertSame($expected, Activation::isAiAssistantSignUp($backUri));
    }

}
