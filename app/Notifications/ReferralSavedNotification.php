<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Referral;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Notifications\Messages\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a referrer someone signed up through them. Optional (the
 * "referral signup" email category).
 */
class ReferralSavedNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(public Referral $referral) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return $this->channelsFor($notifiable, NotificationCategory::REFERRAL_SIGNUP);
    }

    protected function bodyLine(): string
    {
        return 'Your referral ' . $this->referral->referee->name . ' has created an account.';
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->from("al@pepper.black.co.ke", "Alphaxard from Black Pepper")
            ->subject('Referral Saved')
            ->greeting('Congratulations ' . $notifiable->name . ',')
            ->line('Your Referral ' . $this->referral->referee->name . ' has successfully created an Account!')
            ->line('You can now view their details in the referral list.')
            ->action('View', url('/settings/referrals'))
            ->line('Thank you for choosing Black Pepper!');

        return $this->withUnsubscribe($message, $notifiable, NotificationCategory::REFERRAL_SIGNUP);
    }

    /**
     * @return array<string, string>
     */
    public function toArray($notifiable): array
    {
        return [
            "url" => "/settings/referrals",
            "from" => $this->referral->referee->name,
            "message" => $this->bodyLine(),
        ];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return $this->pushMessage('New referral', $this->bodyLine(), '/settings/referrals')
            ->turnOffAction($notifiable, NotificationCategory::REFERRAL_SIGNUP);
    }
}
