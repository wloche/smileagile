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
use Slim\Views\Twig;
use Users\Entity as UsersEntity;

use Core\Middleware\TwigMiddleware;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Twig\Loader\FilesystemLoader;


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Class Mail
 *
 * @package Core\Message\Transport
 *
 * @todo Abstract the Mail via a Message class
 */
class Mail
{

    /** @var UsersEntity */
    private $user;
    /** @var string */
    private $template;
    /** @var string */
    private $subject;
    /** @var array */
    private $context;

    /** @var string HTML email */
    private const HTML_BODY = '.html';
    /** @var string TXT email */
    private const TXT_BODY = '.txt';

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
        $mail = new PHPMailer(true);
        $mail->setLanguage(Locale::getLocale());
        $mail->CharSet = 'utf-8';

        try {
            //Server settings
            Settings::setMailServer($mail);
            $mail->addAddress(
                $this->user->getEmail(),
                $this->user->getFirstname() . ' ' . $this->user->getLastname()
            );

            // Content
            self::setBody($mail, self::HTML_BODY, $this->template, $this->context);
            $mail->isHTML(true);
            $mail->Subject = $this->subject;
            self::setBody($mail, self::TXT_BODY, $this->template, $this->context);

            $mail->send();
        } catch (\Twig\Error\Error $e) {
            trigger_error($e->getMessage() . ", template: '{$this->template}'", E_USER_WARNING);
            throw new Runtime('Templating error');
        } catch (Exception $e) {
            trigger_error($mail->ErrorInfo, E_USER_WARNING);
            throw new Runtime('Message could not be sent');
        }
    }

    /**
     * Set the 'Body'
     *
     * @param PHPMailer $mail
     * @param $mode
     * @param $tplName
     * @param array $context
     * @throws \Twig\Error\LoaderError
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Error\SyntaxError
     *
     * @todo Refactor the Twig Environment to its instantiation once
     */
    private static function setBody(PHPMailer $mail, $mode, $tplName, array $context): void
    {
        $tplDir = dirname(__DIR__, 4) . '/templates';
        $loader = new \Twig\Loader\FilesystemLoader($tplDir);

        $twig = new \Twig\Environment($loader, array(
            'auto_reload' => true
        ));
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new \Core\Twig\AppExtension());
        $twig->addExtension(new \Core\Twig\AssetExtension());

        $body = $twig->render($tplName . $mode, $context);

        if ($mode === self::HTML_BODY) {
            $mail->Body = $body;
        } else {
            $mail->AltBody = $body;
        }
    }

}