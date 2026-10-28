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
 * @todo Remove hardcoded {@link $issuesLink} and {@link $accountLink}
 */
class ChangelogSection
{
    /** @var string /!\ Yanked version /!\ */
    private const YANKED = '[YANKED]';
    /** @var string /!\ HTML WIP /!\ */
    private const WIP = '<em>(WIP)</em>';

    /** @var string Version number */
    private string $version;
    /** @var ?\DateTime Release day */
    private ?\DateTime $day;
    /** @var bool Is-it this release yanked? */
    private $isYanked = false;

    /** @var bool Is-it the last release? */
    private $isLast = false;
    /** @var string Title */
    private $title = '';
    /** @var array Description(s) */
    private $description = [];

    /** @var string Added */
    private $added = '';
    /** @var string Fixed */
    private $fixed = '';
    /** @var string Changed */
    private $changed = '';
    /** @var string Deprecated */
    private $deprecated = '';
    /** @var string Removed */
    private $removed = '';
    /** @var string Security */
    private $security = '';

    /** @var string GitHub link to issue */
    private $issuesLink = 'https://github.com/wloche/team_happiness_service/issues/';
    /** @var string GitHub link to account */
    private $accountLink = 'https://github.com/';

    /**
     * @return bool
     */
    public function getIsYanked(): bool
    {
        return $this->isYanked;
    }

    /**
     * @param $isYanked
     * @return $this
     */
    public function setIsYanked($isYanked): self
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
     * @param $isLast
     * @return $this
     */
    public function setIsLast($isLast): self
    {
        $this->isLast = (bool) $isLast;
        return $this;
    }

    /**
     * Explode the title into version, day and Yanked
     *
     * @param $title
     * @return $this
     */
    public function explodeTitle($title): self
    {
        $title = trim(strip_tags($title));

        //--- The version as a link (its definition at the bottom of CHANGELOG.md, no brackets), or as text
        $matches = [];
        preg_match('/\[?([0-9]+\.[0-9]+\.[0-9a-z]+)\]? - ([0-9]+)-([0-9]+)-([0-9a-z]+)( \[YANKED\])?/', $title, $matches);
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
     * @param $version
     * @return void
     */
    private function setVersion($version)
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
        return strftime('%x', $this->day->getTimestamp());
    }

    /**
     * @param $year
     * @param $month
     * @param $day
     */
    private function setDay($year, $month, $day)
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
     * @param $description
     * @return $this
     */
    public function addDescription($description): self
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
    public function setAdded($added): self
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
     * @param $fixed
     * @return $this
     */
    public function setFixed($fixed): self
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
     * @param $changed
     * @return $this
     */
    public function setChanged($changed): self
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
     * @param $deprecated
     * @return $this
     */
    public function setDeprecated($deprecated): self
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
     * @param $removed
     * @return $this
     */
    public function setRemoved($removed): self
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
     * @param $security
     * @return $this
     */
    public function setSecurity($security): self
    {
        $this->security = $this->gheReplace($security);
        return $this;
    }

    /**
     * Replaces using GigHub patterns
     *
     * - #nnn => issue link, https://github.com/wloche/team_happiness_service/issues/nnn
     * - @xxx => username
     * | xxx[, xxx]* => tags
     * _(WIP)_ => warning tag
     * **Breaking:** => danger tag
     *
     * @param string $s
     * @return string
     * @see https://github.com/shinnn/github-username-regex
     * @usedBy Changelog (the Unreleased entries)
     * @todo How to discard the dupes in the tags pattern
     */
    public function gheReplace($s): string
    {
        //--- #nnn pattern => issue
        $s = $this->issueLinks($s);
        //--- @xxx pattern => username
        $s = preg_replace('/@([a-z\d](?:[a-z\d]|-(?=[a-z\d])){0,38})/i', "<a href=\"{$this->accountLink}\\1\" rel=\"noreferrer\" target=\"_blank\" class=\"is-link\">@\\1</a>", $s);

        //--- | xxx[, xxx]* => tags
        $s = preg_replace_callback(
            '/\| ([a-z\-]+)(, [a-z\-]+)?(, [a-z\-]+)?(, [a-z\-]+)?(, [a-z\-]+)?(, [a-z\-]+)?/i',
            function ($matches) {
                //- Discard the initial subject
                array_shift($matches);

                $r = '';
                foreach ($matches as $match) {
                    $m = trim($match, ', ');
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
        $s = str_replace('<em>(WIP)</em>', '<span class="tag is-warning">' . _('WIP') . '</span>', $s);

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