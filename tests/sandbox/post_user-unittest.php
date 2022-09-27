<?php
/**
 * Debug sandbox: the User creation via IntegrationTests FAILS
 */

use Tests\IntegrationTests\UserTest as UserTestAlias;

include '../../vendor/autoload.php';

try {
    $userTest = new UserTestAlias();
    $userTest->createUser();
} catch (Exception $e) {
    echo "!!! Failed: " . $e->getMessage();
}
