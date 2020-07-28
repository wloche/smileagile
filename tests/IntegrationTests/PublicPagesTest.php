<?php
/**
 * Class PublicPagesTest
 *
 * @package Tests\IntegrationTests
 */

namespace Tests\IntegrationTests;

use Core\Env;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Tests\Core\IntegrationTest;

/**
 * Class PublicPagesTest
 *
 * @package Tests\IntegrationTests
 */
class PublicPagesTest extends IntegrationTest
{

    /** Generic Check Pages Are Accessible test */
    use CheckPagesAreAccessibleTrait;

    /** @var \string[][] Accessible Pages */
    private const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/guest/documentation'],
        ['/views/guest/documentation/ScrumMaster-StepByStep'],
        ['/views/guest/changelog'],
        ['/views/guest/pricing'],
        ['/views/guest/about'],
        ['/views/guest/contact'],
        ['/views/guest/bugs'],

        ['/views/users/signup'],
        ['/views/users/auth', true],
        ['/views/users/forgotten-password'],
    ];

}