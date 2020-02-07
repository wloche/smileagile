<?php
/**
 * Class Message
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

use Core\Exception\Dev;
use Core\Exception\Runtime;
use Core\Message\Transport\Mail;
use Users\Entity as UsersEntity;

/**
 * Class Message
 * @package Core\Message
 */
abstract class Message
{

    /** @var string TRANSPORT_EMAIL */
    public const TRANSPORT_EMAIL = 'Mail';

    /** @var UsersEntity */
    private $user;
    /** @var string */
    protected $template = '';

    /**
     * Message constructor.
     *
     * @param string $transport
     * @throws Dev
     * @throws Runtime
     */
    public function __construct(string $transport)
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
        $mail = new Mail();
        $mail
            ->setToUSer($this->getToUser())
            ->setSubject($this->getSubject())
            ->setTemplate(
                $this->template,
                $this->getContext()
            )
            ->send();
    }

}