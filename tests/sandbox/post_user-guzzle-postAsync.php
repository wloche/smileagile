<?php
/**
 * Debug sandbox: the User creation via Guzzle passes
 */

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;

include '../../vendor/autoload.php';

$client = new Client();
$headers = [ 'Content-Type' => 'application/json' ];

$json = [
    'email' => 'unittest@smileagile.io',
    'firstname' => 'f',
    'lastname' => 'l',
    'middlename' => 'm',
    'password' => 'un!++3$t',
    'password_confirm' => 'un!++3$t',
    'plan' => 'beta'
];

$res = $client->postAsync(
    'http://localhost/api/users',
    [
        'headers' => $headers, 'json' => $json
    ]
)->wait();
echo $res->getBody();

$json = json_decode($res->getBody(), true);
var_dump($json);

try {
    $user = new \Users\Entity($json);
} catch (\Core\Exception\Range $e) {
    die("ERROR: " . $e->getMessage());
}
var_dump($user->toArray());

try {
    var_dump('checkPassword: ' . $user->checkPassword('un!++3$t'));
} catch (\Core\Exception $e) {
    die("ERROR: " . $e->getMessage());
}
