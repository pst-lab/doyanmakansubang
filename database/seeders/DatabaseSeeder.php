<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\RealtimePulse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@doyanmakan.test'],
            [
                'name' => 'Owner Admin',
                'username' => 'admin',
                'role' => 'admin',
                'is_active' => true,
                'password' => 'password123',
            ]
        );

        $kasir = User::updateOrCreate(
            ['email' => 'kasir@doyanmakan.test'],
            [
                'name' => 'Rina (Kasir Shift 1)',
                'username' => 'kasir',
                'role' => 'kasir',
                'is_active' => true,
                'password' => 'password123',
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir2@doyanmakan.test'],
            [
                'name' => 'Budi (Kasir Shift 2)',
                'username' => 'kasir2',
                'role' => 'kasir',
                'is_active' => true,
                'password' => 'password123',
            ]
        );

        for ($i = 1; $i <= 12; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            DiningTable::updateOrCreate(
                ['number' => $num],
                [
                    'label' => "Meja {$num}",
                    'capacity' => $i <= 4 ? 2 : ($i <= 10 ? 4 : 6),
                    'status' => 'available',
                ]
            );
        }

        $this->call(MenuSeeder::class);

        if (Order::count() === 0) {
            $hsc = MenuItem::where('slug', 'hot-spicy-chicken-nasi')->first();
            $geprek = MenuItem::where('slug', 'ayam-geprek-sambal-kemangi')->first();
            $pizza = MenuItem::where('slug', 'pizza-beef')->first();
            $squash = MenuItem::where('slug', 'strawberry-squash')->first();
            $corndog = MenuItem::where('slug', 'mozzarella-corn-dog')->first();

            // 1. Completed paid order today (for initial Admin revenue stats)
            if ($pizza && $squash) {
                $doneOrder = Order::create([
                    'order_code' => 'DM-1001',
                    'customer_name' => 'Nadia Putri',
                    'customer_phone' => '081234567890',
                    'order_type' => 'dine_in',
                    'table_number' => '02',
                    'source' => 'customer_web',
                    'status' => Order::STATUS_SELESAI,
                    'payment_method' => 'qris',
                    'payment_status' => 'paid',
                    'subtotal' => 97000,
                    'takeaway_fee' => 0,
                    'total_amount' => 97000,
                    'cashier_id' => $kasir->id,
                    'accepted_at' => now()->subMinutes(45),
                    'ready_at' => now()->subMinutes(30),
                    'completed_at' => now()->subMinutes(15),
                ]);

                OrderItem::create([
                    'order_id' => $doneOrder->id,
                    'menu_item_id' => $pizza->id,
                    'item_name' => $pizza->name,
                    'addons' => [['name' => 'Extra Mozzarella', 'price' => 10000]],
                    'unit_price' => 80000,
                    'quantity' => 1,
                    'subtotal' => 80000,
                ]);
                OrderItem::create([
                    'order_id' => $doneOrder->id,
                    'menu_item_id' => $squash->id,
                    'item_name' => $squash->name,
                    'unit_price' => 17000,
                    'quantity' => 1,
                    'subtotal' => 17000,
                ]);
            }

            // 2. Active cooking order at Meja 03
            if ($hsc && $squash) {
                $cookingOrder = Order::create([
                    'order_code' => 'DM-1002',
                    'customer_name' => 'Fajar Ramadhan',
                    'order_type' => 'dine_in',
                    'table_number' => '03',
                    'source' => 'customer_web',
                    'status' => Order::STATUS_DIPROSES,
                    'payment_method' => 'tunai',
                    'payment_status' => 'unpaid',
                    'subtotal' => 47000,
                    'takeaway_fee' => 0,
                    'total_amount' => 47000,
                    'notes' => 'Es jangan terlalu banyak',
                    'cashier_id' => $kasir->id,
                    'accepted_at' => now()->subMinutes(5),
                ]);

                OrderItem::create([
                    'order_id' => $cookingOrder->id,
                    'menu_item_id' => $hsc->id,
                    'item_name' => $hsc->name,
                    'variant_name' => '+ Mozzarella & Nasi',
                    'spice_level' => 'Level 3 (Pedas)',
                    'unit_price' => 30000,
                    'quantity' => 1,
                    'subtotal' => 30000,
                ]);
                OrderItem::create([
                    'order_id' => $cookingOrder->id,
                    'menu_item_id' => $squash->id,
                    'item_name' => $squash->name,
                    'unit_price' => 17000,
                    'quantity' => 1,
                    'subtotal' => 17000,
                ]);

                DiningTable::where('number', '03')->update([
                    'status' => 'occupied',
                    'current_order_id' => $cookingOrder->id,
                ]);
            }

            // 3. New incoming pending order at Meja 05
            if ($geprek && $corndog) {
                $pendingOrder = Order::create([
                    'order_code' => 'DM-1003',
                    'customer_name' => 'Salsa & Teman',
                    'order_type' => 'dine_in',
                    'table_number' => '05',
                    'source' => 'customer_web',
                    'status' => Order::STATUS_PENDING,
                    'payment_method' => 'qris',
                    'payment_status' => 'unpaid',
                    'subtotal' => 50000,
                    'takeaway_fee' => 0,
                    'total_amount' => 50000,
                    'notes' => 'Sambal dipisah ya kak',
                ]);

                OrderItem::create([
                    'order_id' => $pendingOrder->id,
                    'menu_item_id' => $geprek->id,
                    'item_name' => $geprek->name,
                    'spice_level' => 'Level 4 (Ekstra Pedas)',
                    'unit_price' => 25000,
                    'quantity' => 1,
                    'subtotal' => 25000,
                ]);
                OrderItem::create([
                    'order_id' => $pendingOrder->id,
                    'menu_item_id' => $corndog->id,
                    'item_name' => $corndog->name,
                    'unit_price' => 25000,
                    'quantity' => 1,
                    'subtotal' => 25000,
                ]);

                DiningTable::where('number', '05')->update([
                    'status' => 'occupied',
                    'current_order_id' => $pendingOrder->id,
                ]);
            }

            RealtimePulse::emit('orders', 'seed.initialized', ['message' => 'Initial orders ready']);
        }
    }
}
