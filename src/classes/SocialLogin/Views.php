<?php
/**
 * Class Views
 *
 * @package SocialLogin
 */
declare(strict_types=1);

namespace SocialLogin;

use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Class Views
 *
 * What the pages show of the social login: the sign in and sign up buttons, My Profile's connected accounts, and the
 * outcome of a flow (`?social_error=`, `?social_linked=`)
 *
 * @package SocialLogin
 */
final class Views
{

    /**
     * The sign in and sign up pages: the providers' buttons (with back_uri), and the error of a failed flow
     *
     * @param Request $request
     *
     * @return array `social_providers` [name, label, url], `social_error`
     */
    public static function signIn(Request $request): array
    {
        $backUri = ViewsController::backUri($request->getQueryParams()['back_uri'] ?? null);
        $query = $backUri !== null ? '?' . http_build_query(['back_uri' => $backUri], '', '&', PHP_QUERY_RFC3986) : '';

        $providers = [];
        foreach (Providers::configured() as $provider) {
            $providers[] = [
                'name'  => $provider->getName(),
                'label' => $provider->getLabel(),
                'url'   => '/views/users/auth/' . $provider->getName() . $query,
            ];
        }

        return ['social_providers' => $providers, 'social_error' => self::error($request)];
    }

    /**
     * My Profile: the providers, linked or not, and the outcome of a link
     *
     * @param Request $request
     * @param \PDO $db
     * @param \Users\Entity $user
     *
     * @return array `social_accounts` [name, label, identity|null, link_url], `social_error`, `social_linked`,
     *               `has_password`
     */
    public static function profile(Request $request, \PDO $db, \Users\Entity $user): array
    {
        $identities = (new Mapper($db))->getByUserId($user->getId());

        $accounts = [];
        foreach (Providers::configured() as $name => $provider) {
            $accounts[$name] = [
                'name'     => $name,
                'label'    => $provider->getLabel(),
                'identity' => $identities[$name] ?? null,
                'link_url' => '/views/users/auth/' . $name . '?mode=' . Transaction::MODE_LINK,
            ];
        }
        //--- Linked to a provider not offered anymore: still shown, to unlink it
        foreach (array_diff_key($identities, $accounts) as $name => $identity) {
            $accounts[$name] = ['name' => $name, 'label' => Providers::label($name), 'identity' => $identity, 'link_url' => null];
        }

        $linked = (string) ($request->getQueryParams()['social_linked'] ?? '');

        return [
            'social_accounts' => array_values($accounts),
            'social_error'    => self::error($request),
            'social_linked'   => isset($identities[$linked])
                ? sprintf(_('%s is now linked to your account: you can sign in with it.'), Providers::label($linked))
                : null,
            'has_password'    => $user->hasPassword(),
        ];
    }

    /**
     * The message of a failed flow, if any
     *
     * @param Request $request
     *
     * @return string|null
     */
    private static function error(Request $request): ?string
    {
        $params = $request->getQueryParams();
        $reason = (string) ($params['social_error'] ?? '');
        if (!in_array($reason, Exception::REASONS, true)) {
            return null;
        }
        $label = Providers::label(preg_replace('/[^a-z]/', '', (string) ($params['provider'] ?? '')) ?: 'provider');

        return match ($reason) {
            Exception::CANCELLED        => sprintf(_('The sign in with %s was cancelled.'), $label),
            Exception::EMAIL_MISSING    => sprintf(_('%s did not share your email: SmileAgile needs it.'), $label),
            Exception::EMAIL_UNVERIFIED => sprintf(_('Your %s email is not verified: sign up with your email and a password instead.'), $label),
            Exception::ACCOUNT_EXISTS   => sprintf(_('An account already uses this email: sign in with your password, then connect %s from My Profile.'), $label),
            Exception::LINKED_ELSEWHERE => sprintf(_('This %s account is already linked to another SmileAgile account.'), $label),
            Exception::ALREADY_LINKED   => sprintf(_('Another %s account is already linked to your SmileAgile account.'), $label),
            default                     => sprintf(_('The sign in with %s failed, please try again.'), $label),
        };
    }

}
