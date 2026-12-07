<?php

namespace App\Traits;

use App\Models\Order;
use App\Models\OrderStatusLog;

trait LogsOrderActivity
{
    protected function recordOrderStatusLog(
        Order $order,
        ?string $oldStatus,
        string $newStatus,
        string $actorRole,
        ?int $actorId = null,
        ?string $note = null
    ): OrderStatusLog {
        return OrderStatusLog::create([
            'order_id' => $order->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'actor_role' => $actorRole,
            'actor_id' => $actorId,
            'timestamp' => now(),
            'note' => $note,
        ]);
    }
}
