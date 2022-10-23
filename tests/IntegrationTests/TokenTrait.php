<?php
/**
 * Trait TokenTrait
 *
 * Generic methods for Tokens
 */
namespace Tests\IntegrationTests;

use Core\Exception;

use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Exception\ClientException;
use Core\DatabaseEntity as DatabaseEntity;
use Tokens\Entity as TokensEntity;

/**
 * Trait TokenTrait
 *
 * Generic methods for Tokens
 *
 * @package Tests\IntegrationTests
 */
trait TokenTrait
{

    /**
     * @covers \Tokens\ApiController::createForTeam
     *
     * @param DatabaseEntity $entity
     * @return TokensEntity
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    private function createToken(DatabaseEntity $entity): TokensEntity
    {
        try {
            $response = $this->getHttp()->post(
                "/api/{$entity->getResourceId()}/{$entity->getId()}/token",
                [
                    'headers' => ['Content-Type' => 'application/json']
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot create a token: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_CREATED, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $token = new TokensEntity($json);
        } catch (Exception\Range|Exception\Runtime $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('token_id', $token);
        $this->assertIsInt($token->getId(), 'token_id is supposed to be an INT');

        $this->assertObjectHasAttribute('resource', $token);
        $this->assertEquals($entity->getResourceId(), $token->getResource());

        $this->assertObjectHasAttribute('resource_id', $token);
        $this->assertEquals($entity->getId(), $token->getResourceId());

        $this->assertObjectHasAttribute('jwt', $token);
        $this->assertNotEmpty($token->getJwt());

        return $token;
    }

    /**
     * @covers \Tokens\ApiController::getForTeam
     *
     * @param DatabaseEntity $entity
     * @return TokensEntity
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    private function getToken(DatabaseEntity $entity): TokensEntity
    {
        try {
            $response = $this->getHttp()->get(
                "/api/{$entity->getResourceId()}/{$entity->getId()}/token",
                [
                    'headers' => ['Content-Type' => 'application/json']
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot retrieve a token: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getBody(), 'Expected a response body');

        //--- Check the body is valid
        $json = @json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('Expected a valid JSON');
        }

        try {
            $token = new TokensEntity($json);
        } catch (Exception\Range|Exception\Runtime $e) {
            $this->fail('Not a valid JSON: ' . $e->getMessage());
        }

        $this->assertObjectHasAttribute('token_id', $token);
        $this->assertIsInt($token->getId(), 'token_id is supposed to be an INT');

        $this->assertObjectHasAttribute('resource', $token);
        $this->assertEquals($entity->getResourceId(), $token->getResource());

        $this->assertObjectHasAttribute('resource_id', $token);
        $this->assertEquals($entity->getId(), $token->getResourceId());

        $this->assertObjectHasAttribute('jwt', $token);
        $this->assertNotEmpty($token->getJwt());

        return $token;
    }

    /**
     * @covers \Tokens\ApiController::revokeForTeam
     *
     * @param DatabaseEntity $entity
     * @return void
     * @throws Exception\NotFound
     * @throws Exception\Range
     * @throws Exception\Runtime
     */
    private function deleteToken(DatabaseEntity $entity): void
    {
        try {
            $response = $this->getHttp()->delete(
                "/api/{$entity->getResourceId()}/{$entity->getId()}/token",
                [
                    'headers' => ['Content-Type' => 'application/json']
                ]
            );
        } catch (ClientException $e) {
            $this->fail('Cannot delete a token: ' . $e->getMessage());
        }

        //--- Basic
        $this->assertEquals(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody(), 'Expected an empty body');
    }

}