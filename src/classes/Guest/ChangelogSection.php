<?php
/**
 * Class ChangelogSection
 * @package Guest
 */
declare(strict_types=1);

namespace Guest;

/**
 * Class ChangelogSection
 * @package Guest
 */
class ChangelogSection
{
    /** /!\ Yanked version /!\ */
    private const string YANKED = '[YANKED]';
    /** /!\ HTML WIP /!\ */
    private const string WIP = '<em>(WIP)</em>';

    /** @var string Version number */
    private string $version;
    /** @var ?\DateTime Release day */
    private ?\DateTime $day;
    /** Is-it this release yanked? */
    private bool $isYanked = false;

    /** Is-it the last release? */
    private bool $isLast = false;
    /** @var string[] Description(s) */
    private array $description = [];

    /** Added */
    private string $added = '';
    /** Fixed */
    private string $fixed = '';
    /** Changed */
    private string $changed = '';
    /** Deprecated */
    private string $deprecated = '';
    /** Removed */
    private string $removed = '';
    /** Security */
    private string $security = '';

    /** GitHub link to issue */
    private string $issuesLink = 'https://github.com/wloche/smileagile/issues/';
    /** GitHub link to account */
    private string $accountLink = 'https://github.com/';

    /**
     * @return bool
     */
    public function getIsYanked(): bool
    {
        return $this->isYanked;
    }

    /**
     * @param bool $isYanked
     * @return $this
     */
    public function setIsYanked(bool $isYanked): self
    {
        $this->isYanked = (bool) $isYanked;
        return $this;
    }

    /**
     * @return bool
     */
    public function getIsLast(): bool
    {
        return $this->isLast;
    }

    /**
     * @param bool $isLast
     * @return $this
     */
    public function setIsLast(bool $isLast): self
    {
        $this->isLast = (bool) $isLast;
        return $this;
    }

    /**
     * Explode the title into version, day and Yanked
     *
     * @param string $title The release's heading, in HTML (f.e. <h2>[1.9.0] - 2026-11-17</h2>)
     * @return $this
     */
    public function explodeTitle(string $title): self
    {
        $title = trim(strip_tags($title));

        //--- The version as a link (its definition at the bottom of CHANGELOG.md, no brackets), or as text
        $matches = [];
        preg_match('/\[?([0-9]+\.[0-9]+\.[0-9a-z]+)\]? - ([0-9]+)-([0-9]+)-([0-9a-z]+)( ' . preg_quote(self::YANKED, '/') . ')?/', $title, $matches);
        @list(, $version, $year, $month, $day, $yanked) = $matches;

        $this->setVersion($version);
        $this->setDay($year, $month, $day);
        $this->setIsYanked((bool) $yanked);

        return $this;
    }

    /**
     * @return string
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * @param string $version
     * @return void
     */
    private function setVersion(string $version): void
    {
        $this->version = $version;
    }

    /**
     * Return the localized day
     * @return string
     */
    public function getIsoDay(): string
    {
        if (!$this->day) {
            return date('Y-m-d');
        }
        return date('Y-m-d', $this->day->getTimestamp());
    }

    /**
     * Return the localized day
     * @return string
     */
    public function getLocaleDay(): string
    {
        if (!$this->day) {
            return '...';
        }
        return $this->day->format(self::localeDateFormat());
    }

    /**
     * The locale's date format (its `%x`, f.e. `%d/%m/%Y`) as a date() format (`d/m/Y`): strftime() is deprecated
     *
     * @return string
     */
    private static function localeDateFormat(): string
    {
        $conversions = [
            'd' => 'd', '-d' => 'j', 'e' => 'j', 'm' => 'm', '-m' => 'n', 'y' => 'y', 'Y' => 'Y', 'D' => 'm/d/y',
            'F' => 'Y-m-d', '%' => '\\%',
        ];

        $format = '';
        preg_match_all('/%(-?.)|(.)/su', nl_langinfo(D_FMT) ?: '%Y-%m-%d', $tokens, PREG_SET_ORDER);
        foreach ($tokens as $token) {
            if ($token[1] === '') {
                //--- A literal, escaped: a letter is a date() format character
                $format .= '\\' . $token[2];
            } elseif (isset($conversions[$token[1]])) {
                $format .= $conversions[$token[1]];
            } else {
                //--- Not a number (a name, an era): the ISO date
                return 'Y-m-d';
            }
        }
        return $format;
    }

    /**
     * @param string|null $year Null: not found in the title (no day)
     * @param string|null $month
     * @param string|null $day
     */
    private function setDay(?string $year, ?string $month, ?string $day): void
    {
        try {
            $this->day = new \DateTime("$year-$month-$day");
        } catch (\Exception $e) {
            $this->day = null;
        }
    }

    /**
     * @return bool
     */
    public function hasDescription(): bool
    {
        return count($this->description) > 0;
    }

    /**
     * @return string
     */
    public function getDescription(): string
    {
        return implode("\n", $this->description);
    }

    /**
     * @param string $description In HTML
     * @return $this
     */
    public function addDescription(string $description): self
    {
        //--- Its issues (an epic) linked; not the users nor the tags: a summary may hold an email, a "|"
        $this->description[] = $this->issueLinks($description);
        return $this;
    }


