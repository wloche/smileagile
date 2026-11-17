<?php
/**
 * Class Changelog
 * @package Guest
 */
declare(strict_types=1);

namespace Guest;

use Core\Exception\Env as EnvException;
use SimpleXMLElement;
use SimpleXMLIterator;
use SplFileInfo;
use Parsedown;

/**
 * Class Changelog
 * @package Guest
 */
class Changelog
{

    /** @var SplFileInfo */
    private SplFileInfo $file;

    /** @var string Description */
    private string $description = '';

    /** @var string Unreleased */
    private string $unreleased = '';

    /** @var array Releases */
    private array $releases = [];

    /**
     * Changelog constructor.
     * @param SplFileInfo $file
     * @throws EnvException
     */
    public function __construct(SplFileInfo $file)
    {
        if (!$file->isFile() || !$file->isReadable()) {
            $error = sprintf(_('The file "%s" is missing, hence cannot be parsed.'), $file->getFilename());
            throw new EnvException($error);
        }
        $this->file = $file;
    }

    /**
     * Parse the CHANGELOG.xml
     * @throws \Exception
     */
    public function parse(): self
    {
        $xml = new SimpleXMLIterator($this->getXml(), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $this
            ->setDescription($xml)
            ->setUnreleased($xml)
            ->setReleases($xml);

        return $this;
    }

    /**
     * @return string
     * @usedBy src/templates/changelog.html
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @param SimpleXMLIterator $xml
     * @return $this
     */
    private function setDescription(SimpleXMLIterator $xml): self
    {
        /* @var $item SimpleXMLElement */
        foreach ($xml as $tag => $item) {
            if ($tag === 'h2') {
                return $this;
            }
            if ($tag === 'h1') {
                continue;
            }
            $this->description .= (string) $item->asXml();
        }

        return $this;
    }

    /**
     * @return string
     * @usedBy src/templates/changelog.html
     */
    public function getUnreleased(): string
    {
        return $this->unreleased;
    }

    /**
     * Its entries (and their types, if any), the patterns (issues, handles, labels) rendered as a release's
     *
     * @param SimpleXMLIterator $xml
     * @return $this
     */
    private function setUnreleased(SimpleXMLIterator $xml): self
    {
        $unreleasedContent = false;

        /* @var $item SimpleXMLElement */
        foreach ($xml as $tag => $item) {
            if ($tag === 'h2' && self::isUnreleased($item)) {
                $unreleasedContent = true;
                continue;
            }

            if (!$unreleasedContent) {
                continue;
            }

            if ($tag === 'h2') {
                break;
            }

            $this->unreleased .= (string) $item->asXml();
        }

        $this->unreleased = (new ChangelogSection())->gheReplace($this->unreleased);

        return $this;
    }

    /**
     * The Unreleased heading: `## [Unreleased]`, a link once defined at the bottom of CHANGELOG.md (its text in an
     * `<a>`), or `## Unreleased`
     *
     * @param SimpleXMLElement $h2
     * @return bool
     */
    private static function isUnreleased(SimpleXMLElement $h2): bool
    {
        return trim(strip_tags((string) $h2->asXml()), " []\n") === 'Unreleased';
    }

    /**
     * @return array
     * @usedBy src/templates/changelog.html
     */
    public function getReleases(): array
    {
        return $this->releases;
    }

    /**
     * The table of contents, from the releases: the series from 1.x on, a link each; the 0.x history by year (the
     * releases' day), its newest release
     *
     * @return array{series: string[], years: array<string, string>} The years: year => its newest version
     * @usedBy src/templates/changelog.html
     */
    public function getToc(): array
    {
        $toc = ['series' => [], 'years' => []];
        /* @var ChangelogSection $release */
        foreach ($this->releases as $release) {
            $version = $release->getVersion();
            if (!str_starts_with($version, '0.')) {
                $toc['series'][] = $version;
                continue;
            }
            $toc['years'][substr($release->getIsoDay(), 0, 4)] ??= $version;
        }

        return $toc;
    }

    /**
     * Get the latest release date in ISO format
     * @return string
     */
    public function getLastReleaseDay(): string
    {
        /* @var ChangelogSection $release */
        foreach ($this->releases as $release) {
            if ($release->getIsLast()) {
                return $release->getIsoDay();
            }
        }
        return '';
    }

    /**
     * Parse the releases
     *
     * @param SimpleXMLIterator $xml
     * @return $this
     */
    private function setReleases(SimpleXMLIterator $xml): self
    {
        $releasedContent = false;
        $currentContent = '';
        $release = null;

        $firstRelease = true;
        /* @var $item SimpleXMLElement */
        foreach ($xml as $tag => $item) {
            if ($tag === 'h2') {
                if ($releasedContent) {
                    $this->releases[] = $release;
                } elseif (self::isUnreleased($item)) {
                    continue;
                } else {
                    $releasedContent = true;
                }

                $release = new ChangelogSection();
                if ($firstRelease) {
                    $firstRelease = false;
                    $release->setIsLast(true);
                }
                $currentContent = '';
                $release->explodeTitle((string) $item->asXml());
                continue;
            }
            if (!$releasedContent) {
                continue;
            }

            if ($tag === 'h3') {
                $currentContent = (string) $item;
                continue;
            }

            switch ($currentContent) {
                case 'Added':      $release->setAdded((string) $item->asXml());      break;
                case 'Fixed':      $release->setFixed((string) $item->asXml());      break;
                case 'Changed':    $release->setChanged((string) $item->asXml());    break;
                case 'Deprecated': $release->setDeprecated((string) $item->asXml()); break;
                case 'Removed':    $release->setRemoved((string) $item->asXml());    break;
                case 'Security':   $release->setSecurity((string) $item->asXml());   break;
                default:
                    $release->addDescription((string) $item->asXml());
            }
        }

        $this->releases[] = $release;

        return $this;
    }

    /**
     * @return string
     */
    public function getXml(): string
    {
        $html = $this->getHtml();
        return <<< XML
<?xml version='1.0'?> 
<changelog>
$html
</changelog>
XML;
    }

    /**
     * @return string
     */
    public function getHtml(): string
    {
        $parseDown = new Parsedown();
        $html = $parseDown->text(file_get_contents((string) $this->file));

        //--- The external links (the milestones, the preamble's) open in a new tab, as the issues' ones
        return preg_replace('/<a href="(https?:\/\/[^"]+)">/', '<a href="$1" rel="noreferrer" target="_blank" class="is-link">', $html);
    }

}