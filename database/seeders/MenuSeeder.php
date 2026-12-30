<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Ayam Geprek',
                'slug' => 'ayam-geprek',
                'subtitle' => 'Ayam crispy geprek dengan pilihan sambal ulek segar khas Doyanmakan.Sbg',
                'accent_color' => '#E14B64',
                'sort_order' => 1,
                'items' => [
                    [
                        'name' => 'Ayam Geprek Sambal Kemangi',
                        'price' => 25000,
                        'image_path' => '/images/menu/ayam-geprek-sambal-kemangi.jpg',
                        'badge' => 'Best Seller',
                        'supports_spice_level' => true,
                        'is_featured' => true,
                        'description' => 'Ayam geprek renyah dengan sambal rawit ulek dan aroma daun kemangi segar, lengkap dengan nasi & lalapan.',
                    ],
                    [
                        'name' => 'Ayam Geprek Sambal Balado',
                        'price' => 25000,
                        'image_path' => '/images/menu/ayam-geprek-sambal-balado.jpg',
                        'supports_spice_level' => true,
                        'description' => 'Ayam geprek kriuk disiram sambal merah balado gurih manis pedas dan nasi pulen.',
                    ],
                    [
                        'name' => 'Ayam Geprek Sambal Padang',
                        'price' => 25000,
                        'image_path' => '/images/menu/ayam-geprek-sambal-padang.jpg',
                        'supports_spice_level' => true,
                        'description' => 'Sensasi sambal ijo khas Padang yang gurih berpadu ayam geprek renyah dan nasi hangat.',
                    ],
                    [
                        'name' => 'Ayam Geprek Sambal Lamtoro',
                        'price' => 25000,
                        'image_path' => '/images/menu/ayam-geprek-sambal-lamtoro.jpg',
                        'supports_spice_level' => true,
                        'description' => 'Sambal pedas dengan petai cina (lamtoro) yang wangi dan khas, disajikan bersama ayam geprek & nasi.',
                    ],
                    [
                        'name' => 'Ayam Geprek Sambal Dabu-Dabu',
                        'price' => 28000,
                        'image_path' => '/images/menu/ayam-geprek-sambal-dabu-dabu.jpg',
                        'badge' => 'Segar Pedas',
                        'supports_spice_level' => true,
                        'description' => 'Potongan tomat, bawang merah, cabai rawit, dan perasan jeruk segar di atas ayam geprek renyah.',
                    ],
                    [
                        'name' => 'Ayam Geprek Sambal Cobek',
                        'price' => 25000,
                        'image_path' => '/images/menu/ayam-geprek-sambal-cobek.jpg',
                        'supports_spice_level' => true,
                        'description' => 'Sambal dadakan ulek cobek dengan terasi bakar dan kencur tipis, disajikan hangat bersama nasi.',
                    ],
                    [
                        'name' => 'Ayam Original',
                        'price' => 25000,
                        'image_path' => '/images/menu/ayam-original.jpg',
                        'supports_spice_level' => false,
                        'description' => 'Ayam crispy gurih tanpa sambal ulek (dilengkapi saus terpisah), cocok untuk anak & pecinta gurih.',
                    ],
                    [
                        'name' => 'Ayam Geprek Sambal Pencok Kacang',
                        'price' => 27000,
                        'image_path' => '/images/menu/ayam-geprek-sambal-pencok-kacang.jpg',
                        'badge' => 'Khas Sunda',
                        'supports_spice_level' => true,
                        'description' => 'Sambal pencok kacang panjang segar beraroma kencur khas Subang yang renyah di atas ayam geprek.',
                    ],
                ],
            ],
            [
                'name' => 'Menu Mie',
                'slug' => 'menu-mie',
                'subtitle' => 'Aneka olahan mie pedas mozzarella, teriyaki, spaghetti & mie goreng daging sapi',
                'accent_color' => '#D63B56',
                'sort_order' => 2,
                'items' => [
                    [
                        'name' => 'Mie Pedas Mozzarella',
                        'price' => 25000,
                        'image_path' => '/images/menu/mie-pedas-mozzarella.jpg',
                        'badge' => 'Best Seller',
                        'supports_spice_level' => true,
                        'is_featured' => true,
                        'description' => 'Mie pedas gurih dengan lelehan keju mozzarella hangat; tersedia pilihan Extra Mozzarella (30K).',
                        'variants' => [
                            ['name' => 'Mie Pedas Mozzarella', 'price_delta' => 0],
                            ['name' => 'Mie Pedas Extra Mozzarella', 'price_delta' => 5000],
                        ],
                    ],
                    [
                        'name' => 'Mie Ori Mozzarella',
                        'price' => 25000,
                        'image_path' => '/images/menu/mie-ori-mozzarella.jpg',
                        'supports_spice_level' => false,
                        'description' => 'Mie gurih original tidak pedas dengan topping keju mozzarella lumer dan ayam crispy.',
                    ],
                    [
                        'name' => 'Mie Special Teriyaki',
                        'price' => 25000,
                        'image_path' => '/images/menu/mie-special-teriyaki.jpg',
                        'supports_spice_level' => false,
                        'description' => 'Mie goreng berbumbu saus teriyaki manis gurih dengan topping spesial dan lalapan segar.',
                    ],
                    [
                        'name' => 'Spaghetti Special',
                        'price' => 25000,
                        'image_path' => '/images/menu/spaghetti-special.jpg',
                        'supports_spice_level' => false,
                        'description' => 'Spaghetti saus bolognese spesial dengan potongan sosis dan taburan keju gurih.',
                    ],
                    [
                        'name' => 'Mie Goreng Special Daging Sapi',
                        'price' => 30000,
                        'image_path' => '/images/menu/mie-goreng-special-daging-sapi.jpg',
                        'badge' => 'Special',
                        'supports_spice_level' => true,
                        'description' => 'Mie goreng spesial berpadu irisan daging sapi empuk berbumbu gurih dan sayuran segar.',
                    ],
                ],
            ],
            [
                'name' => 'Drink Best Seller',
                'slug' => 'drink-best-seller',
                'subtitle' => 'Minuman Best Seller: Smoothie, Milk Latte & Choco (Take Away +Rp 3.000/cup)',
                'accent_color' => '#4EA898',
                'sort_order' => 3,
                'items' => [
                    [
                        'name' => 'Berry Qult Smoothie',
                        'price' => 18000,
                        'image_path' => '/images/menu/berry-qult-smoothie.jpg',
                        'badge' => 'Best Seller',
                        'has_takeaway_cup_fee' => true,
                        'is_featured' => true,
                        'description' => 'Smoothie stroberi creamy berpadu Yakult segar dengan potongan buah stroberi asli di atasnya.',
                    ],
                    [
                        'name' => 'Grape Qult Smoothie',
                        'price' => 17000,
                        'image_path' => '/images/menu/grape-qult-smoothie.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Smoothie anggur lembut manis asam dengan sensasi segar Yakult dan biji selasih.',
                    ],
                    [
                        'name' => 'Korean Strawberry Milk Latte',
                        'price' => 20000,
                        'image_path' => '/images/menu/korean-strawberry-milk-latte.jpg',
                        'badge' => 'Favorit',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Susu segar creamy berpadu selai dan potongan buah stroberi ala kafe Korea.',
                    ],
                    [
                        'name' => 'Strawberry Choco',
                        'price' => 20000,
                        'image_path' => '/images/menu/strawberry-choco.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Perpaduan manis legit coklat premium dengan kesegaran buah stroberi melimpah.',
                    ],
                    [
                        'name' => 'Coconut Berry',
                        'price' => 20000,
                        'image_path' => '/images/menu/coconut-berry.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Kesegaran kelapa muda berpadu sirup dan irisan buah stroberi manis asam.',
                    ],
                    [
                        'name' => 'Coffee Smoothie Palm Sugar',
                        'price' => 18000,
                        'image_path' => '/images/menu/coffee-smoothie-palm-sugar.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Smoothie kopi susu gula aren creamy dengan topping biskuit karamel renyah.',
                    ],
                ],
            ],
            [
                'name' => 'Drink Soda',
                'slug' => 'drink-soda',
                'subtitle' => 'Drink Menu Soda Squash segar dingin (Take Away +Rp 3.000/cup)',
                'accent_color' => '#E14B64',
                'sort_order' => 4,
                'items' => [
                    [
                        'name' => 'Strawberry Squash',
                        'price' => 17000,
                        'image_path' => '/images/menu/strawberry-squash.jpg',
                        'badge' => 'Segar',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Soda segar dengan sirup stroberi manis asam, potongan buah stroberi asli, dan biji selasih.',
                    ],
                    [
                        'name' => 'Grape Squash',
                        'price' => 17000,
                        'image_path' => '/images/menu/grape-squash.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Kesegaran soda anggur dingin bertabur selasih dan buah anggur segar.',
                    ],
                    [
                        'name' => 'Lemon Squash',
                        'price' => 17000,
                        'image_path' => '/images/menu/lemon-squash.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Perasan lemon segar berpadu soda sparkling dingin pelepas dahaga setelah makan pedas.',
                    ],
                    [
                        'name' => 'Summer Squash',
                        'price' => 17000,
                        'image_path' => '/images/menu/summer-squash.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Racikan soda tropis segar dengan sentuhan jeruk nipis dan selasih.',
                    ],
                    [
                        'name' => 'Qult Squash',
                        'price' => 20000,
                        'image_path' => '/images/menu/qult-squash.jpg',
                        'badge' => 'Yakult Soda',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Perpaduan creamy segar Yakult dengan soda lemon dan biji selasih.',
                    ],
                    [
                        'name' => 'MIX Squash',
                        'price' => 20000,
                        'image_path' => '/images/menu/mix-squash.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Kombinasi buah tropis dan soda dingin warna-warni yang menyegarkan.',
                    ],
                ],
            ],
            [
                'name' => 'Drink Tea',
                'slug' => 'drink-tea',
                'subtitle' => 'Drink Menu Fruit Tea segar (Take Away +Rp 3.000/cup)',
                'accent_color' => '#4EA898',
                'sort_order' => 5,
                'items' => [
                    [
                        'name' => 'Strawberry Tea',
                        'price' => 17000,
                        'image_path' => '/images/menu/strawberry-tea.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Teh racikan dingin dengan manis segar stroberi dan potongan buah stroberi.',
                    ],
                    [
                        'name' => 'Grape Tea',
                        'price' => 17000,
                        'image_path' => '/images/menu/grape-tea.jpg',
                        'has_takeaway_cup_fee' => true,
                        'description' => 'Es teh aroma anggur manis segar dengan buah anggur utuh.',
                    ],
                ],
            ],
        ];

        $keptCategorySlugs = [];
        $keptItemSlugs = [];

        foreach ($categories as $catData) {
            $items = $catData['items'];
            unset($catData['items']);
            $keptCategorySlugs[] = $catData['slug'];

            $category = Category::updateOrCreate(
                ['slug' => $catData['slug']],
                $catData
            );

            foreach ($items as $index => $itemData) {
                $slug = Str::slug($itemData['name']);
                $keptItemSlugs[] = $slug;

                MenuItem::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'category_id' => $category->id,
                        'name' => $itemData['name'],
                        'slug' => $slug,
                        'description' => $itemData['description'] ?? null,
                        'price' => $itemData['price'],
                        'image_path' => $itemData['image_path'] ?? null,
                        'badge' => $itemData['badge'] ?? null,
                        'supports_spice_level' => $itemData['supports_spice_level'] ?? false,
                        'has_takeaway_cup_fee' => $itemData['has_takeaway_cup_fee'] ?? false,
                        'variants' => $itemData['variants'] ?? null,
                        'addons' => $itemData['addons'] ?? null,
                        'is_available' => true,
                        'is_featured' => $itemData['is_featured'] ?? false,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }

        // Remove old menu items and categories that are no longer in the menu
        MenuItem::whereNotIn('slug', $keptItemSlugs)->delete();
        Category::whereNotIn('slug', $keptCategorySlugs)->delete();
    }
}
