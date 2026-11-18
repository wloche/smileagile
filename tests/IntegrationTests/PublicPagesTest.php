<?php
/**
 * Class PublicPagesTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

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

    /** @var string[][] Accessible Pages: read by CheckPagesAreAccessibleTrait (reflection) */
    protected const ACCESSIBLE_PAGES_PROVIDER = [
        ['/views/guest/documentation'],
        ['/views/guest/documentation/ScrumMaster-StepByStep'],
        ['/views/guest/documentation/MCP-StepByStep'],
        ['/views/guest/documentation/Skills-StepByStep'],
        ['/views/guest/faq'],
        ['/views/guest/privacy'],
        ['/views/guest/terms'],
        ['/views/guest/changelog'],
        ['/views/guest/pricing'],
        ['/views/guest/about'],
        ['/views/guest/contact'],

        ['/views/users/signup'],
        ['/views/users/auth'],
        ['/views/users/forgotten-password'],
    ];

}