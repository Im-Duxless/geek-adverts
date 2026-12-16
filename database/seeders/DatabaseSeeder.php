<?php
namespace Database\Seeders;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\Category;
use App\Models\DeclineReason;
use App\Models\User;
use Database\Factories\AdvertFactory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $moderator = User::factory()->create(['name' => 'Модератор', 'email' => 'moderator@geek.test', 'phone' => '77000000001', 'role' => Role::Moderator]);
        $user = User::factory()->create(['name' => 'Пользователь', 'email' => 'user@geek.test', 'phone' => '77000000002']);
        User::factory()->create(['name' => 'Второй модератор', 'email' => 'moderator2@geek.test', 'phone' => '77000000003', 'role' => Role::Moderator]);
        $authors = User::factory()->count(99)->create()->push($user)->pluck('id')->all();

        $tree = [
            'LEGO' => ['Technic', 'City', 'Star Wars', 'Аксессуары'],
            'Настольные игры' => ['Стратегии', 'Семейные', 'Кооперативные', 'Аксессуары'],
            'Книги' => ['Комиксы', 'Фантастика', 'Артбуки', 'Манга'],
            'Коллекционное' => ['Фигурки', 'Плакаты', 'Значки', 'Модели'],
        ];
        $categoryIds = [];
        $technic = null;
        foreach ($tree as $branch => $children) {
            $parent = Category::create(['name' => $branch, 'slug' => \Illuminate\Support\Str::slug($branch)]);
            $categoryIds[] = $parent->id;
            foreach ($children as $name) {
                $slug = \Illuminate\Support\Str::slug($name);
                $child = Category::create(['name' => $name, 'slug' => Category::where('slug', $slug)->exists() ? $slug.'-2' : $slug, 'parent_id' => $parent->id]);
                $categoryIds[] = $child->id;
                if ($name === 'Technic') {
                    $technic = $child;
                }
            }
        }
        Category::create(['name' => 'Пустая категория', 'slug' => 'empty']);
        $declined = Category::create(['name' => 'Только отклонённые', 'slug' => 'declined-only']);

        $reason = DeclineReason::create(['name' => 'Неподходящая категория']);
        DeclineReason::create(['name' => 'Дубликат объявления']);
        DeclineReason::create(['name' => 'Недостоверное описание']);
        DeclineReason::create(['name' => 'Другое', 'requires_comment' => true]);

        $at = now();
        $featured = Advert::factory()->create([
            'user_id' => $user->id, 'category_id' => $technic->id, 'title' => 'Скидка 100% на набор_LEGO',
            'body' => 'Состояние: "как новый";'."\n".'комплект полный, коробка есть',
            'status' => AdvertStatus::Published, 'created_at' => $at->copy()->subDays(8),
            'published_at' => $at->copy()->subDays(7),
        ]);
        Advert::factory()->count(2)->create([
            'user_id' => $user->id, 'category_id' => $declined->id, 'status' => AdvertStatus::Declined,
            'published_at' => null,
        ]);
        Advert::factory()->create([
            'user_id' => $user->id, 'category_id' => $technic->id, 'status' => AdvertStatus::Moderation,
            'title' => 'Настольная игра на модерации', 'published_at' => null,
        ]);
        for ($batch = 0; $batch < 10; $batch++) {
            $rows = Advert::factory()->count(100)->make([
                'category_id' => fn () => fake()->randomElement($categoryIds),
                'user_id' => fn () => fake()->randomElement($authors),
            ])->map(function (Advert $advert) {
                $row = $advert->getAttributes();
                return $row;
            })->all();
            Advert::insert($rows);
        }

        $samples = ['demo/building.jpg', 'demo/boardgame.jpg', 'demo/books.jpg', 'demo/collectible.jpg'];
        Advert::where('id', '<=', 36)->get()->each(function (Advert $advert) use ($samples) {
            $advert->photos()->create(['path' => $samples[($advert->id - 1) % count($samples)], 'position' => 1]);
        });
        $featured->photos()->create(['path' => $samples[3], 'position' => 2]);

        Advert::whereIn('status', [AdvertStatus::Published, AdvertStatus::Declined])->orderBy('id')->limit(50)->get()
            ->each(function (Advert $advert) use ($moderator, $reason, $at) {
                $advert->history()->create([
                    'moderator_id' => $moderator->id, 'from_status' => AdvertStatus::Moderation,
                    'to_status' => $advert->status,
                    'decline_reason_id' => $advert->status === AdvertStatus::Declined ? $reason->id : null,
                    'created_at' => $advert->published_at ?? $at->copy()->subDay(),
                ]);
            });

        $this->service($featured, $moderator, ServiceType::Highlight, -1, 2);
        $this->service($featured, $moderator, ServiceType::Highlight, 2, 5);
        $this->service($featured, $moderator, ServiceType::Badge, -12, -5);
        $this->service($featured, $moderator, ServiceType::Vip, -3, 11, true);
        Advert::where('status', AdvertStatus::Published)->whereKeyNot($featured->id)->orderBy('id')->limit(12)->get()
            ->each(fn (Advert $advert) => $this->service($advert, $moderator, ServiceType::Badge, -2, 5));
    }

    private function service(Advert $advert, User $moderator, ServiceType $type, int $start, int $end, bool $disabled = false): AdvertService
    {
        return $advert->services()->create([
            'type' => $type, 'starts_at' => now()->addDays($start), 'ends_at' => now()->addDays($end),
            'price' => config('geek.services.'.$type->value.'.price'),
            'created_by' => $moderator->id, 'attached_at' => now()->addDays(min($start, -1)),
            'disabled_at' => $disabled ? now()->subDay() : null, 'disabled_by' => $disabled ? $moderator->id : null,
        ]);
    }
}

