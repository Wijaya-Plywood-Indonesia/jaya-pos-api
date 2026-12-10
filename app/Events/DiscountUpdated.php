<?php

namespace App\Events;

use App\Models\Discount;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DiscountUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $cafeId,
        public int $discountId,
        public string $action, // 'saved' | 'deleted'
        public ?array $discount = null
    ) {}

    public function broadcastOn(): Channel
    {
        // Dipisah per cafe agar kasir cafe lain tidak menerima update promo cafe lain
        return new Channel("discounts.cafe.{$this->cafeId}");
    }

    public function broadcastAs(): string
    {
        return 'discount.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'cafe_id' => $this->cafeId,
            'discount_id' => $this->discountId,
            'discount' => $this->discount,
        ];
    }
}
