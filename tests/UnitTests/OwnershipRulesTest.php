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
            ['will@me.fr'],
            ['wilfried@me.com'],
            ['wloche@icloud.uk.com'],
            ['wilfried.wl.loche@gmail.com'],
            ['wloche@gmail.fr'],
            ['wloche@hotmail.com'],
            ['wloche@hotmail.fr'],
            ['wloche@outlook.fr'],
            ['wloche@live.fr'],
            ['wloche@zoho.com'],
            ['wloche@yahoo.fr'],
            ['wloche@aol.fr'],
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
            ['wilfried.loche@adp.com'],
            ['wilfried.loche@bmwgroup.com'],
            ['wilfried.loche@expedia.com'],
            ['wloche@spoton.com'],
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
