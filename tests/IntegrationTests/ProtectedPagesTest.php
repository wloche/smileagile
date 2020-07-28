<?php
/**
 * Class ProtectedPagesTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Tests\Core\IntegrationTest;

/**
 * Class ProtectedPagesTest
 *
 * @package Tests\IntegrationTests
 */
class ProtectedPagesTest extends IntegrationTest
{

    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var \string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/teams', true],
        ['/views/teams/add', true],

        ['/views/organizations', true],

        ['/views/users', true],
    ];

}