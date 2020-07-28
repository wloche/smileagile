<?php
/**
 * Class OrganizationTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Tests\Core\IntegrationTest;

/**
 * Class OrganizationTest
 *
 * @uses CheckPagesAreAccessibleTrait::checkPageIsAccessible()
 *
 * @package Tests\IntegrationTests
 */
class OrganizationTest extends IntegrationTest
{
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/organizations'],
    ];

}