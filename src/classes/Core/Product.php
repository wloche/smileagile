<?php
/**
 * Class Product
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Product
 *
 * What SmileAgile is, in one English sentence, for the machines: the AI agents' index (Guest\LlmsTxt), the MCP
 * server's instructions (McpServer\Controller::INSTRUCTIONS), the REST API's description (ApiDocs\Spec). One sentence
 * for the three: a change reaches them all. The people's pages have their own, translated
 *
 * @package Core
 */
final class Product
{

    /** @var string The product, in one sentence: its vocabulary the MCP tools' (a survey, one per sprint) */
    public const string SUMMARY = 'SmileAgile measures the morale of agile teams: each survey, one per sprint, asks the team how happy they '
        . 'are, from 0 (very unhappy) to 5 (very happy), with an optional comment; the votes are anonymous, the results '
        . 'always aggregated.';

}
