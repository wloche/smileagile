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

declare(strict_types=1);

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

    /** @var array<string, mixed> Settings: the domains, their keys (a domain's settings an instance) */
    private static array $settings = [
        'votes' => [
            'color' => 0x0012FFFF,
            'multiplier' => 2,
            'inside_color' => 0x6464c8d0,
            'outside_color' => 0x3434906f,
            'text_color' => 0x80FF80FF,
            'text_size' => 3,
        ],
        'chart' => [
            'bg_color' => 0xFFFFFF7F,
            'width' => 900,
            'height' => 450,
            'filename' => 'happiness.png',
            'expiration' => 60*60*24*30*6 // ~6 months 'PT15M' // 15 min // 6 months, @see https://www.php.net/manual/en/dateinterval.construct.php
        ],
        'axis' => [
            'color' => 0xc0c0c0FF,
            'thickness' => 2,
            'extra_pixels' => 3,
            'arrow_height' => 8,
            'arrow_width' => 4,
            'sprints' => [
                'text_color' => 0x505050FF,
                'text_size' => 2,
                'reg_exp_search' => '/.*(20\d+).?wk(\d+).*/i',
                'reg_exp_replace' => '\1 WK\2',
            ],
            'votes' => [
                'shadow_text_color' => 0xffffff20,
                'text_color' => 0x505050FF,
                'text_size' => 6,
            ],
        ],
        'grid' => [
            'color' => 0xd0d0d0FF,
            'margin' => 25,
            'extra_pixels' => 3,
        ],
        'sprints' => [
            'num' => 10,
        ],
        'average' => [
            'color_up' => 0x4Dff4DFF,
            'color_down' => 0xFF4D4DFF,
            'thickness' => 3,
            'pin_thickness' => 5
        ],
        'trend' => [
            'color' => 0x00ff007F,
            'bg_color' => 0xc0c0c030,
            'thickness' => 3,
            'pin_thickness' => 5
        ],
        'http_cache' => [
            'max_age' => 60*60*24 // (1d) seconds before the page expires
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
            'email'   => 'contact@smileagile.io', // The terms, the privacy policy, the emails' footer
            'name'    => 'Webmaster',
            'subject' => 'SmileAgile'
        ],
        'contact_support' => [
            'email' => 'support@smileagile.io' // The bug reports: "Report an issue" (footer, FAQ)
        ],
        'contact_security' => [
            'email' => 'security@smileagile.io' // The vulnerability reports: security.txt, the privacy policy's Security section
        ],
        'contact_feedback' => [
            'email' => 'contact@smileagile.io' // The feedback, the ideas: "Contact me" (footer, contact page)
        ],
        'mail' => [
            'host' => 'email-smtp.us-east-1.amazonaws.com',
            'port' => 587,
            'from' => 'no-reply@smileagile.io',
            'reply_to' => 'support@smileagile.io' // The answers to the app's emails: no-reply@ receives nothing
        ],
        'service' => [
            'name' => 'SmileAgile'
        ]
    ];

    /** @var array<string, mixed> Data: a value, or a domain's settings (an instance) */
    private array $data = [];
    /** Are database settings loaded? */
    private static bool $dbSettingsLoaded = false;
    /** Singleton */
    private static ?self $instance = null;

    /**
     * Settings constructor
     *
     * Not callable from the outside: it's a singleton.
     *
     * @param array<string, mixed> $settings
     */
    private function __construct(array $settings)
    {
        foreach ($settings as $key => $setting) {
            if (is_array($setting)) {
                $this->data[$key] = new self($setting);
            } else {
                $this->data[$key] = $setting;
            }
        }
    }

    /**
     * Singleton pattern
     *
     * @return Settings
     */
    public static function getInstance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self(self::$settings);
        }

        return self::$instance;
    }

    /**
     * Is the service under Maintenance? The setting, or forced: in production without the origin's secret
     *
     * @return bool
     */
    public static function isUnderMaintenance(): bool
    {
        if (self::isOriginSecretMissing()) {
            return true;
        }
        $settings = self::getInstance();
        return (bool) $settings->env->is_under_maintenance;
    }

    /**
     * In production, without the secret CloudFront sends to the origin (`ORIGIN_VERIFY_SECRET`): the lock is off, so the
     * site is in maintenance (the pages read, no change), until it's set; not stored, the setting untouched
     *
     * @return bool
     */
    public static function isOriginSecretMissing(): bool
    {
        return Env::isProd() && !Env::getOriginSecrets();
    }

    /**
     * Retrieve a value and return $default if there is no element set.
     *
     * If the element/key is not present, fetch the database settings and try again.
     *
     * @param  string $name
     * @param  mixed  $default
     * @return mixed
     */
    public function get(string $name, mixed $default = null): mixed
    {
        if (array_key_exists($name, $this->data)) {
            return $this->data[$name];
        }

        if (!self::$dbSettingsLoaded) {
            self::loadDbSettings();
            return $this->get($name, $default);
        }

        return $default;
    }

    /**
     * Magic function so that $obj->value will work.
     *
     * @param  string $name
     * @return mixed
     */
    public function __get(string $name): mixed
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
     */
    public function __set(string $name, mixed $value): void
    {
        $this->data[$name] = $value;
    }

    /**
     * isset() overloading
     *
     * @param  string $name
     * @return bool
     */
    public function __isset(string $name): bool
    {
        return isset($this->data[$name]);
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
        return $this->__isset((string) $offset);
    }
    /**
     * offsetGet(): defined by ArrayAccess interface.
     *
     * @see    ArrayAccess::offsetGet()
     * @param  mixed $offset
     * @return mixed
     */
    public function offsetGet($offset): mixed
    {
        return $this->__get((string) $offset);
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
        throw new \RuntimeException('Config is read only');
    }
    /**
     * offsetUnset(): defined by ArrayAccess interface.
     *
     * @see    ArrayAccess::offsetUnset()
     * @param  mixed $offset
     * @return void
     * @throws \RuntimeException Read only, as offsetSet()
     */
    public function offsetUnset($offset): void
    {
        throw new \RuntimeException('Config is read only');
    }

    /**
     * Set Mail settings: Amazon SES, logged in (SMTP_USERNAME, SMTP_PASSWORD); with SMTP_HOST (the dev, CI and UAT
     * stacks), its mail catcher instead (Mailpit), without a login nor TLS: nothing delivered
     *
     * @param PHPMailer $mail
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public static function setMailServer(PHPMailer $mail): void
    {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->setFrom((self::getInstance())->mail->from, (self::getInstance())->service->name);

        if (self::hasMailCatcher()) {
            $mail->Host        = self::mailCatcherVar('SMTP_HOST');
            $mail->Port        = (int) (self::mailCatcherVar('SMTP_PORT') ?: 1025);
            $mail->SMTPAuth    = false;
            $mail->SMTPSecure  = '';
            $mail->SMTPAutoTLS = false;
            return;
        }

        $mail->Host       = (self::getInstance())->mail->host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $_SERVER['SMTP_USERNAME'];
        $mail->Password   = $_SERVER['SMTP_PASSWORD'];

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (self::getInstance())->mail->port;
    }

    /**
     * A mail catcher instead of SES (SMTP_HOST, set by the dev, CI and UAT stacks' compose files only); never in
     * production, even with SMTP_HOST set
     *
     * @return bool
     */
    public static function hasMailCatcher(): bool
    {
        return !Env::isProd() && self::mailCatcherVar('SMTP_HOST') !== '';
    }

    /**
     * A mail catcher's variable: from the server (php-fpm) or the container's environment (Apache's mod_php)
     *
     * @param string $name SMTP_HOST, SMTP_PORT
     * @return string empty when not set
     */
    private static function mailCatcherVar(string $name): string
    {
        return (string) ($_SERVER[$name] ?? getenv($name) ?: '');
    }

    /**
     * Load settings stored in `setting` table
     *
     * @uses \Settings\Mapper
     *
     * @throws Exception\Runtime
     * @throws \Psr\Container\NotFoundExceptionInterface
     * @throws Exception\Range
     * @throws \Psr\Container\ContainerExceptionInterface
     */
    private static function loadDbSettings(): void
    {
        //## @warning: Has to be set at the beginning because I use a getter bellow which would recall this method
        self::$dbSettingsLoaded = true;
        $singleton = self::getInstance();

        $app = \Core\App::getInstance();
        $settingsMapper = new \Settings\Mapper($app->getContainer()->get('db'));
        $settings = $settingsMapper->getAll();
        foreach ($settings as $setting) {
            /* @var $setting \Settings\Entity */
            $domain = $setting->getDomain();
            $key = $setting->getKey();
            $value = $setting->getValue();

            //--- A domain's settings (isset(): __isset(), the magic ones; not property_exists(), the declared ones only)
            if (!isset($singleton->$domain)) {
                $singleton->$domain = new self([$key => $value]);
            } else {
                $singleton->$domain->$key = $value;
            }
        }
    }

}