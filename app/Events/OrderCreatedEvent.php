<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A customer placed an order. Broadcast to the store's live order queue.
 */
class OrderCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel("store.{$this->order->store_id}")];
    }

    public function broadcastAs(): string
    {
        return "order.created";
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            "id" => $this->order->id,
            "reference" => $this->order->reference(),
            "customerName" => $this->order->customer_name,
            "fulfilment" => $this->order->fulfilment,
            "houseNumber" => $this->order->house_number,
            "total" => (float) $this->order->total,
        ];
    }
}
