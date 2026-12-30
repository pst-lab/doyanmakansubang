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
use Illuminate\View\View;

class KasirController extends Controller
{
    public function index(): View
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->with(['menuItems' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->get();

        return view('kasir.pos', [
            'snapshot' => RealtimePulse::kasirSnapshot(),
            'categories' => $categories,
        ]);
    }

    public function storeWalkInOrder(Request $request, OrderService $orderService): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:80'],
            'customer_phone' => ['nullable', 'regex:/^[0-9]+$/', 'max:15'],
            'order_type' => ['required', 'in:dine_in,take_away'],
            'table_number' => ['nullable', 'required_if:order_type,dine_in', 'string', 'max:10'],
            'payment_method' => ['required', 'in:tunai,qris,transfer'],
            'mark_paid' => ['nullable', 'boolean'],
            'cash_received' => ['nullable', 'integer', 'min:0'],
            'start_cooking' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.variant_name' => ['nullable', 'string', 'max:100'],
            'items.*.addons' => ['nullable', 'array'],
            'items.*.addons.*' => ['string', 'max:100'],
            'items.*.spice_level' => ['nullable', 'string', 'max:40'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $orderService->createOrder([
            ...$validated,
            'source' => 'kasir_pos',
            'status' => $request->boolean('start_cooking', true) ? Order::STATUS_DIPROSES : Order::STATUS_PENDING,
            'payment_status' => $request->boolean('mark_paid') ? 'paid' : 'unpaid',
        ], $request->user()->id);

        return response()->json([
            'message' => "Pesanan {$order->order_code} berhasil dibuat.",
            'order' => $order->toRealtimePayload(),
        ], 201);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,diproses,siap,selesai,dibatalkan'],
        ]);

        $newStatus = $validated['status'];
        $updates = [
            'status' => $newStatus,
            'cashier_id' => $order->cashier_id ?? $request->user()->id,
        ];

        if ($newStatus === Order::STATUS_DIPROSES && ! $order->accepted_at) {
            $updates['accepted_at'] = now();
        } elseif ($newStatus === Order::STATUS_SIAP) {
            $updates['accepted_at'] = $order->accepted_at ?? now();
            $updates['ready_at'] = $order->ready_at ?? now();
        } elseif ($newStatus === Order::STATUS_SELESAI) {
            $updates['accepted_at'] = $order->accepted_at ?? now();
            $updates['ready_at'] = $order->ready_at ?? now();
            $updates['completed_at'] = now();
        }

        $order->update($updates);
        $this->releaseTableIfFinished($order);

        $payload = $order->fresh()->toRealtimePayload();
        RealtimePulse::emit('orders', 'order.updated', $payload);

        return response()->json([
            'message' => "Status {$order->order_code} diperbarui menjadi {$order->fresh()->status_label}.",
            'order' => $payload,
        ]);
    }

    public function confirmPayment(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'cash_received' => ['nullable', 'integer', 'min:0'],
            'complete_order' => ['nullable', 'boolean'],
        ]);

        // Metode pembayaran selalu mengikuti pilihan pelanggan pada pesanan.
        $method = $order->payment_method;

        if ($method === 'tunai') {
            $cash = (int) ($validated['cash_received'] ?? $order->total_amount);
            if ($cash < $order->total_amount) {
                return response()->json([
                    'message' => 'Uang tunai yang diterima kurang dari total tagihan.',
                ], 422);
            }
            $change = $cash - $order->total_amount;
        } else {
            $cash = $order->total_amount;
            $change = 0;
        }

        $updates = [
            'payment_method' => $method,
            'payment_status' => 'paid',
            'cash_received' => $cash,
            'change_amount' => $change,
            'cashier_id' => $order->cashier_id ?? $request->user()->id,
        ];

        if ($request->boolean('complete_order')) {
            $updates['status'] = Order::STATUS_SELESAI;
            $updates['accepted_at'] = $order->accepted_at ?? now();
            $updates['ready_at'] = $order->ready_at ?? now();
            $updates['completed_at'] = now();
        }

        $order->update($updates);
        $this->releaseTableIfFinished($order);

        $payload = $order->fresh()->toRealtimePayload();
        RealtimePulse::emit('orders', 'order.paid', $payload);

        return response()->json([
            'message' => "Pembayaran {$order->order_code} berhasil dikonfirmasi.",
            'order' => $payload,
        ]);
    }

    public function toggleTable(Request $request, DiningTable $table): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,occupied'],
        ]);

        $table->update([
            'status' => $validated['status'],
            'current_order_id' => $validated['status'] === 'available' ? null : $table->current_order_id,
        ]);

        RealtimePulse::emit('tables', 'table.updated', [
            'table_number' => $table->number,
            'status' => $table->status,
        ]);

        return response()->json([
            'message' => "{$table->label} ditandai " . ($table->status === 'available' ? 'Kosong' : 'Terisi') . '.',
            'table' => $table->fresh(),
        ]);
    }

    public function toggleMenuAvailability(MenuItem $menuItem): JsonResponse
    {
        $menuItem->update([
            'is_available' => ! $menuItem->is_available,
        ]);

        RealtimePulse::emit('menu', 'menu.updated', [
            'menu_item_id' => $menuItem->id,
            'is_available' => $menuItem->is_available,
        ]);

        return response()->json([
            'message' => "{$menuItem->name} sekarang " . ($menuItem->is_available ? 'Tersedia' : 'Habis') . '.',
            'menu_item' => $menuItem->fresh(),
        ]);
    }

    public function receipt(Order $order): View
    {
        $order->load(['items', 'cashier:id,name']);

        return view('kasir.receipt', [
            'order' => $order,
        ]);
    }

    private function releaseTableIfFinished(Order $order): void
    {
        $fresh = $order->fresh();
        if (! $fresh || ! $fresh->table_number) {
            return;
        }

        $shouldRelease = $fresh->status === Order::STATUS_DIBATALKAN
            || ($fresh->status === Order::STATUS_SELESAI && $fresh->payment_status === 'paid');

        if ($shouldRelease) {
            DiningTable::where('number', $fresh->table_number)
                ->where('current_order_id', $fresh->id)
                ->update([
                    'status' => 'available',
                    'current_order_id' => null,
                ]);
            RealtimePulse::emit('tables', 'table.updated', ['table_number' => $fresh->table_number]);
        }
    }
}
