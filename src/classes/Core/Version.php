<?php
/**
 * Class Version
 *
 * @package Core
 */
namespace Core;

use Core\Exception\Runtime;

/**
 * Class Version
 *
 * @package Core
 */
class Version
{

    /** @var int Major version */
    private $_major = 0;
    /** @var int Minor version */
    private $_minor = 0;
    /** @var int Patch version */
    private $_patch = 0;

    /**
     * Version constructor.
     *
     * @param string|array $v Version
     *
     * @throws Runtime
     */
    public function __construct($v)
    {
        if (is_string($v)) {
            $this->_fromString($v);
        } elseif (is_array($v)) {
            $this->_fromArray($v);
        } else {
            throw new Runtime('Version must be either a string or an array');
        }
    }

    /**
     * Get the Major version
     *
     * @return int
     */
    public function getMajor(): int
    {
        return $this->_major;
    }

    /**
     * Get the Minor version
     *
     * @return int
     */
    public function getMinor(): int
    {
        return $this->_minor;
    }

    /**
     * Get the Patch version
     *
     * @return int
     */
    public function getPatch(): int
    {
        return $this->_patch;
    }

    /**
     * Get the array representation
     *
     * @return array
     */
    public function toArray(): array
    {
        return [ $this->_major, $this->_minor, $this->_patch ];
    }

    /**
     * Initialize version from a string
     *
     * @param string $v Version
     *
     * @throws Runtime
     */
    private function _fromString(string $v): void
    {
        $this->_fromArray(explode('.', $v));
    }

    /**
     * Initialize version from an array
     *
     * @param array $v Version
     *
     * @throws Runtime
     */
    private function _fromArray(array $v): void
    {
        if (count($v) === 0) {
            throw new Runtime('Version should not be an empty string');
        }
        if (count($v) > 3) {
            throw new Runtime('Version can only be 3 numbers, dot separated');
        }

        if (count($v) >= 1) {
            if (false === filter_var($v[0], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])) {
                throw new Runtime('Major version must be a positive INT');
            }
            $this->_major = $v[0];
        }

        if (count($v) >= 2) {
            if (false === filter_var($v[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])) {
                throw new Runtime('Minor version must be a positive INT');
            }
            $this->_minor = $v[1];
        }

        if (count($v) >= 3) {
            if (false === filter_var($v[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])) {
                throw new Runtime('Patch version must be a positive INT');
            }
            $this->_patch = $v[2];
        }
    }

    /**
     * String representation
     *
     * @return string
     */
    public function __toString()
    {
        return implode('.', $this->toArray());
    }

}
