<?php


namespace Core;


use Users\Entity as UsersEntity;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Mail
{

    /** @var UsersEntity */
    private $user;
    /** @var string */
    private $template;
    /** @var array */
    private $context;

//    public function __construct()
//    {
//    }

    public function setTemplate(string $template, array $context): self
    {
        $this->template = $template;
        $this->context  = $context;
        return $this;
    }

    public function setToUSer(UsersEntity $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function send(): void
    {
        $mail = new PHPMailer(true);

        try {
            //Server settings
            self::setServerSettings($mail);

            //Recipients
            $mail->setFrom('wilfried.wl.loche@gmail.com', 'SmileAgile');
            $mail->addAddress($this->user->getEmail(), $this->user->getFirstname() . ' ' . $this->user->getLastname());     // Add a recipient

            // Content
            self::setBody($mail, $this->template, $this->context);
            $mail->isHTML(true);                                  // Set email format to HTML
            $mail->Subject = 'Here is the subject';
//            $mail->Body    = 'This is the HTML message body <b>in bold!</b>';
            $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

            $mail->send();
            echo 'Message has been sent';
        } catch (Exception $e) {
            echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    }

    private static function setServerSettings(PHPMailer $mail)
    {
        $mail->SMTPDebug = SMTP::DEBUG_SERVER;                      // Enable verbose debug output
        $mail->isSMTP();                                            // Send using SMTP
        $mail->Host       = 'smtp.gmail.com';                    // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                                   // Enable SMTP authentication
        $mail->Username   = 'wilfried.wl.loche@gmail.com';                     // SMTP username
        $mail->Password   = $_SERVER['SMTP_PASSWORD'];                               // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // Enable TLS encryption; `PHPMailer::ENCRYPTION_SMTPS` also accepted
        $mail->Port       = 587;                                    // TCP port to connect to
    }

    private static function setBody(PHPMailer $mail, $tplName, array $context)
    {
        $tplDir = realpath(__DIR__ . '/../../templates');
        $loader = new \Twig\Loader\FilesystemLoader($tplDir);

        $twig = new \Twig\Environment($loader, array(
            'auto_reload' => true
        ));
        $twig->addExtension(new \Twig\Extensions\I18nExtension());
        $twig->addExtension(new \Core\Twig\AppExtension());
        $twig->addExtension(new \Core\Twig\AssetExtension());

        $mail->Body = $twig->render($tplName, $context);

//        var_dump($mail->Body);
//        $twig->loadTemplate($tplName);
    }

}