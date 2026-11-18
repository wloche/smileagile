<?php
/**
 * Class Post
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

use Core\Exception\Runtime;
use Messages\Entity;

/**
 * Class Post
 * @package Core\Message
 */
class Post extends Message
{

    /** @inheritdoc  */
    protected string $template = 'emails/generic-message';
    /** @var Entity Message */
    private $message;

    /** @inheritdoc
     * @throws Runtime
     */
    protected function getSubject(): string
    {
        if ($this->message === null) {
            throw new Runtime('Message has to be set');
        }
        return \Core\Env::getName() . ': ' . $this->message->getSubject();
    }

    /**
     * Set the message to send
     * @param Entity $message
     * @return self
     */
    public function setMessage(Entity $message): self
    {
        $this->message = $message;
        return $this;
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        if ($this->message === null) {
            throw new Runtime('Message has to be set');
        }
        return [
            'body' => $this->message->getBody()
        ];
    }

}