    /**
     * @return bool
     */
    public function hasAdded(): bool
    {
        return $this->added !== '';
    }

    /**
     * @return string
     */
    public function getAdded(): string
    {
        return $this->added;
    }

    /**
     * @param string $added
     * @return $this
     */
    public function setAdded(string $added): self
    {
        $this->added = $this->gheReplace($added);
        return $this;
    }


    /**
     * @return bool
     */
    public function hasFixed(): bool
    {
        return $this->fixed !== '';
    }

    /**
     * @return string
     */
    public function getFixed(): string
    {
        return $this->fixed;
    }

    /**
     * @param string $fixed
     * @return $this
     */
    public function setFixed(string $fixed): self
    {
        $this->fixed = $this->gheReplace($fixed);
        return $this;
    }


    /**
     * @return bool
     */
    public function hasChanged(): bool
    {
        return $this->changed !== '';
    }

    /**
     * @return string
     */
    public function getChanged(): string
    {
        return $this->changed;
    }

    /**
     * @param string $changed
     * @return $this
     */
    public function setChanged(string $changed): self
    {
        $this->changed = $this->gheReplace($changed);
        return $this;
    }


    /**
     * @return bool
     */
    public function hasDeprecated(): bool
    {
        return $this->deprecated !== '';
    }

    /**
     * @return string
     */
    public function getDeprecated(): string
    {
        return $this->deprecated;
    }

    /**
     * @param string $deprecated
     * @return $this
     */
    public function setDeprecated(string $deprecated): self
    {
        $this->deprecated = $this->gheReplace($deprecated);
        return $this;
    }


    /**
     * @return bool
     */
    public function hasRemoved(): bool
    {
        return $this->removed !== '';
    }

    /**
     * @return string
     */
    public function getRemoved(): string
    {
        return $this->removed;
    }

    /**
     * @param string $removed
     * @return $this
     */
    public function setRemoved(string $removed): self
    {
        $this->removed = $this->gheReplace($removed);
        return $this;
    }


    /**
     * @return bool
     */
    public function hasSecurity(): bool
    {
        return $this->security !== '';
    }

    /**
     * @return string
     */
    public function getSecurity(): string
    {
        return $this->security;
    }

    /**
     * @param string $security
     * @return $this
     */
    public function setSecurity(string $security): self
    {
        $this->security = $this->gheReplace($security);
        return $this;
    }

    /**
     * Replaces using GigHub patterns
     *
     * - #nnn => issue link, https://github.com/wloche/smileagile/issues/nnn
     * - @xxx => username
     * | xxx[, xxx]* => tags
     * _(WIP)_ => warning tag
     * **Breaking:** => danger tag
     *
     * @param string $s
     * @return string
     * @see https://github.com/shinnn/github-username-regex
     * @usedBy Changelog (the Unreleased entries)
     */
    public function gheReplace($s): string
    {
        //--- #nnn pattern => issue
        $s = $this->issueLinks($s);
        //--- @xxx pattern => username
        $s = preg_replace('/@([a-z\d](?:[a-z\d]|-(?=[a-z\d])){0,38})/i', "<a href=\"{$this->accountLink}\\1\" rel=\"noreferrer\" target=\"_blank\" class=\"is-link\">@\\1</a>", $s);

        //--- | xxx[, xxx]* => tags
        $s = preg_replace_callback(
            '/\| ([a-z\-]+(?:, [a-z\-]+)*)/i',
            function ($matches) {
                $r = '';
                foreach (explode(', ', $matches[1]) as $m) {
                    if ($m === 'MCP' || $m === 'Skills') {
                        $r .= " <span class=\"tag is-ai\">$m</span>";
                    } elseif ($m === 'bug') {
                        $r .= " <span class=\"tag is-danger\">$m</span>";
                    } elseif ($m === 'security') {
                        $r .= " <span class=\"tag is-warning\">$m</span>";
                    } else {
                        $r .= " <span class=\"tag is-dark\">$m</span>";
                    }
                }

                return $r;
            },
            $s
        );

        //--- _(WIP)_ => warning tag
        $s = str_replace(self::WIP, '<span class="tag is-warning">' . _('WIP') . '</span>', $s);

        //--- **Breaking:** => a change breaking the versioned interface (the MCP tools, the API), the danger tag
        $s = str_replace('<strong>Breaking:</strong>', '<span class="tag is-danger is-breaking"><span class="icon is-small"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i></span><span>' . _('Breaking') . '</span></span>', $s);

        return $s;
    }

    /**
     * #nnn => issue link; not when it's a link already (`[#nnn]`, defined at the bottom of CHANGELOG.md)
     *
     * @param string $s
     * @return string
     */
    private function issueLinks($s): string
    {
        return preg_replace('/#([0-9]+)(?![0-9])(?!<\/a>)/',"<a href=\"{$this->issuesLink}\\1\" rel=\"noreferrer\" target=\"_blank\" class=\"is-link\">#\\1</a>", $s);
    }
}