<?php
/**
 * Trait AddsTools
 *
 * @package McpServer
 */

declare(strict_types=1);

namespace McpServer;

use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Builder;

/**
 * Trait AddsTools
 *
 * A tool added with its title in its annotations too: the MCP spec reads it on the tool (2025-06-18), older clients
 * and Anthropic's directory review in its annotations.
 *
 * @package McpServer
 */
trait AddsTools
{

    /**
     * @param Builder $builder
     * @param callable $handler
     * @param string $name 64 characters at most (the directory's limit)
     * @param string $title
     * @param string $description
     * @param ToolAnnotations $hints Its hints, without its title
     * @param array $inputSchema
     *
     * @return Builder
     */
    private static function addTool(Builder $builder, callable $handler, string $name, string $title, string $description, ToolAnnotations $hints, array $inputSchema): Builder
    {
        $annotations = new ToolAnnotations($title, $hints->readOnlyHint, $hints->destructiveHint, $hints->idempotentHint, $hints->openWorldHint);

        return $builder->addTool($handler, $name, $title, $description, $annotations, $inputSchema);
    }

}
