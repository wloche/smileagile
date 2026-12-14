<?php
/**
 * Class Mail
 *
 * @package Core\Message\Transport
 */
declare(strict_types=1);

namespace Core\Message\Transport;

use Core\Locale;
use Core\Settings;
use Core\Exception\Runtime;
use Users\Entity as UsersEntity;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Class Mail
 *
 * @package Core\Message\Transport
 */
class Mail
{

    /** The emails' templates, built at the first one */
    private static ?\Twig\Environment $twig = null;

    /** @var UsersEntity */
    private $user;
    /** @var string */
    private $template;
    /** @var string */
    private $subject;
    /** @var array */
    private $context;

    /** HTML email */
    public const string HTML_BODY = '.html';
    /** TXT email */
    public const string TXT_BODY = '.txt';

    /**
     * Apply a Twig template
     *
     * @param string $template
     * @param array $context
     * @return $this
     */
    public function setTemplate(string $template, array $context): self
    {
        $this->template = $template;
        $this->context  = $context;
        return $this;
    }

    /**
     * Set the 'To'
     *
     * @param UsersEntity $user
     * @return $this
     */
    public function setToUSer(UsersEntity $user): self
    {
        $this->user = $user;
        return $this;
    }

    /**
     * Set the 'Subject'
     *
     * @param string $subject
     * @return $this
     */
    public function setSubject(string $subject): self
    {
        $this->subject = $subject;
        return $this;
    }

    /**
     * Send the email
     *
     * @throws Runtime
     */
    public function send(): void
    {
        //--- No SMTP credentials nor mail catcher: not sent, without a connection to the SMTP server
        if (!Settings::hasMailCatcher() && (empty($_SERVER['SMTP_USERNAME']) || empty($_SERVER['SMTP_PASSWORD']))) {
            trigger_error('No SMTP credentials (SMTP_USERNAME, SMTP_PASSWORD) nor SMTP_HOST: ' . $this->template . ' not sent', E_USER_WARNING);
            throw new Runtime('Message could not be sent');
        }

        try {
            $mail = $this->compose();
            Settings::setMailServer($mail);
            $mail->send();
        } catch (\Twig\Error\Error $e) {
            trigger_error($e->getMessage() . ", template: '{$this->template}'", E_USER_WARNING);
            throw new Runtime('Templating error');
        } catch (Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            throw new Runtime('Message could not be sent');
        }
    }

    /**
     * The email but its server (Settings::setMailServer(): the From, the SMTP): its recipient, its Reply-To, its
     * subject and bodies; the tests check it without sending it
     *
     * @return PHPMailer
     *
     * @throws Exception
     * @throws \Twig\Error\Error
     */
    public function compose(): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->setLanguage(Locale::getLocale());
        $mail->CharSet = 'utf-8';

        $mail->addAddress(
            $this->user->getEmail(),
            $this->user->getFirstname() . ' ' . $this->user->getLastname()
        );
        //--- The answers to the support: the sender (no-reply@) receives nothing
        $mail->addReplyTo(Settings::getInstance()->mail->reply_to, Settings::getInstance()->service->name);

        // Content
        self::setBody($mail, self::HTML_BODY, $this->template, $this->context);
        $mail->isHTML(true);
        $mail->Subject = $this->subject;
        self::setBody($mail, self::TXT_BODY, $this->template, $this->context);

        return $mail;
    }

    /**
     * Set the 'Body'
     *
     * @param PHPMailer $mail
     * @param string $mode {@see self::HTML_BODY} or {@see self::TXT_BODY}
     * @param string $tplName
     * @param array $context
     * @throws \Twig\Error\LoaderError
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Error\SyntaxError
     */
    private static function setBody(PHPMailer $mail, string $mode, string $tplName, array $context): void
    {
        $body = self::render($tplName, $mode, $context);

        if ($mode === self::HTML_BODY) {
            $mail->Body = $body;
        } else {
            $mail->AltBody = $body;
        }
    }

    /**
     * An email's body, in the current language (the tests check it without sending it)
     *
     * @param string $tplName f.e. emails/users.new-account
     * @param string $mode HTML_BODY, TXT_BODY
     * @param array $context
     *
     * @return string
     *
     * @throws \Twig\Error\LoaderError
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Error\SyntaxError
     */
    public static function render(string $tplName, string $mode, array $context): string
    {
        //--- Built once: its translations are read at render, in the current language
        if (self::$twig === null) {
            self::$twig = new \Twig\Environment(
                new \Twig\Loader\FilesystemLoader(dirname(__DIR__, 4) . '/templates'),
                ['auto_reload' => true]
            );
            self::$twig->addExtension(new \PhpMyAdmin\Twig\Extensions\I18nExtension());
            self::$twig->addExtension(new \Core\Twig\AppExtension());
            self::$twig->addExtension(new \Core\Twig\AssetExtension());
        }

        return self::$twig->render($tplName . $mode, $context);
    }

}