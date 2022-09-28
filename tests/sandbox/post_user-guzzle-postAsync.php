<?php
/**
 * Debug sandbox: the User creation via Guzzle passes
 */

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;

include '../../vendor/autoload.php';


$client = new Client();
$headers = [
    'Content-Type' => 'application/json',
//    'Authorization' => 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJsb2NhbGhvc3QiLCJhdWQiOiJsb2NhbGhvc3QiLCJqdGkiOiI0NmZlYzAwMTAzYmU3OWQ5MzVkYzY3MzJmMzQwOTA1NTUxZTUiLCJpYXQiOjE2NTM1MzYyODgsImV4cCI6MTY1MzUzOTg4OCwidXNlci1pZCI6MX0.vFu9foAeNowBLGKozkpmtzwaVW75V-FWg5IB6fePWyw'
];

$json = [
    'email' => 'unittest@smileagile.io',
    'firstname' => 'f',
    'lastname' => 'l',
    'middlename' => 'm',
    'password' => 'un!++3$t',
    'password_confirm' => 'un!++3$t',
    'plan' => 'beta'
];

//$body = '{
//  "email": "unittest@smileagile.io",
//  "firstname": "f",
//  "lastname": "l",
//  "middlename": "m",
//  "password": "un!++3$t",
//  "password_confirm": "un!++3$t",
//  "plan": "beta"
//}';
//$request = new Request('POST', 'http://localhost/api/users', $headers, $body);
//$res = $client->sendAsync($request)->wait();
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
