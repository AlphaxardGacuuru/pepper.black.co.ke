<?php

namespace App\Enums;

/**
 * The optional email categories a user can turn off. Anything not listed here
 * (order updates to customers, account security, job failure alerts) is
 * transactional and always emailed.
 *
 * Turning a category off only drops the mail channel; the in-app (database)
 * and web push notifications still go out.
 */
enum EmailNotificationCategory: string
{
    case NEW_ORDER = 'new-order';
    case REFERRAL_SIGNUP = 'referral-signup';

    /**
     * The users.settings key that stores this preference.
     */
    public function settingsKey(): string
    {
        return match ($this) {
            self::NEW_ORDER => 'newOrderNotification',
            self::REFERRAL_SIGNUP => 'referralSignupNotification',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NEW_ORDER => 'new order',
            self::REFERRAL_SIGNUP => 'referral signup',
        };
    }

    /**
     * Platform summaries only the super admin receives (and may change).
     */
    public function isSuperAdminOnly(): bool
    {
        return false;
    }

    /**
     * @return array<int, string>
     */
    public static function settingsKeys(): array
    {
        return array_map(fn (self $category) => $category->settingsKey(), self::cases());
    }
}
