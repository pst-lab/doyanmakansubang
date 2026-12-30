<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RealtimeEvent;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoyanmakanFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pelanggan_langsung_ke_menu_tanpa_login_dan_lihat_semua_kategori(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Doyanmakan');
        $response->assertSee('Hot Spicy Chicken + Nasi');
        $response->assertSee('Ayam Geprek Sambal Kemangi');
        $response->assertSee('Pizza Beef');
        $response->assertSee('Strawberry Squash');
        $response->assertSee('Qult Squash');
    }

    public function test_pelanggan_dapat_membuat_pesanan_dine_in_dan_take_away_tanpa_login(): void
    {
        $hsc = MenuItem::where('slug', 'hot-spicy-chicken-nasi')->firstOrFail();
        $squash = MenuItem::where('slug', 'strawberry-squash')->firstOrFail();

        // 1. Dine-In with Mozzarella variant
        $dineInRes = $this->postJson('/orders', [
            'customer_name' => 'Raka Pratama',
            'order_type' => 'dine_in',
            'table_number' => '07',
            'payment_method' => 'qris',
            'items' => [
                [
                    'menu_item_id' => $hsc->id,
                    'quantity' => 2,
                    'variant_name' => '+ Mozzarella & Nasi',
                    'spice_level' => 'Level 4 (Ekstra Pedas)',
                ],
            ],
        ]);

        $dineInRes->assertStatus(201);
        $dineInOrder = Order::where('customer_name', 'Raka Pratama')->firstOrFail();
        $this->assertSame(60000, $dineInOrder->total_amount);
        $this->assertSame(0, $dineInOrder->takeaway_fee);
        $this->assertSame('occupied', DiningTable::where('number', '07')->value('status'));
        $this->assertGreaterThan(0, RealtimeEvent::where('event_name', 'order.created')->count());

        // 2. Take Away Drink applies +Rp 3.000/cup fee automatically
        $takeAwayRes = $this->postJson('/orders', [
            'customer_name' => 'Lia',
            'order_type' => 'take_away',
            'payment_method' => 'tunai',
            'items' => [
                [
                    'menu_item_id' => $squash->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $takeAwayRes->assertStatus(201);
        $takeOrder = Order::where('customer_name', 'Lia')->firstOrFail();
        $this->assertSame(34000, $takeOrder->subtotal);
        $this->assertSame(6000, $takeOrder->takeaway_fee);
        $this->assertSame(40000, $takeOrder->total_amount);

        // 3. Customer cannot order dine-in on already occupied table (table 03)
        $this->postJson('/orders', [
            'customer_name' => 'Tamu Nyasar',
            'order_type' => 'dine_in',
            'table_number' => '03',
            'payment_method' => 'tunai',
            'items' => [
                ['menu_item_id' => $hsc->id, 'quantity' => 1],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('table_number');

        // 4. Customer tracks order without login
        $trackRes = $this->get('/lacak/' . $dineInOrder->order_code);
        $trackRes->assertStatus(200);
        $trackRes->assertSee($dineInOrder->order_code);
    }

    public function test_halaman_login_tidak_menampilkan_akses_demo_password(): void
    {
        $res = $this->get('/login');
        $res->assertStatus(200);
        $res->assertDontSee('Akses Cepat Demo');
        $res->assertDontSee('password123');
    }

    public function test_tamu_belum_login_diarahkan_ke_login_saat_akses_kasir_atau_admin(): void
    {
        $this->get('/kasir')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/menu')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_kasir_login_dan_kelola_pesanan_realtime_tapi_ditolak_di_area_admin(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();

        $loginRes = $this->post('/login', [
            'login' => 'kasir',
            'password' => 'password123',
        ]);
        $loginRes->assertRedirect('/kasir');

        // Kasir forbidden from Admin routes
        $this->get('/admin')->assertStatus(403);
        $this->get('/admin/menu')->assertStatus(403);

        // Kasir accesses POS & realtime feed
        $this->get('/kasir')->assertStatus(200);
        $this->getJson('/kasir/realtime')->assertStatus(200)->assertJsonStructure(['active_orders', 'tables', 'stats']);

        $order = Order::where('order_code', 'DM-1003')->firstOrFail();

        $this->patchJson("/kasir/orders/{$order->id}/status", ['status' => 'diproses'])
            ->assertStatus(200);
        $this->assertSame('diproses', $order->fresh()->status);

        // Customer chose QRIS on DM-1003; kasir cannot override payment_method to tunai
        $this->postJson("/kasir/orders/{$order->id}/payment", [
            'payment_method' => 'tunai',
            'cash_received' => 100000,
            'complete_order' => true,
        ])->assertStatus(200);

        $order->refresh();
        $this->assertSame('qris', $order->payment_method);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('selesai', $order->status);
        $this->assertSame(0, $order->change_amount);
        $this->assertSame('available', DiningTable::where('number', '05')->value('status'));

        // For cash orders (DM-1002), kasir enters cash_received and calculates change
        $cashOrder = Order::where('order_code', 'DM-1002')->firstOrFail();
        $this->postJson("/kasir/orders/{$cashOrder->id}/payment", [
            'cash_received' => 100000,
            'complete_order' => true,
        ])->assertStatus(200);
        $cashOrder->refresh();
        $this->assertSame('tunai', $cashOrder->payment_method);
        $this->assertSame('paid', $cashOrder->payment_status);
        $this->assertSame(53000, $cashOrder->change_amount);

        // Receipt printable
        $this->get("/kasir/orders/{$order->id}/receipt")->assertStatus(200)->assertSee($order->order_code);

        // Toggle stock reflects on customer realtime pulse & public board includes active orders
        $menu = MenuItem::where('slug', 'pizza-beef')->firstOrFail();
        $this->patchJson("/kasir/menu/{$menu->id}/toggle")->assertStatus(200);
        $this->getJson('/realtime/customer')
            ->assertJsonPath("menu_availability.{$menu->id}", false)
            ->assertJsonStructure(['kitchen', 'public_board', 'menu_availability', 'occupied_tables']);
    }

    public function test_admin_login_dan_dapat_crud_menu_kelola_user_dan_akses_kasir(): void
    {
        $loginRes = $this->post('/login', [
            'login' => 'admin',
            'password' => 'password123',
        ]);
        $loginRes->assertRedirect('/admin');

        $this->get('/admin')->assertStatus(200);
        $this->get('/admin/menu')->assertStatus(200);
        $this->get('/admin/orders')->assertStatus(200);
        $this->get('/admin/users')->assertStatus(200);
        $this->get('/kasir')->assertStatus(200);
        $this->getJson('/admin/realtime')->assertStatus(200)->assertJsonStructure(['kpis', 'category_revenue', 'top_items']);

        $cat = Category::firstOrFail();
        $this->post('/admin/menu', [
            'category_id' => $cat->id,
            'name' => 'Hot Spicy Wings Spesial',
            'price' => 29000,
            'supports_spice_level' => '1',
            'is_available' => '1',
        ])->assertRedirect('/admin/menu');

        $createdMenu = MenuItem::where('name', 'Hot Spicy Wings Spesial')->firstOrFail();
        $this->assertSame(29000, $createdMenu->price);

        $this->post('/admin/users', [
            'name' => 'Kasir Baru',
            'username' => 'kasir3',
            'email' => 'kasir3@doyanmakan.test',
            'role' => 'kasir',
            'password' => 'rahasia123',
        ])->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', ['username' => 'kasir3', 'role' => 'kasir']);
        $this->get('/admin/orders/export')->assertStatus(200);

        // Logout clears session for staff
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/kasir')->assertRedirect('/login');
    }
}
