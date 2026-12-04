<?php
/**
 * Class OwnershipRulesTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Ownership\Rules;
use Core\Exception\Runtime;
use Tests\Core\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class OwnershipRulesTest
 *
 * @package Tests\UnitTests
 */
class OwnershipRulesTest extends UnitTest
{

    /**
     * Restricted emails
     *
     * @return array
     */
    public static function restrictedEmailsProvider(): array
    {
        return [
            ['jane@me.fr'],
            ['jane@me.com'],
            ['jane@icloud.uk.com'],
            ['jane.doe@gmail.com'],
            ['jane@gmail.fr'],
            ['jane@hotmail.com'],
            ['jane@hotmail.fr'],
            ['jane@outlook.fr'],
            ['jane@live.fr'],
            ['jane@zoho.com'],
            ['jane@yahoo.fr'],
            ['jane@aol.fr'],
        ];
    }

    /**
     * Test restricted emails
     *
     * @param string $email Tested email
     *
     * @throws Runtime
     */
    #[Test]
    #[DataProvider('restrictedEmailsProvider')]
    public function validVersionFromString(string $email): void
    {
        $this->assertTrue(Rules::isRestrictedDomainNames($email));
    }

    /**
     * Unrestricted emails
     *
     * @return array
     */
    public static function unrestrictedEmailsProvider(): array
    {
        return [
            ['jane.doe@acme.example'],
            ['jane.doe@home.example'],              // "me." but not right after the "@"
            ['jane.doe@notgmail.example'],
            ['jane.doe@outlook-partner.example'],
            [''],
        ];
    }

    /**
     * Test unrestricted emails
     *
     * @param string $email Tested email
     */
    #[Test]
    #[DataProvider('unrestrictedEmailsProvider')]
    public function invalidVersionFromString(string $email): void
    {
        $this->assertFalse(Rules::isRestrictedDomainNames($email));
    }

    /**
     * Test Rules::getRestrictedDomainNames()
     */
    #[Test]
    public function getRestrictedDomainNames(): void
    {
        $this->assertIsArray(Rules::getRestrictedDomainNames());
    }

}
