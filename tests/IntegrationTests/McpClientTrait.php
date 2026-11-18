<?php
/**
 * Trait McpClientTrait
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use GuzzleHttp\Client;

/**
 * Trait McpClientTrait
 *
 * Calls the MCP server (/mcp) with a personal access token, without the login cookie: initialize, then the tools.
 *
 * @package Tests\IntegrationTests
 */
trait McpClientTrait
{

    /** @var string MCP protocol version of the tests */
    private static string $mcpProtocolVersion = '2025-11-25';

    /**
     * Create a personal access token for the current user (via the API)
     *
     * @param string $name
     * @param string $scope read (default) or write
     *
     * @return array The created token, with its value (`token`)
     */
    private function createAccessToken(string $name, string $scope = 'read'): array
    {
        $response = $this->getHttp()->post('/api/users/current/tokens', ['json' => ['name' => $name, 'scope' => $scope]]);
        $this->assertEquals(201, $response->getStatusCode());

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * Revoke a personal access token of the current user
     *
     * @param array $token
     */
    private function revokeAccessToken(array $token): void
    {
        $this->getHttp()->delete('/api/users/current/tokens/' . $token['api_token_id']);
    }

    /**
     * Open an MCP session: initialize, then notifications/initialized
     *
     * @param string $token Personal access token
     *
     * @return string Session ID
     */
    private function mcpSession(string $token): string
    {
        $response = $this->mcpPost($token, [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
            'params'  => [
                'protocolVersion' => self::$mcpProtocolVersion,
                'capabilities'    => new \stdClass(),
                'clientInfo'      => ['name' => static::class, 'version' => '0'],
            ],
        ]);
        $this->assertEquals(200, $response->getStatusCode());
        $sessionId = $response->getHeaderLine('Mcp-Session-Id');
        $this->assertNotEmpty($sessionId);

        $this->mcpPost($token, ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], $sessionId);

        return $sessionId;
    }

    /**
     * A JSON-RPC request in a session
     *
     * @param string $token
     * @param string $sessionId
     * @param string $method f.e. tools/list
     * @param array $params
     *
     * @return array The JSON-RPC response
     */
    private function mcpRequest(string $token, string $sessionId, string $method, array $params = []): array
    {
        $response = $this->mcpPost($token, [
            'jsonrpc' => '2.0', 'id' => 2, 'method' => $method, 'params' => $params ?: new \stdClass(),
        ], $sessionId);
        $this->assertEquals(200, $response->getStatusCode());

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * Call a tool
     *
     * @param string $token
     * @param string $sessionId
     * @param string $tool
     * @param array $arguments
     *
     * @return array{isError: bool, data: mixed, text: string} data: the decoded JSON text, null for an error
     */
    private function callTool(string $token, string $sessionId, string $tool, array $arguments = []): array
    {
        $response = $this->mcpRequest($token, $sessionId, 'tools/call', [
            'name' => $tool, 'arguments' => $arguments ?: new \stdClass(),
        ]);
        $this->assertArrayHasKey('result', $response, "$tool: " . json_encode($response));

        $text = $response['result']['content'][0]['text'] ?? '';
        $isError = (bool) $response['result']['isError'];

        return ['isError' => $isError, 'data' => $isError ? null : json_decode($text, true), 'text' => $text];
    }

    /**
     * POST /mcp, without the login cookie
     *
     * @param string $token
     * @param array $message
     * @param string|null $sessionId
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private function mcpPost(string $token, array $message, ?string $sessionId = null): \Psr\Http\Message\ResponseInterface
    {
        $headers = [
            'Accept'        => 'application/json, text/event-stream',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $token,
        ];
        if ($sessionId !== null) {
            $headers['Mcp-Session-Id'] = $sessionId;
            $headers['Mcp-Protocol-Version'] = self::$mcpProtocolVersion;
        }

        $client = new Client(['base_uri' => 'http://localhost/', 'http_errors' => false, 'allow_redirects' => false]);

        return $client->post('/mcp', ['headers' => $headers, 'body' => json_encode($message)]);
    }

}
