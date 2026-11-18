<?php
/**
 * Class Message
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

use Core\Env;
use Core\Exception\Dev;
use Core\Exception\Runtime;
use Core\Locale;
use Core\Message\Transport\Mail;
use Psr\Http\Message\ServerRequestInterface as Request;
use Users\Entity as UsersEntity;

/**
 * Class Message
 * @package Core\Message
 */
abstract class Message
{

    /** TRANSPORT_EMAIL */
    public const string TRANSPORT_EMAIL = 'Mail';

    /** The recipient: set by {@see setToUSer()} */
    private ?UsersEntity $user = null;
    /** The email's template (f.e. emails/users.validate-email): each message's */
    protected string $template = '';

    /**
     * Message constructor.
     *
     * @param Request $request Slim’s PSR-7 Request object
     * @param string $transport TRANSPORT_EMAIL
     * @throws Dev
     * @throws Runtime
     */
    public function __construct(private readonly Request $request, string $transport)
    {
        if ($this->template === '') {
            throw new Dev(get_class($this) . ': $template must be overridden');
        }
        if ($transport !== self::TRANSPORT_EMAIL) {
            throw new Runtime(get_class($this) . ': $transport must be TYPE_EMAIL');
        }
    }

    /**
     * Set the 'To'
     *
     * @param UsersEntity $user
     * @return $this
     */
    final public function setToUSer(UsersEntity $user): self
    {
        $this->user = $user;
        return $this;
    }

    /**
     * Get the 'To'
     *
     * @return UsersEntity
     */
    final protected function getToUser(): UsersEntity
    {
        return $this->user;
    }

    /**
     * Get the Slim’s PSR-7 Request object
     * @return Request
     */
    final protected function getRequest(): Request
    {
        return $this->request;
    }

    /**
     * Get the domain name
     * @return string
     */
    final protected function getDomainName(): string
    {
        $uri = $this->request->getUri();

        $name = Env::isProd()
            ? 'https://'
            : $uri->getScheme() . '://';

        $name .= $uri->getHost();
        if (!Env::isProd()) {
            $name .= ':' . $uri->getPort();
        }

        return $name;
    }

    /**
     * Get the Subject
     * @return string
     */
    abstract protected function getSubject(): string;

    /**
     * Get the Context
     * @return array
     */
    abstract protected function getContext(): array;

    /**
     * Send using the transport
     * @throws Runtime
     */
    public function send(): void
    {
        //--- Switch the locale to the recipient's
        $currentLocale = Locale::getLocale();
        $locales = Locale::parseHttpAcceptLanguage($this->getToUser()->getLanguage());
        Locale::setLocale($locales);

        $mail = new Mail();
        $mail
            ->setToUSer($this->getToUser())
            ->setSubject($this->getSubject())
            ->setTemplate(
                $this->template,
                $this->getContext()
            )
            ->send();

        //--- Revert to current user's locale
        $locales = Locale::parseHttpAcceptLanguage($currentLocale);
        Locale::setLocale($locales);
    }

}