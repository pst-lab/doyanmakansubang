<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\RealtimePulse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RealtimeController extends Controller
{
    public function customerPulse(Request $request): JsonResponse
    {
        $afterId = max(0, (int) $request->query('after_id', 0));
        $codes = collect(explode(',', (string) $request->query('codes', '')))
            ->map(fn ($c) => strtoupper(trim($c)))
            ->filter()
            ->take(5)
            ->values()
            ->all();

        $events = RealtimePulse::eventsSince($afterId, ['orders', 'menu', 'tables']);
        $latestId = $events !== [] ? (int) end($events)['id'] : max($afterId, RealtimePulse::latestEventId());

        $trackedOrders = [];
        if ($codes !== []) {
            $trackedOrders = Order::with('items')
                ->whereIn('order_code', $codes)
                ->get()
                ->map->toRealtimePayload()
                ->values()
                ->all();
        }

        return response()->json([
            'latest_event_id' => $latestId,
            'events' => $events,
            'kitchen' => RealtimePulse::kitchenQueueStats(),
            'public_board' => RealtimePulse::publicQueueBoard(),
            'menu_availability' => MenuItem::pluck('is_available', 'id'),
            'occupied_tables' => DiningTable::where('status', 'occupied')->pluck('number')->values()->all(),
            'tracked_orders' => $trackedOrders,
            'server_time' => now()->format('H:i:s'),
        ]);
    }

    public function kasirFeed(Request $request): JsonResponse
    {
        $afterId = max(0, (int) $request->query('after_id', 0));
        $events = RealtimePulse::eventsSince($afterId);
        $snapshot = RealtimePulse::kasirSnapshot();
        $snapshot['events'] = $events;
        $snapshot['menu_availability'] = MenuItem::pluck('is_available', 'id');

        return response()->json($snapshot);
    }

    public function adminFeed(Request $request): JsonResponse
    {
        $afterId = max(0, (int) $request->query('after_id', 0));
        $events = RealtimePulse::eventsSince($afterId);
        $snapshot = RealtimePulse::adminAnalyticsSnapshot();
        $snapshot['events'] = $events;

        return response()->json($snapshot);
    }
}
