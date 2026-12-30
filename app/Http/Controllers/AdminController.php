<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\RealtimePulse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'snapshot' => RealtimePulse::adminAnalyticsSnapshot(),
        ]);
    }

    public function menuIndex(Request $request): View
    {
        $categoryId = $request->query('category_id');
        $search = trim((string) $request->query('q', ''));

        $categories = Category::orderBy('sort_order')->get();
        $menuItems = MenuItem::with('category')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('category_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.menu', [
            'categories' => $categories,
            'menuItems' => $menuItems,
            'selectedCategoryId' => $categoryId,
            'search' => $search,
        ]);
    }

    public function storeMenu(Request $request): RedirectResponse
    {
        $data = $this->validateMenuRequest($request);
        $data['slug'] = $this->uniqueMenuSlug($data['name']);
        $data['image_path'] = $this->resolveMenuImage($request, $data['category_id']);

        $item = MenuItem::create($data);

        RealtimePulse::emit('menu', 'menu.updated', [
            'menu_item_id' => $item->id,
            'action' => 'created',
        ]);

        return redirect()->route('admin.menu')->with('success', "Menu \"{$item->name}\" berhasil ditambahkan.");
    }

    public function updateMenu(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $data = $this->validateMenuRequest($request);
        if ($data['name'] !== $menuItem->name) {
            $data['slug'] = $this->uniqueMenuSlug($data['name'], $menuItem->id);
        }

        $uploaded = $this->resolveMenuImage($request, $data['category_id'], $menuItem->image_path);
        if ($uploaded) {
            $data['image_path'] = $uploaded;
        }

        $menuItem->update($data);

        RealtimePulse::emit('menu', 'menu.updated', [
            'menu_item_id' => $menuItem->id,
            'is_available' => $menuItem->is_available,
            'action' => 'updated',
        ]);

        return redirect()->route('admin.menu')->with('success', "Menu \"{$menuItem->name}\" berhasil diperbarui.");
    }

    public function toggleMenu(MenuItem $menuItem): JsonResponse|RedirectResponse
    {
        $menuItem->update(['is_available' => ! $menuItem->is_available]);

        RealtimePulse::emit('menu', 'menu.updated', [
            'menu_item_id' => $menuItem->id,
            'is_available' => $menuItem->is_available,
        ]);

        if (request()->expectsJson()) {
            return response()->json([
                'message' => "{$menuItem->name} sekarang " . ($menuItem->is_available ? 'Tersedia' : 'Habis') . '.',
                'is_available' => $menuItem->is_available,
            ]);
        }

        return back()->with('success', "Status ketersediaan \"{$menuItem->name}\" diperbarui.");
    }

    public function destroyMenu(MenuItem $menuItem): RedirectResponse
    {
        $name = $menuItem->name;
        $id = $menuItem->id;
        $menuItem->delete();

        RealtimePulse::emit('menu', 'menu.updated', [
            'menu_item_id' => $id,
            'action' => 'deleted',
        ]);

        return redirect()->route('admin.menu')->with('success', "Menu \"{$name}\" telah dihapus.");
    }

    public function ordersIndex(Request $request): View
    {
        $filters = [
            'date' => $request->query('date', ''),
            'status' => $request->query('status', ''),
            'payment_status' => $request->query('payment_status', ''),
            'q' => trim((string) $request->query('q', '')),
        ];

        $query = $this->filteredOrdersQuery($filters);
        $orders = (clone $query)->with(['items', 'cashier:id,name'])->latest()->paginate(20)->withQueryString();

        $summaryQuery = $this->filteredOrdersQuery($filters)->where('status', '!=', Order::STATUS_DIBATALKAN);
        $totalRevenue = (int) (clone $summaryQuery)->where('payment_status', 'paid')->sum('total_amount');
        $totalOrders = (int) (clone $summaryQuery)->count();

        return view('admin.orders', [
            'orders' => $orders,
            'filters' => $filters,
            'totalRevenue' => $totalRevenue,
            'totalOrders' => $totalOrders,
        ]);
    }

    public function exportOrdersCsv(Request $request): StreamedResponse
    {
        $filters = [
            'date' => $request->query('date', ''),
            'status' => $request->query('status', ''),
            'payment_status' => $request->query('payment_status', ''),
            'q' => trim((string) $request->query('q', '')),
        ];

        $orders = $this->filteredOrdersQuery($filters)->with('items', 'cashier:id,name')->latest()->get();
        $filename = 'laporan-doyanmakan-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel rendering on Windows
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode Order', 'Waktu', 'Pelanggan', 'Tipe', 'Meja', 'Status', 'Pembayaran', 'Status Bayar', 'Total (Rp)', 'Kasir', 'Item']);

            foreach ($orders as $order) {
                $itemSummary = $order->items
                    ->map(fn ($i) => "{$i->quantity}x {$i->item_name}" . ($i->variant_name ? " ({$i->variant_name})" : ''))
                    ->implode('; ');

                fputcsv($out, [
                    $order->order_code,
                    $order->created_at?->format('Y-m-d H:i'),
                    $order->customer_name,
                    $order->order_type === 'dine_in' ? 'Dine-In' : 'Take Away',
                    $order->table_number ?? '-',
                    $order->status_label,
                    strtoupper($order->payment_method),
                    $order->payment_status === 'paid' ? 'Lunas' : 'Belum Bayar',
                    $order->total_amount,
                    $order->cashier?->name ?? 'Mandiri Web',
                    $itemSummary,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function usersIndex(): View
    {
        $users = User::orderByRaw("CASE role WHEN 'admin' THEN 1 ELSE 2 END")->orderBy('name')->get();

        return view('admin.users', [
            'users' => $users,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'alpha_dash', 'max:40', 'unique:users,username'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'role' => ['required', 'in:admin,kasir'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            ...$validated,
            'username' => strtolower($validated['username']),
            'is_active' => true,
        ]);

        return redirect()->route('admin.users')->with('success', "Akun {$validated['role']} ({$validated['name']}) berhasil dibuat.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'alpha_dash', 'max:40', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:admin,kasir'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== 'admin') {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan peran akun Admin yang sedang dipakai.']);
        }

        $updates = [
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = $validated['password'];
        }

        $user->update($updates);

        return redirect()->route('admin.users')->with('success', "Data staf \"{$user->name}\" diperbarui.");
    }

    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Akun yang sedang login tidak dapat dinonaktifkan.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->route('admin.users')->with('success', "Status akun \"{$user->name}\" diperbarui.");
    }

    private function validateMenuRequest(Request $request): array
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:500'],
            'badge' => ['nullable', 'string', 'max:40'],
            'image' => ['nullable', 'image', 'max:3072'],
            'preset_image' => ['nullable', 'string', 'max:255'],
            'variants_text' => ['nullable', 'string', 'max:1000'],
            'addons_text' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            'category_id' => (int) $validated['category_id'],
            'name' => trim($validated['name']),
            'price' => (int) $validated['price'],
            'description' => $validated['description'] ?? null,
            'badge' => ($validated['badge'] ?? null) ?: null,
            'supports_spice_level' => $request->boolean('supports_spice_level'),
            'has_takeaway_cup_fee' => $request->boolean('has_takeaway_cup_fee'),
            'is_available' => $request->boolean('is_available', true),
            'is_featured' => $request->boolean('is_featured'),
            'variants' => $this->parseLinePairs($validated['variants_text'] ?? null, 'price_delta'),
            'addons' => $this->parseLinePairs($validated['addons_text'] ?? null, 'price'),
        ];
    }

    /**
     * Parses lines like "Original|0" or "+ Mozzarella|5000" into structured option arrays.
     */
    private function parseLinePairs(?string $raw, string $priceKey): ?array
    {
        if (! $raw || trim($raw) === '') {
            return null;
        }

        $parsed = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($raw)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = explode('|', $line, 2);
            $name = trim($parts[0]);
            $price = isset($parts[1]) ? (int) preg_replace('/[^\d-]/', '', $parts[1]) : 0;
            if ($name !== '') {
                $parsed[] = ['name' => $name, $priceKey => max(0, $price)];
            }
        }

        return $parsed !== [] ? $parsed : null;
    }

    private function resolveMenuImage(Request $request, int $categoryId, ?string $existing = null): ?string
    {
        if ($request->hasFile('image')) {
            $dir = public_path('images/menu/uploads');
            File::ensureDirectoryExists($dir);
            $file = $request->file('image');
            $filename = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '-' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);

            return '/images/menu/uploads/' . $filename;
        }

        if ($request->filled('preset_image')) {
            $preset = $request->string('preset_image')->toString();
            if (str_starts_with($preset, '/images/menu/')) {
                return $preset;
            }
        }

        if ($existing) {
            return $existing;
        }

        $slug = Category::find($categoryId)?->slug;
        $defaults = [
            'hot-spicy' => '/images/menu/hot-spicy.jpg',
            'ayam-geprek' => '/images/menu/ayam-geprek.jpg',
            'mie-geprek' => '/images/menu/mie-iga.jpg',
            'nasi-lainnya' => '/images/menu/mie-iga.jpg',
            'pizza' => '/images/menu/pizza.jpg',
            'makanan-ringan' => '/images/menu/snacks.jpg',
            'drink-menu' => '/images/menu/drinks.jpg',
        ];

        return $defaults[$slug] ?? '/images/menu/hot-spicy.jpg';
    }

    private function uniqueMenuSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'menu-item';
        $slug = $base;
        $counter = 2;

        while (MenuItem::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function filteredOrdersQuery(array $filters)
    {
        return Order::query()
            ->when($filters['date'] !== '', fn ($q) => $q->whereDate('created_at', $filters['date']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['payment_status'] !== '', fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn ($sub) => $sub->where('order_code', 'like', $term)->orWhere('customer_name', 'like', $term));
            });
    }
}
