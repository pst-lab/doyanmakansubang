<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\RealtimePulse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerMenuController extends Controller
{
    public function index(): View
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->with(['menuItems' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->get();

        $tables = DiningTable::orderBy('number')->get();
        $kitchenStats = RealtimePulse::kitchenQueueStats();
        $latestEventId = RealtimePulse::latestEventId();

        return view('customer.menu', [
            'categories' => $categories,
            'tables' => $tables,
            'kitchenStats' => $kitchenStats,
            'publicBoard' => RealtimePulse::publicQueueBoard(),
            'latestEventId' => $latestEventId,
        ]);
    }

    public function storeOrder(Request $request, OrderService $orderService): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:80'],
            'customer_phone' => ['nullable', 'regex:/^[0-9]+$/', 'max:15'],
            'order_type' => ['required', 'in:dine_in,take_away'],
            'table_number' => ['nullable', 'required_if:order_type,dine_in', 'string', 'max:10'],
            'payment_method' => ['required', 'in:tunai,qris,transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.variant_name' => ['nullable', 'string', 'max:100'],
            'items.*.addons' => ['nullable', 'array'],
            'items.*.addons.*' => ['string', 'max:100'],
            'items.*.spice_level' => ['nullable', 'string', 'max:40'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ], [
            'customer_name.required' => 'Nama pemesan wajib diisi agar dapur tidak tertukar.',
            'table_number.required_if' => 'Pilih nomor meja Anda untuk pesanan Makan di Tempat.',
            'items.required' => 'Keranjang masih kosong. Pilih menu terlebih dahulu.',
        ]);

        if ($validated['order_type'] === 'dine_in') {
            $table = DiningTable::where('number', $validated['table_number'])->first();
            if (! $table) {
                throw ValidationException::withMessages([
                    'table_number' => 'Nomor meja tidak valid. Silakan pilih meja yang tersedia.',
                ]);
            }
            if ($table->status === 'occupied') {
                throw ValidationException::withMessages([
                    'table_number' => "Meja {$table->number} sedang terisi. Silakan pilih meja lain yang masih kosong.",
                ]);
            }
        }

        $order = $orderService->createOrder([
            ...$validated,
            'source' => 'customer_web',
            'status' => Order::STATUS_PENDING,
            'payment_status' => 'unpaid',
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil dikirim ke dapur & kasir!',
            'order' => $order->toRealtimePayload(),
            'track_url' => route('customer.track', ['orderCode' => $order->order_code]),
        ], 201);
    }

    public function trackSearch(Request $request): View
    {
        $code = strtoupper(trim((string) $request->query('kode', '')));
        $order = $code !== '' ? Order::with('items')->where('order_code', $code)->first() : null;

        return view('customer.track', [
            'order' => $order,
            'searchCode' => $code,
            'kitchenStats' => RealtimePulse::kitchenQueueStats(),
            'latestEventId' => RealtimePulse::latestEventId(),
        ]);
    }

    public function track(Request $request, string $orderCode): View|JsonResponse
    {
        $order = Order::with(['items', 'cashier:id,name'])
            ->where('order_code', strtoupper(trim($orderCode)))
            ->firstOrFail();

        if ($request->wantsJson()) {
            return response()->json([
                'order' => $order->toRealtimePayload(),
                'kitchen' => RealtimePulse::kitchenQueueStats(),
                'latest_event_id' => RealtimePulse::latestEventId(),
            ]);
        }

        return view('customer.track', [
            'order' => $order,
            'searchCode' => $order->order_code,
            'kitchenStats' => RealtimePulse::kitchenQueueStats(),
            'latestEventId' => RealtimePulse::latestEventId(),
        ]);
    }
}
