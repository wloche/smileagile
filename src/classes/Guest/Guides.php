<?php
/**
 * Class Guides
 *
 * @package Guest
 */

declare(strict_types=1);

namespace Guest;

use League\HTMLToMarkdown\HtmlConverter;
use Slim\Views\Twig;

/**
 * Class Guides
 *
 * The documentation's guides for the machines, one list: the MCP server's resources (McpServer\Resources), the
 * documentation in full (/llms-full.txt). Each page in Markdown: its content rendered by Twig, its navigation (the
 * documentation's bar, the table of contents, the jump links) left out, its icons by their name, its addresses
 * absolute. A new guide gets its entry here (and its link in /llms.txt: Guest\LlmsTxt)
 *
 * @package Guest
 */
final class Guides
{

    /**
     * @var array<string, array{template: string, path: string, title: string, description: string}> The guides, by
     * name (the MCP resource's: smileagile://docs/{name}), in the documentation's order
     */
    public const array PAGES = [
        'documentation' => [
            'template'    => 'guest.documentation.html',
            'path'        => '/views/guest/documentation',
            'title'       => 'SmileAgile documentation',
            'description' => 'How SmileAgile works: teams, surveys, votes, charts, comments, organizations.',
        ],
        'scrum-master-step-by-step' => [
            'template'    => 'guest.sm-step-by-step.html',
            'path'        => '/views/guest/documentation/ScrumMaster-StepByStep',
            'title'       => 'Scrum Master step by step',
            'description' => 'The Scrum Master guide, step by step: sign up, create a team, create, share and close a survey, read the results.',
        ],
        'mcp-step-by-step' => [
            'template'    => 'guest.mcp-step-by-step.html',
            'path'        => '/views/guest/documentation/MCP-StepByStep',
            'title'       => 'AI assistants (MCP) step by step',
            'description' => 'Connecting an AI assistant to SmileAgile: tokens, Claude Code, Cursor, claude.ai, what to ask, privacy, troubleshooting.',
        ],
        'skills-step-by-step' => [
            'template'    => 'guest.skills-step-by-step.html',
            'path'        => '/views/guest/documentation/Skills-StepByStep',
            'title'       => 'AI skills step by step',
            'description' => 'The agent skills on SmileAgile\'s data: what they are, the download, installing them, using them.',
        ],
        'api-reference' => [
            'template'    => 'guest.api-reference.html',
            'path'        => '/views/guest/documentation/API',
            'title'       => 'API reference',
            'description' => 'The REST API: its OpenAPI 3.1 description, signing in, using it from an API client.',
        ],
        'faq' => [
            'template'    => 'guest.faq.html',
            'path'        => '/views/guest/faq',
            'title'       => 'FAQ',
            'description' => 'The short answers: anonymity, languages, pricing, the AI assistants.',
        ],
    ];

    /**
     * @param Twig $view The app's Twig
     */
    public function __construct(private readonly Twig $view)
    {
    }

    /**
     * A guide in Markdown: its title, its address, its content
     *
     * @param string $name One of {@see PAGES}
     * @param string $host Its addresses' host, f.e. https://www.smileagile.io
     *
     * @return string
     */
    public function markdown(string $name, string $host): string
    {
        $page = self::PAGES[$name];
        //--- The whole template, its content only (layout.html): its own variables set (f.e. the FAQ's questions)
        $html = $this->view->fetch($page['template'], [
            'content_only' => true,
            'page_title'   => $page['title'],
            'mcp_url'      => $host . '/mcp',
            'skills_url'   => $host . '/skills.zip',
            'base_url'     => $host,
        ]);

        $html = preg_replace(
            [
                '#<article\b[^>]*\bclass="panel\b.*?</article>#is',                 // The page's navigation
                '#<nav\b.*?</nav>#is',                                              // The bar, the table of contents, the jump links
                '#<i\b[^>]*\bclass="[^"]*?\bfa-([a-z0-9-]+)[^"]*"[^>]*>\s*</i>#i', // Icons: their name (the first), f.e. [chart-line]
                '#<a\b(?![^>]*\bhref=)[^>]*>(.*?)</a>#is',                       // Buttons without a link: their text
                '#\b(src|href)="/(?!/)#i',                                       // Relative URLs: on the site
            ],
            ['', '', '[$1]', '$1', '$1="' . $host . '/'],
            $html
        );

        $converter = new HtmlConverter(['strip_tags' => true, 'remove_nodes' => 'script style noscript', 'hard_break' => true]);
        $markdown = preg_replace(
            ['/\\\\\[([a-z0-9-]+)\\\\\]/', "/[ \t]+\n/", "/\n{3,}/", '/^[ \t]+/m'], // The icons' brackets, escaped by the converter
            ['[$1]', "\n", "\n\n", ''],
            $converter->convert((string) $html)
        );

        return "# {$page['title']}\n\nSource: $host{$page['path']}\n\n" . trim((string) $markdown) . "\n";
    }

}
