<?php

namespace Database\Factories;

use App\Enums\AdvertStatus;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class AdvertFactory extends Factory
{
    public function definition(): array
    {
        return $this->sample(now()->subDays(fake()->numberBetween(1, 90))) + [
            'user_id' => User::factory(),
            'category_id' => fn () => Category::firstOrCreate(['slug' => 'demo'], ['name' => 'Демо'])->id,
        ];
    }

    public function sample(Carbon $created): array
    {
        $status = fake()->randomElement(AdvertStatus::cases());
        $title = fake()->randomElement(['Набор LEGO', 'Настольная игра', 'Коллекционное издание', 'Комикс', 'Фигурка', 'Пазл', 'Книга', 'Сувенир']);
        $series = fake()->randomElement(['из личной коллекции', 'в оригинальной коробке', 'подарочное издание', 'в отличном состоянии', 'редкая серия']);

        return [
            'title' => $title.' · '.$series,
            'body' => 'Аккуратно храню, комплект проверен. Могу прислать дополнительные фото. Самовывоз или доставка по договорённости.',
            'price' => fake()->numberBetween(100, 30000),
            'views' => fake()->numberBetween(0, 1500),
            'status' => $status,
            'created_at' => $created,
            'updated_at' => $created,
            'published_at' => $status === AdvertStatus::Published ? $created->copy()->addHours(3) : null,
        ];
    }
}
