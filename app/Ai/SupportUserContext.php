<?php

namespace App\Ai;

use App\Models\Kitchen;
use App\Models\Order;
use App\Models\User;
use App\Models\UserKitchen;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * What the support assistant may know about the user it's talking to:
 * their own account, kitchens and orders only, read-only, as plain text
 * for the prompt. Recent records only, to keep the prompt (and the bill)
 * small.
 */
class SupportUserContext
{
    private const RECENT = 5;

    public function __construct(protected User $user) {}

    public function render(): string
    {
        return collect([
            $this->account(),
            $this->kitchens(),
            $this->staffOn(),
            $this->ordersPlaced(),
        ])
            ->filter()
            ->implode("\n\n");
    }

    private function account(): string
    {
        $user = $this->user;

        return collect([
            '## Account',
            "- Name: {$user->name}",
            // created_at has a display accessor on User, so read the raw value.
            '- Joined: ' . $this->date($user->getRawOriginal('created_at')),
            '- Phone number on profile: ' . ($user->phone ? 'yes' : 'no'),
            '- Signs in with Google: ' . ($user->google_id ? 'yes' : 'no'),
        ])
            ->implode("\n");
    }

    private function kitchens(): ?string
    {
        return $this->section(
            'Kitchens the user owns',
            $this->user
                ->kitchens()
                ->withCount(['menuItems', 'orders'])
                ->latest()
                ->limit(self::RECENT)
                ->get()
                ->map(fn (Kitchen $kitchen) => sprintf(
                    '%s (%s): %s, %d menu items, %d orders in total, %d still open, offers %s, delivery fee KES %s, storefront %s',
                    $kitchen->name,
                    $kitchen->location,
                    match (true) {
                        ! $kitchen->is_open => 'switched off, so customers can\'t order',
                        $kitchen->isOpenNow() => 'open now',
                        default => 'closed now by its opening hours',
                    },
                    $kitchen->menu_items_count,
                    $kitchen->orders_count,
                    $kitchen->orders()
                        ->open()
                        ->count(),
                    implode(' and ', $kitchen->fulfilments()),
                    $kitchen->delivery_fee,
                    url("/customer/kitchens/{$kitchen->slug}"),
                ))
                ->all(),
        );
    }

    private function staffOn(): ?string
    {
        return $this->section(
            "Other people's kitchens the user is staff on",
            $this->user
                ->userKitchens()
                ->with(['kitchen', 'roles'])
                ->limit(self::RECENT)
                ->get()
                ->filter(fn (UserKitchen $userKitchen) => $userKitchen->kitchen !== null)
                ->map(fn (UserKitchen $userKitchen) => sprintf(
                    '%s, role: %s',
                    $userKitchen->kitchen->name,
                    $userKitchen->roles
                        ->pluck('name')
                        ->implode(', ') ?: 'none',
                ))
                ->all(),
        );
    }

    private function ordersPlaced(): ?string
    {
        return $this->section(
            'Recent orders the user placed as a customer',
            Order::query()
                ->placedBy($this->user)
                ->with('kitchen')
                ->latest()
                ->limit(self::RECENT)
                ->get()
                ->map(fn (Order $order) => sprintf(
                    '%s: %s from %s, KES %s, %s, status %s',
                    $this->date($order->getRawOriginal('created_at')),
                    $order->reference(),
                    $order->kitchen?->name ?? 'a deleted kitchen',
                    $order->total,
                    $order->payment_method === 'mpesa' ? 'M-Pesa' : 'cash',
                    str_replace('_', ' ', $order->status),
                ))
                ->all(),
        );
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function section(string $title, array $lines): ?string
    {
        if ($lines === []) {
            return null;
        }

        return collect($lines)
            ->map(fn (string $line) => "- {$line}")
            ->prepend("## {$title}")
            ->implode("\n");
    }

    private function date(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return 'unknown';
        }

        return Carbon::parse($date)
            ->timezone('Africa/Nairobi')
            ->format('D j M Y, g:ia');
    }
}
