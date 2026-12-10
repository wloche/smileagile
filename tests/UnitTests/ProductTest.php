<?php
/**
 * Class ProductTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use Core\Product;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class ProductTest
 *
 * The product's sentence (Core\Product::SUMMARY), shared by the machines' texts: the AI agents' index, the MCP
 * server's instructions, the REST API's description, each opening with it
 *
 * @package Tests\UnitTests
 */
class ProductTest extends UnitTest
{

    /**
     * Each text opens with the sentence
     */
    #[Test]
    public function shared(): void
    {
        $this->assertStringStartsWith(Product::SUMMARY . "\n", \McpServer\Controller::INSTRUCTIONS, "The MCP server's instructions");
        $this->assertStringStartsWith(Product::SUMMARY . "\n", \ApiDocs\Spec::build(false)->toArray()['info']['description'], "The REST API's description");
        $this->assertStringStartsWith('> ' . Product::SUMMARY . ' ', explode("\n", (new \Guest\LlmsTxt('https://www.smileagile.io'))->toMarkdown())[2], "The AI agents' index: its summary");
    }

}
