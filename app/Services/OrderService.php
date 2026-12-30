<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const TAKEAWAY_CUP_FEE = 3000;

    public function createOrder(array $data, ?int $cashierId = null): Order
    {
        return DB::transaction(function () use ($data, $cashierId) {
            $orderType = $data['order_type'];
            $tableNumber = $orderType === 'dine_in' ? ($data['table_number'] ?? null) : null;

            $menuIds = collect($data['items'])->pluck('menu_item_id')->unique()->all();
            $menuMap = MenuItem::whereIn('id', $menuIds)->get()->keyBy('id');

            $subtotal = 0;
            $takeawayFee = 0;
            $preparedItems = [];

            foreach ($data['items'] as $idx => $entry) {
                /** @var MenuItem|null $menu */
                $menu = $menuMap->get((int) $entry['menu_item_id']);
                if (! $menu || ! $menu->is_available) {
                    $name = $menu?->name ?? 'Menu pilihan';
                    throw ValidationException::withMessages([
                        "items.{$idx}" => "Maaf, {$name} sedang habis / tidak tersedia saat ini.",
                    ]);
                }

                $qty = max(1, (int) $entry['quantity']);
                $unitPrice = $menu->price;
                $selectedVariant = null;

                if (! empty($entry['variant_name']) && is_array($menu->variants)) {
                    foreach ($menu->variants as $variant) {
                        if (($variant['name'] ?? null) === $entry['variant_name']) {
                            $selectedVariant = $variant['name'];
                            $unitPrice += (int) ($variant['price_delta'] ?? 0);
                            break;
                        }
                    }
                }

                $selectedAddons = [];
                if (! empty($entry['addons']) && is_array($entry['addons']) && is_array($menu->addons)) {
                    $addonCatalog = collect($menu->addons)->keyBy('name');
                    foreach ($entry['addons'] as $addonName) {
                        if ($addonCatalog->has($addonName)) {
                            $addon = $addonCatalog->get($addonName);
                            $addonPrice = (int) ($addon['price'] ?? 0);
                            $unitPrice += $addonPrice;
                            $selectedAddons[] = ['name' => $addon['name'], 'price' => $addonPrice];
                        }
                    }
                }

                $cupFeePerUnit = ($orderType === 'take_away' && $menu->has_takeaway_cup_fee)
                    ? self::TAKEAWAY_CUP_FEE
                    : 0;

                $lineFoodSubtotal = $unitPrice * $qty;
                $lineCupFee = $cupFeePerUnit * $qty;

                $subtotal += $lineFoodSubtotal;
                $takeawayFee += $lineCupFee;

                $preparedItems[] = [
                    'menu_item_id' => $menu->id,
                    'item_name' => $menu->name,
                    'variant_name' => $selectedVariant,
                    'addons' => $selectedAddons ?: null,
                    'spice_level' => $menu->supports_spice_level ? ($entry['spice_level'] ?? 'Level 2 (Sedang)') : null,
                    'unit_price' => $unitPrice,
                    'takeaway_fee_per_unit' => $cupFeePerUnit,
                    'quantity' => $qty,
                    'subtotal' => $lineFoodSubtotal + $lineCupFee,
                    'notes' => $entry['notes'] ?? null,
                ];
            }

            $totalAmount = $subtotal + $takeawayFee;
            $source = $data['source'] ?? 'customer_web';
            $initialStatus = $data['status'] ?? Order::STATUS_PENDING;
            $paymentStatus = $data['payment_status'] ?? 'unpaid';
            $cashReceived = isset($data['cash_received']) ? (int) $data['cash_received'] : null;
            $changeAmount = null;

            if ($paymentStatus === 'paid' && ($data['payment_method'] ?? 'tunai') === 'tunai' && $cashReceived !== null) {
                $changeAmount = max(0, $cashReceived - $totalAmount);
            }

            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => $data['customer_phone'] ?? null,
                'order_type' => $orderType,
                'table_number' => $tableNumber,
                'source' => $source,
                'status' => $initialStatus,
                'payment_method' => $data['payment_method'] ?? 'tunai',
                'payment_status' => $paymentStatus,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'subtotal' => $subtotal,
                'takeaway_fee' => $takeawayFee,
                'total_amount' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'cashier_id' => $cashierId,
                'accepted_at' => in_array($initialStatus, [Order::STATUS_DIPROSES, Order::STATUS_SIAP, Order::STATUS_SELESAI], true) ? now() : null,
                'ready_at' => in_array($initialStatus, [Order::STATUS_SIAP, Order::STATUS_SELESAI], true) ? now() : null,
                'completed_at' => $initialStatus === Order::STATUS_SELESAI ? now() : null,
            ]);

            foreach ($preparedItems as $line) {
                $order->items()->create($line);
            }

            if ($tableNumber && $initialStatus !== Order::STATUS_SELESAI) {
                DiningTable::where('number', $tableNumber)->update([
                    'status' => 'occupied',
                    'current_order_id' => $order->id,
                ]);
                RealtimePulse::emit('tables', 'table.updated', ['table_number' => $tableNumber]);
            }

            $payload = $order->toRealtimePayload();
            RealtimePulse::emit('orders', 'order.created', $payload);

            return $order;
        });
    }

    private function generateOrderCode(): string
    {
        $nextNumber = 1000 + ((int) Order::max('id')) + 1;
        $code = 'DM-' . $nextNumber;

        while (Order::where('order_code', $code)->exists()) {
            $nextNumber++;
            $code = 'DM-' . $nextNumber;
        }

        return $code;
    }
}
