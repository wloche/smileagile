<?php
/**
 * Class UserTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Tests\Core\IntegrationTest;

/**
 * Class UserTest
 *
 * @uses CheckPagesAreAccessibleTrait::checkPageIsAccessible()
 *
 * @package Tests\IntegrationTests
 */
class UserTest extends IntegrationTest
{
    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var int User Id to be used for the tests */
    protected $_userId = 1;

    /** @var string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/users', true],        // Protected page
        ['/views/users', false, true], // Should pass with current user_id
    ];

}