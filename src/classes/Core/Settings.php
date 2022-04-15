<?php
/**
 * Class Settings
 *
 * Simplified version of Zend_Config I used to use :)
 *
 * @package Core
 *
 * @see https://github.com/zendframework/zend-config/blob/master/src/Config.php
 */

namespace Core;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Class Settings
 *
 * Simplified version of Zend_Config I used to use :)
 *
 * @package Core
 *
 * @see https://github.com/zendframework/zend-config/blob/master/src/Config.php
 */
final class Settings implements \ArrayAccess
{

    /** @var array Settings */
    private static $_settings = [
        'votes' => [
            'color' => 0x0012FF00,
            'multiplier' => 2,
            'inside_color' => 0x6464C86F,
            'outside_color' => 0x6464C86F,
            'text_color' => 0x80FF8000,
            'text_size' => 3,
        ],
        'chart' => [
            'bg_color' => 0xFFFFFF7F,
            'width' => 900,
            'height' => 450,
            'filename' => 'happiness.png'
        ],
        'axis' => [
            'color' => 0xc0c0c000,
            'thickness' => 2,
            'extra_pixels' => 3,
            'arrow_height' => 8,
            'arrow_width' => 4,
            'sprints' => [
                'text_color' => 0x50505000,
                'text_size' => 2,
                'reg_exp_search' => '/.*(20\d+).?wk(\d+).*/i',
                'reg_exp_replace' => '\1 WK\2',
            ],
            'votes' => [
                'shadow_text_color' => 0xffffff20,
                'text_color' => 0x50505000,
                'text_size' => 6,
            ],
        ],
        'grid' => [
            'color' => 0xd0d0d000,
            'margin' => 25,
            'extra_pixels' => 3,
        ],
        'sprints' => [
            'num' => 10,
        ],
        'average' => [
            'color_up' => 0x4Dff4D00,
            'color_down' => 0xFF4D4D00,
            'thickness' => 3,
            'pin_thickness' => 5
        ],
        'trend' => [
            'color' => 0x00ff0000,
            'bg_color' => 0xc0c0c030,
            'thickness' => 3,
            'pin_thickness' => 5
        ],
        'http_cache' => [
            'max_age' => 60*60*24 // (11) seconds before the page expires
        ],
        'jwt' => [
            'expiration' => 60*60 // (1h) seconds before the token expires
        ],
        'token' => [
            'expiration' => 'PT15M' // 15 min, @see https://www.php.net/manual/en/dateinterval.construct.php
        ],
        'host' => [
            'https_redirect'  => true,
            'domain_redirect' => true,
            'domain_name'     => 'www.smileagile.io'
        ],
        'contact_webmaster' => [
            'email'   => 'webmaster@smileagile.com',
            'name'    => 'Webmaster',
            'subject' => 'SmileAgile'
        ],
        'mail' => [
            'host' => 'email-smtp.us-east-1.amazonaws.com',
            'port' => 587,
            'from' => 'no-reply@smileagile.io'
        ],
        'service' => [
            'name' => 'Smile Agile'
        ]
    ];

    /** @var array Data */
    private $_data;
    /** @var self Singleton */
    private static $_instance;

    /**
     * Settings constructor
     *
     * Not callable from the outside: it's a singleton.
     *
     * @param $settings
     */
    private function __construct($settings)
    {
        foreach ($settings as $key => $setting) {
            if (is_array($setting)) {
                $this->_data[$key] = new static($setting);
            } else {
                $this->_data[$key] = $setting;
            }
        }
    }

    /**
     * Singleton pattern
     *
     * @return Settings
     */
    public static function getInstance()
    {
        if (null === self::$_instance) {
            self::$_instance = new self(self::$_settings);
        }

        return self::$_instance;
    }

    /**
     * Is Maintenance?
     *
     * @return bool
     */
    public static function isUnderMaintenance(): bool
    {
        return false;
        $settings = self::getInstance();
        return $settings->env->is_under_maintenance;
    }

    /**
     * Retrieve a value and return $default if there is no element set.
     *
     * @param  string $name
     * @param  mixed  $default
     * @return mixed
     */
    public function get($name, $default = null)
    {
        if (array_key_exists($name, $this->_data)) {
            return $this->_data[$name];
        }
        return $default;
    }

    /**
     * Magic function so that $obj->value will work.
     *
     * @param  string $name
     * @return mixed
     */
    public function __get($name)
    {
        return $this->get($name);
    }
    /**
     * Set a value in the config.
     *
     * Only allow setting of a property if $allowModifications  was set to true
     * on construction. Otherwise, throw an exception.
     *
     * @param  string $name
     * @param  mixed  $value
     * @return void
     * @throws \RuntimeException
     */
    public function __set($name, $value): void
    {
        throw new \RuntimeException('Config is read only');
    }

    /**
     * isset() overloading
     *
     * @param  string $name
     * @return bool
     */
    public function __isset($name): bool
    {
        return isset($this->_data[$name]);
    }

    /**
     * offsetExists(): defined by ArrayAccess interface.
     *
     * @see    ArrayAccess::offsetExists()
     * @param  mixed $offset
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        return $this->__isset($offset);
    }
    /**
     * offsetGet(): defined by ArrayAccess interface.
     *
     * @see    ArrayAccess::offsetGet()
     * @param  mixed $offset
     * @return mixed
     */
    public function offsetGet($offset)
    {
        return $this->__get($offset);
    }
    /**
     * offsetSet(): defined by ArrayAccess interface.
     *
     * @see    ArrayAccess::offsetSet()
     * @param  mixed $offset
     * @param  mixed $value
     * @return void
     */
    public function offsetSet($offset, $value): void
    {
        $this->__set($offset, $value);
    }
    /**
     * offsetUnset(): defined by ArrayAccess interface.
     *
     * @see    ArrayAccess::offsetUnset()
     * @param  mixed $offset
     * @return void
     */
    public function offsetUnset($offset): void
    {
        $this->__unset($offset);
    }

    /**
     * Set Mail settings
     *
     * @param PHPMailer $mail
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public static function setMailServer(PHPMailer $mail): void
    {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = (self::getInstance())->mail->host;
        $mail->SMTPAuth   = true;
        $mail->setFrom((self::getInstance())->mail->from, (self::getInstance())->service->name);

        $mail->Username   = $_SERVER['SMTP_USERNAME'];
        $mail->Password   = $_SERVER['SMTP_PASSWORD'];

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (self::getInstance())->mail->port;
    }

}