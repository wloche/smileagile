<?php
/**
 * Class Resources
 *
 * @package McpServer
 */

declare(strict_types=1);

namespace McpServer;

use Core\Settings;
use League\HTMLToMarkdown\HtmlConverter;
use Mcp\Server\Exception\ResourceNotFoundException;
use Mcp\Schema\Annotations;
use Mcp\Schema\Enum\Role;
use Mcp\Server\Builder;
use PDO;
use Slim\Views\Twig;

/**
 * Class Resources
 *
 * The resources of the MCP server (#924):
 * - A team's morale chart, as a PNG image: the app's chart ({@see \Charts\Controller::drawGrid()}), same access as
 *   `/views/teams/{id}/chart`. Always PNG, the format AI clients display, also for a team whose chart is SVG.
 * - The guest documentation, as Markdown: the content of the app's pages, rendered by Twig then converted.
 *
 * @package McpServer
 */
class Resources
{

    /** @var string URI template of a team's chart */
    public const CHART_URI = 'smileagile://teams/{team_id}/chart.png';

    /** @var array<string, array{template: string, path: string, title: string, description: string}> Documentation pages, by URI */
    public const DOCUMENTATION = [
        'smileagile://docs/documentation' => [
            'template'    => 'guest.documentation.html',
            'path'        => '/views/guest/documentation',
            'title'       => 'SmileAgile documentation',
            'description' => 'How SmileAgile works: teams, surveys, votes, charts, comments, organizations.',
        ],
        'smileagile://docs/scrum-master-step-by-step' => [
            'template'    => 'guest.sm-step-by-step.html',
            'path'        => '/views/guest/documentation/ScrumMaster-StepByStep',
            'title'       => 'Scrum Master step by step',
            'description' => 'The Scrum Master guide, step by step: sign up, create a team, create, share and close a survey, read the results.',
        ],
        'smileagile://docs/mcp-step-by-step' => [
            'template'    => 'guest.mcp-step-by-step.html',
            'path'        => '/views/guest/documentation/MCP-StepByStep',
            'title'       => 'AI assistants (MCP) step by step',
            'description' => 'Connecting an AI assistant to SmileAgile: tokens, Claude Code, Cursor, claude.ai, what to ask, privacy, troubleshooting.',
        ],
    ];

    /** @var PDO */
    private $db;
    /** @var Access */
    private $access;
    /** @var Twig */
    private $view;

    /**
     * @param PDO $db
     * @param Access $access
     * @param Twig $view The app's Twig, to render the documentation
     */
    public function __construct(PDO $db, Access $access, Twig $view)
    {
        $this->db = $db;
        $this->access = $access;
        $this->view = $view;
    }

    /**
     * Register the resources
     *
     * @param Builder $builder
     *
     * @return Builder
     */
    public function register(Builder $builder): Builder
    {
        $builder->addResourceTemplate(
            fn (string $team_id): array => $this->chart($team_id),
            self::CHART_URI,
            'team_chart',
            "A team's morale chart",
            "The team's morale chart, as in the app: its last closed surveys (sprints), the votes per happiness value (0 = very unhappy to 5 = very happy), the deviation and the average. team_id: from list_teams.",
            'image/png',
            new Annotations([Role::User, Role::Assistant], 0.5)
        );

        foreach (self::DOCUMENTATION as $uri => $page) {
            $builder->addResource(
                fn (): array => $this->documentation($uri),
                $uri,
                basename($uri),
                $page['title'],
                $page['description'],
                'text/markdown',
                null,
                new Annotations([Role::User, Role::Assistant], 0.3)
            );
        }

        return $builder;
    }

    /**
     * A team's chart, as the app draws it, in PNG
     *
     * @param string $teamId From the URI
     *
     * @return array{blob: string, mimeType: string}
     *
     * @throws ResourceNotFoundException Not found, or not allowed (same error)
     */
    public function chart(string $teamId): array
    {
        $team = ctype_digit($teamId) ? $this->access->team((int) $teamId, 'teams.canReadOwn') : null;
        if ($team === null) {
            throw new ResourceNotFoundException(str_replace('{team_id}', $teamId, self::CHART_URI));
        }

        $grid = \Charts\Controller::drawGrid(
            $this->db,
            $team,
            (int) Settings::getInstance()->sprints->num,
            new \Charts\Formatters\GdGrid()
        );

        return ['blob' => base64_encode($grid->getImage()), 'mimeType' => 'image/png'];
    }

    /**
     * A documentation page, in Markdown
     *
     * @param string $uri One of {@see DOCUMENTATION}
     *
     * @return array{text: string, mimeType: string}
     */
    public function documentation(string $uri): array
    {
        $page = self::DOCUMENTATION[$uri];
        $host = 'https://' . Settings::getInstance()->host->domain_name;
        $html = $this->view->fetchBlock($page['template'], 'content', ['page_title' => $page['title'], 'mcp_url' => $host . '/mcp']);

        $html = preg_replace(
            [
                '#<article\b[^>]*\bclass="panel\b.*?</article>#is',                 // The page's navigation
                '#<nav\b.*?</nav>#is',                                              // Its table of contents
                '#<i\b[^>]*\bclass="[^"]*\bfa-([a-z0-9-]+)[^"]*"[^>]*>\s*</i>#i', // Icons: their name, f.e. [chart-line]
                '#<a\b(?![^>]*\bhref=)[^>]*>(.*?)</a>#is',                       // Buttons without a link: their text
                '#\b(src|href)="/(?!/)#i',                                       // Relative URLs: on the site
            ],
            ['', '', '[$1]', '$1', '$1="' . $host . '/'],
            $html
        );

        $converter = new HtmlConverter(['strip_tags' => true, 'remove_nodes' => 'script style', 'hard_break' => true]);
        $markdown = preg_replace(
            ['/\\\\\[([a-z0-9-]+)\\\\\]/', "/[ \t]+\n/", "/\n{3,}/", '/^[ \t]+/m'], // The icons' brackets, escaped by the converter
            ['[$1]', "\n", "\n\n", ''],
            $converter->convert($html)
        );
        $markdown = trim($markdown);

        $source = $host . $page['path'];

        return ['text' => "# {$page['title']}\n\nSource: $source\n\n$markdown\n", 'mimeType' => 'text/markdown'];
    }

}
