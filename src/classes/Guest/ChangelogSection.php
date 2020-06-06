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
    /** @var string /!\ Yanked version /!\ */
    private const YANKED = '[YANKED]';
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
     * @return string
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @param $title
     * @return $this
     */
    public function setTitle($title): self
    {
        $this->title = trim(strip_tags($title, '<a>'));
        if (strpos($this->title, self::YANKED) !== false) {
            $this->setIsYanked(true);
        }
        return $this;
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
        $this->description[] = $description;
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
     * @param $added
     * @return $this
     */
    public function setAdded($added): self
    {
        $this->added = $added;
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
        $this->fixed = $fixed;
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
        $this->changed = $changed;
        return $this;
    }

}