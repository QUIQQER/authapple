<?php

/**
 * This file contains QUI\Apple
 */

namespace QUI\Apple;

use QUI;
use QUI\Exception;
use QUI\Interfaces\Users\User;
use QUI\Users\AbstractAuthenticator;
use QUI\Users\Auth\LoginContentSecurityPolicyProviderInterface;
use QUI\Locale;

/**
 * Class Auth
 *
 * Authentication handler for Apple authentication
 */
class Auth extends AbstractAuthenticator implements LoginContentSecurityPolicyProviderInterface
{
    protected QUI\Interfaces\Users\User | null $User = null;

    /**
     * @param array<string, mixed>|int|string|User|null $user
     */
    public function __construct(array | int | string | User | null $user = '')
    {
        if (!empty($user) && is_string($user)) {
            try {
                $this->User = QUI::getUsers()->getUserByName($user);
            } catch (\Exception) {
                $this->User = QUI::getUsers()->getNobody();
            }
        }
    }

    public function isSecondaryAuthentication(): bool
    {
        return false;
    }

    /**
     * @param array<string, mixed>|int|string $authParams
     * @throws Exception
     */
    public function auth(array | int | string $authParams): bool
    {
        if (!is_array($authParams) || !isset($authParams['token'])) {
            throw new QUI\Exception([
                'quiqqer/authapple',
                'exception.auth.wrong.data'
            ], 401);
        }

        $token = $authParams['token'];
        Apple::validateAccessToken($token);

        if (!Apple::existsQuiqqerAccount($token)) {
            throw new Exception('Apple user does not exist in QUIQQER', 401);
        }

        $userData = Apple::getProfileData($token);
        $appleSub = $userData['sub'] ?? null;
        $Users = QUI::getUsers();

        if (empty($appleSub)) {
            throw new Exception('Apple user does not exist in QUIQQER', 401);
        }

        $connectionProfile = Apple::getConnectedAccountByToken($token);

        if ($connectionProfile === false || empty($connectionProfile['userId'])) {
            throw new Exception('Apple user does not exist in QUIQQER', 401);
        }

        try {
            $User = $Users->get($connectionProfile['userId']);
            // Apple::connectQuiqqerAccount($User->getUUID(), $token, false);

            if (is_null($this->User)) {
                $this->User = $User;
            }
        } catch (QUI\Exception) {
            throw new Exception('Apple user does not exist in QUIQQER', 401);
        }

        return true;
    }

    public function getUser(): User
    {
        if ($this->User === null) {
            return QUI::getUsers()->getNobody();
        }

        return $this->User;
    }

    public function getTitle(?Locale $Locale = null): string
    {
        if (is_null($Locale)) {
            $Locale = QUI::getLocale();
        }

        return $Locale->get('quiqqer/authapple', 'authapple.title');
    }

    public function getDescription(?Locale $Locale = null): string
    {
        if (is_null($Locale)) {
            $Locale = QUI::getLocale();
        }

        return $Locale->get('quiqqer/authapple', 'authapple.description');
    }

    public static function getLoginControl(): ?QUI\Control
    {
        return new QUI\Apple\Controls\Button();
    }

    /**
     * @return array<string, list<string>>
     */
    public static function getLoginContentSecurityPolicySources(): array
    {
        return [
            'script-src' => ['https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js']
        ];
    }

    public function getIcon(): string
    {
        return 'fa fa-brands fa-apple';
    }
}
