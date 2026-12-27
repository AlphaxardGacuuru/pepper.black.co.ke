<?php

namespace App\Enums;

/**
 * The notifications a user chooses channels for in Settings > Notifications:
 * in the app (the bell), as a push notification, or by email. Anything not
 * listed here (order receipts, account security, support replies, job
 * failure alerts) always goes out the way it's sent.
 *
 * The value is what unsubscribe links carry, so it never changes.
 */
enum NotificationCategory: string
{
    case NEW_ORDER = 'new-order';
    case REFERRAL_SIGNUP = 'referral-signup';
    case ORDER_UPDATES = 'order-updates';

    /**
     * The channels a category can arrive on, as stored in
     * users.notification_preferences.
     */
    public const CHANNELS = ['in_app', 'push', 'email'];

    /**
     * The heading it sits under on the settings page.
     */
    public function group(): string
    {
        return match ($this) {
            self::NEW_ORDER => 'Orders',
            self::REFERRAL_SIGNUP => 'Referrals',
            self::ORDER_UPDATES => 'Your orders',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NEW_ORDER => 'New orders',
            self::REFERRAL_SIGNUP => 'Referral signups',
            self::ORDER_UPDATES => 'Order updates',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::NEW_ORDER => 'Someone orders from one of your stores.',
            self::REFERRAL_SIGNUP => 'Someone joins using your referral link.',
            self::ORDER_UPDATES => 'Your order is being prepared, on its way, delivered or cancelled.',
        };
    }

    /**
     * Whose it is: "admin" for people running a store, "customer" for
     * people ordering. Each sees only their own portal's on the settings page.
     */
    public function portal(): string
    {
        return match ($this) {
            self::NEW_ORDER, self::REFERRAL_SIGNUP => 'admin',
            self::ORDER_UPDATES => 'customer',
        };
    }

    /**
     * Until the user changes it: in the app and by push, never by email.
     *
     * @return array<string, bool>
     */
    public function defaults(): array
    {
        return ['in_app' => true, 'push' => true, 'email' => false];
    }

    /**
     * Channels that can't be turned off: push for new orders, so a store
     * never misses one.
     *
     * @return array<int, string>
     */
    public function lockedChannels(): array
    {
        return $this === self::NEW_ORDER ? ['push'] : [];
    }
}
