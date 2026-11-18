<?php
/**
 * Class IdentityLinked
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

/**
 * Class IdentityLinked
 *
 * A provider's account (Google...) was linked to the user's account: if it wasn't them, they know what to do
 *
 * @package Core\Message
 */
class IdentityLinked extends Message
{

    /** @inheritdoc  */
    protected string $template = 'emails/users.identity-linked';

    /** @var string The provider's label, f.e. Google */
    private $provider = '';

    /**
     * @param string $provider The provider's label, f.e. Google
     *
     * @return $this
     */
    public function setProvider(string $provider): self
    {
        $this->provider = $provider;
        return $this;
    }

    /** @inheritdoc  */
    protected function getSubject(): string
    {
        return sprintf(_('%s: %s is now linked to your account'), \Core\Env::getName(), $this->provider);
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        $base = \Core\Request::baseUrl($this->getRequest());

        return [
            'provider'                 => $this->provider,
            'profile_link'             => $base . '/views/users/current#connected-accounts',
            'forgotten_password_link'  => $base . '/views/users/forgotten-password',
        ];
    }

}
