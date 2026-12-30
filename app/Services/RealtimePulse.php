<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RealtimeEvent;
use Illuminate\Support\Facades\DB;

class RealtimePulse
{
    public static function emit(string $channel, string $eventName, array $payload): RealtimeEvent
    {
        $event = RealtimeEvent::create([
            'channel' => $channel,
            'event_name' => $eventName,
            'payload' => $payload,
            'created_at' => now(),
        ]);

        // Keep realtime_events table compact so queries remain < 2ms.
        $cutoffId = $event->id - 400;
        if ($cutoffId > 0 && $event->id % 25 === 0) {
            RealtimeEvent::where('id', '<', $cutoffId)->delete();
        }

        return $event;
    }

    public static function latestEventId(): int
    {
        return (int) (RealtimeEvent::max('id') ?? 0);
    }

    public static function eventsSince(int $afterId, ?array $channels = null): array
    {
        $query = RealtimeEvent::where('id', '>', $afterId)->orderBy('id');

        if ($channels !== null && $channels !== []) {
            $query->whereIn('channel', $channels);
        }

        return $query->limit(50)->get()->map(fn (RealtimeEvent $ev) => [
            'id' => $ev->id,
            'channel' => $ev->channel,
            'event' => $ev->event_name,
            'payload' => $ev->payload,
            'created_at' => $ev->created_at?->toIso8601String(),
        ])->all();
    }

    public static function kitchenQueueStats(): array
    {
        $activeCount = Order::whereIn('status', [Order::STATUS_PENDING, Order::STATUS_DIPROSES])->count();
        $readyCount = Order::where('status', Order::STATUS_SIAP)->count();

        return [
            'active_queue' => $activeCount,
            'ready_count' => $readyCount,
            'estimated_minutes' => max(8, min(35, 8 + ($activeCount * 3))),
        ];
    }

    public static function publicQueueBoard(): array
    {
        return Order::whereIn('status', [Order::STATUS_PENDING, Order::STATUS_DIPROSES, Order::STATUS_SIAP])
            ->orderByRaw("CASE status WHEN 'siap' THEN 1 WHEN 'diproses' THEN 2 WHEN 'pending' THEN 3 ELSE 4 END")
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(function (Order $order) {
                $firstName = strtok(trim($order->customer_name), ' ') ?: $order->customer_name;

                return [
                    'order_code' => $order->order_code,
                    'display_name' => $firstName,
                    'order_type' => $order->order_type,
                    'table_number' => $order->table_number,
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'created_time' => $order->created_at?->format('H:i'),
                ];
            })
            ->values()
            ->all();
    }

    public static function kasirSnapshot(): array
    {
        $activeOrders = Order::with(['items', 'cashier:id,name'])
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_DIPROSES, Order::STATUS_SIAP])
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'diproses' THEN 2 WHEN 'siap' THEN 3 ELSE 4 END")
            ->orderBy('created_at')
            ->get()
            ->map->toRealtimePayload()
            ->values()
            ->all();

        $recentCompleted = Order::with(['items', 'cashier:id,name'])
            ->whereIn('status', [Order::STATUS_SELESAI, Order::STATUS_DIBATALKAN])
            ->whereDate('created_at', today())
            ->latest('updated_at')
            ->limit(15)
            ->get()
            ->map->toRealtimePayload()
            ->values()
            ->all();

        $tables = DiningTable::with('currentOrder:id,order_code,customer_name,status,total_amount,payment_status')
            ->orderBy('number')
            ->get()
            ->map(fn (DiningTable $table) => [
                'id' => $table->id,
                'number' => $table->number,
                'label' => $table->label,
                'capacity' => $table->capacity,
                'status' => $table->status,
                'current_order' => $table->currentOrder ? [
                    'id' => $table->currentOrder->id,
                    'order_code' => $table->currentOrder->order_code,
                    'customer_name' => $table->currentOrder->customer_name,
                    'status' => $table->currentOrder->status,
                    'total_amount' => $table->currentOrder->total_amount,
                    'payment_status' => $table->currentOrder->payment_status,
                ] : null,
            ])
            ->values()
            ->all();

        $todayPaid = Order::whereDate('created_at', today())
            ->where('payment_status', 'paid')
            ->where('status', '!=', Order::STATUS_DIBATALKAN);

        return [
            'latest_event_id' => self::latestEventId(),
            'active_orders' => $activeOrders,
            'recent_completed' => $recentCompleted,
            'tables' => $tables,
            'stats' => [
                'pending' => Order::where('status', Order::STATUS_PENDING)->count(),
                'diproses' => Order::where('status', Order::STATUS_DIPROSES)->count(),
                'siap' => Order::where('status', Order::STATUS_SIAP)->count(),
                'today_orders' => Order::whereDate('created_at', today())->where('status', '!=', Order::STATUS_DIBATALKAN)->count(),
                'today_revenue' => (int) $todayPaid->sum('total_amount'),
                'sold_out_count' => MenuItem::where('is_available', false)->count(),
            ],
            'server_time' => now()->format('H:i:s'),
        ];
    }

    public static function adminAnalyticsSnapshot(): array
    {
        $todayQuery = Order::whereDate('created_at', today())->where('status', '!=', Order::STATUS_DIBATALKAN);
        $paidToday = (clone $todayQuery)->where('payment_status', 'paid');

        $todayRevenue = (int) $paidToday->sum('total_amount');
        $todayOrdersCount = (int) $todayQuery->count();
        $avgTicket = $todayOrdersCount > 0 ? (int) round($todayRevenue / max(1, (clone $todayQuery)->where('payment_status', 'paid')->count())) : 0;

        $categoryRevenue = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('menu_items', 'order_items.menu_item_id', '=', 'menu_items.id')
            ->leftJoin('categories', 'menu_items.category_id', '=', 'categories.id')
            ->whereDate('orders.created_at', today())
            ->where('orders.status', '!=', Order::STATUS_DIBATALKAN)
            ->selectRaw("COALESCE(categories.name, 'Lainnya') as category_name, COALESCE(categories.accent_color, '#DB2777') as color, SUM(order_items.subtotal) as revenue, SUM(order_items.quantity) as qty")
            ->groupBy('category_name', 'color')
            ->orderByDesc('revenue')
            ->get()
            ->all();

        $topItems = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereDate('orders.created_at', today())
            ->where('orders.status', '!=', Order::STATUS_DIBATALKAN)
            ->selectRaw('order_items.item_name, SUM(order_items.quantity) as total_qty, SUM(order_items.subtotal) as total_sales')
            ->groupBy('order_items.item_name')
            ->orderByDesc('total_qty')
            ->limit(6)
            ->get()
            ->all();

        $latestOrders = Order::with('items')
            ->latest()
            ->limit(10)
            ->get()
            ->map->toRealtimePayload()
            ->values()
            ->all();

        return [
            'latest_event_id' => self::latestEventId(),
            'kpis' => [
                'today_revenue' => $todayRevenue,
                'today_orders' => $todayOrdersCount,
                'avg_ticket' => $avgTicket,
                'active_kitchen' => Order::whereIn('status', [Order::STATUS_PENDING, Order::STATUS_DIPROSES, Order::STATUS_SIAP])->count(),
                'available_menus' => MenuItem::where('is_available', true)->count(),
                'total_menus' => MenuItem::count(),
            ],
            'category_revenue' => $categoryRevenue,
            'top_items' => $topItems,
            'latest_orders' => $latestOrders,
            'server_time' => now()->format('H:i:s'),
        ];
    }
}
