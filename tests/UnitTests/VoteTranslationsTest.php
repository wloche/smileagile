<?php
/**
 * Class VoteTranslationsTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class VoteTranslationsTest
 *
 * The vote page's strings (vote.pot: the page, its layout and the footer's includes, `scripts/source/i18n.sh`)
 * translated in each of its languages but English: none shown in English to a voter
 *
 * @package Tests\UnitTests
 */
class VoteTranslationsTest extends UnitTest
{

    /** @var string The translations' folder */
    private const LOCALE = __DIR__ . '/../../src/locale';

    /**
     * The vote page's languages but English (layout.html's footer_languages)
     *
     * @return array<string, array{string}>
     */
    public static function languages(): array
    {
        $languages = [];
        foreach (['de', 'es', 'fr', 'hi', 'ru', 'sr', 'te'] as $language) {
            $languages[$language] = [$language];
        }

        return $languages;
    }

    /**
     * Every vote.pot string translated (neither missing nor fuzzy: gettext would show it in English)
     *
     * @param string $language
     */
    #[Test]
    #[DataProvider('languages')]
    public function everyVoteStringIsTranslated(string $language): void
    {
        $translations = self::entries(self::LOCALE . "/$language/LC_MESSAGES/happiness.po");
        $missing = [];
        foreach (array_keys(self::entries(self::LOCALE . '/vote.pot')) as $msgid) {
            if (($translations[$msgid] ?? '') === '') {
                $missing[] = $msgid;
            }
        }
        $this->assertSame([], $missing, "Not translated in $language (happiness.po), then compiled (happiness.mo)");
    }

    /**
     * The entries of a .po or a .pot file, one per paragraph: msgid => msgstr (empty when fuzzy), the header left out
     *
     * @param string $path
     *
     * @return array<string, string>
     */
    private static function entries(string $path): array
    {
        $content = file_get_contents($path);
        self::assertIsString($content, $path);

        $entries = [];
        foreach (preg_split('/\n\s*\n/', $content) ?: [] as $paragraph) {
            $fields = ['msgid' => '', 'msgstr' => ''];
            $field = null;
            foreach (explode("\n", $paragraph) as $line) {
                if (preg_match('/^(msgid|msgstr) "(.*)"$/', $line, $match)) {
                    $field = $match[1];
                    $fields[$field] = stripcslashes($match[2]);
                } elseif ($field !== null && preg_match('/^"(.*)"$/', $line, $match)) {
                    //--- A string on several lines
                    $fields[$field] .= stripcslashes($match[1]);
                }
            }
            if ($fields['msgid'] !== '') {
                $entries[$fields['msgid']] = preg_match('/^#,.*\bfuzzy\b/m', $paragraph) ? '' : $fields['msgstr'];
            }
        }

        return $entries;
    }

}
