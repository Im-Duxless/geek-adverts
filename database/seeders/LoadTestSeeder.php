<?php

namespace Database\Seeders;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::where('slug', 'technic')->firstOrFail();
        $user = User::where('email', 'user@geek.test')->firstOrFail();
        $at = now()->toDateTimeString();
        $template = [
            'category_id' => $category->id, 'user_id' => $user->id,
            'body' => "Состояние: \"как новый\";\nкомплект полный, коробка есть",
            'status' => AdvertStatus::Published->value, 'published_at' => $at,
            'created_at' => $at, 'updated_at' => $at,
        ];
        for ($first = 1; $first <= 50000; $first += 1000) {
            $rows = [];
            for ($i = $first; $i < $first + 1000; $i++) {
                $rows[] = $template + ['title' => "Нагрузочное объявление №{$i}", 'price' => $i % 25000, 'views' => $i % 1000];
            }
            Advert::insert($rows);
        }
    }
}
