<?php

namespace App\Ai;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Models\UserStore;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * What the support assistant may know about the user it's talking to:
 * their own account, stores and orders only, read-only, as plain text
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
            $this->stores(),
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

    private function stores(): ?string
    {
        return $this->section(
            'Stores the user owns',
            $this->user
                ->stores()
                ->withCount(['menuItems', 'orders'])
                ->latest()
                ->limit(self::RECENT)
                ->get()
                ->map(fn (Store $store) => sprintf(
                    '%s (%s): %s, %d menu items, %d orders in total, %d still open, offers %s, delivery fee KES %s, storefront %s',
                    $store->name,
                    $store->location,
                    match (true) {
                        ! $store->is_open => 'switched off, so customers can\'t order',
                        $store->isOpenNow() => 'open now',
                        default => 'closed now by its opening hours',
                    },
                    $store->menu_items_count,
                    $store->orders_count,
                    $store->orders()
                        ->open()
                        ->count(),
                    implode(' and ', $store->fulfilments()),
                    $store->delivery_fee,
                    url("/customer/stores/{$store->slug}"),
                ))
                ->all(),
        );
    }

    private function staffOn(): ?string
    {
        return $this->section(
            "Other people's stores the user is staff on",
            $this->user
                ->userStores()
                ->with(['store', 'roles'])
                ->limit(self::RECENT)
                ->get()
                ->filter(fn (UserStore $userStore) => $userStore->store !== null)
                ->map(fn (UserStore $userStore) => sprintf(
                    '%s, role: %s',
                    $userStore->store->name,
                    $userStore->roles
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
                ->with('store')
                ->latest()
                ->limit(self::RECENT)
                ->get()
                ->map(fn (Order $order) => sprintf(
                    '%s: %s from %s, KES %s, %s, status %s',
                    $this->date($order->getRawOriginal('created_at')),
                    $order->reference(),
                    $order->store?->name ?? 'a deleted store',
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
