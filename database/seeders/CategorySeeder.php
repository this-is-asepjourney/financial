<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // Pemasukan
            ['name' => 'Gaji', 'type' => 'income', 'icon' => '💼', 'color' => '#10b981'],
            ['name' => 'Freelance', 'type' => 'income', 'icon' => '💻', 'color' => '#3b82f6'],
            ['name' => 'Investasi', 'type' => 'income', 'icon' => '📈', 'color' => '#8b5cf6'],
            ['name' => 'Bisnis', 'type' => 'income', 'icon' => '🏢', 'color' => '#f59e0b'],
            ['name' => 'Lainnya (Pemasukan)', 'type' => 'income', 'icon' => '💰', 'color' => '#06b6d4'],

            // Pengeluaran
            ['name' => 'Operasional', 'type' => 'expense', 'icon' => '⚙️', 'color' => '#ef4444'],
            ['name' => 'Makanan & Minuman', 'type' => 'expense', 'icon' => '🍽️', 'color' => '#f97316'],
            ['name' => 'Transportasi', 'type' => 'expense', 'icon' => '🚗', 'color' => '#eab308'],
            ['name' => 'Kesehatan', 'type' => 'expense', 'icon' => '🏥', 'color' => '#22c55e'],
            ['name' => 'Pendidikan', 'type' => 'expense', 'icon' => '📚', 'color' => '#6366f1'],
            ['name' => 'Hiburan', 'type' => 'expense', 'icon' => '🎮', 'color' => '#ec4899'],
            ['name' => 'Utilitas', 'type' => 'expense', 'icon' => '💡', 'color' => '#14b8a6'],
            ['name' => 'Sewa/Cicilan', 'type' => 'expense', 'icon' => '🏠', 'color' => '#f43f5e'],
            ['name' => 'Lainnya (Pengeluaran)', 'type' => 'expense', 'icon' => '🔖', 'color' => '#94a3b8'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name'], 'type' => $category['type']],
                $category
            );
        }
    }
}
