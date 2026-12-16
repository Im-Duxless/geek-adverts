<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\Category;
use App\Models\DeclineReason;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'geek_adverts_test') {
            throw new \RuntimeException('Тесты требуют отдельную базу geek_adverts_test.');
        }
    }

    private function moderator(): User
    {
        return User::factory()->create(['role' => Role::Moderator, 'phone' => '77011234567']);
    }

    private function published(array $data = []): Advert
    {
        return Advert::factory()->create($data + ['status' => AdvertStatus::Published, 'published_at' => now()->subDay()]);
    }

    private function reason(bool $other = false): DeclineReason
    {
        return DeclineReason::create(['name' => $other ? 'Другое' : 'Дубликат', 'requires_comment' => $other]);
    }

    public static function phoneFormats(): array
    {
        return [['+7 (701) 123-45-67'], ['8 701 123 45 67'], ['87011234567'], ['7011234567']];
    }

    #[DataProvider('phoneFormats')]
    public function test_moderator_can_sign_in_by_phone(string $phone): void
    {
        $moderator = $this->moderator();
        $this->post('/login', ['login' => $phone, 'password' => 'Geek#2026'])->assertRedirect('/');
        $this->assertAuthenticatedAs($moderator);
    }

    public function test_regular_user_gets_same_message_as_wrong_password(): void
    {
        $user = User::factory()->create();
        $moderator = $this->moderator();
        $message = $this->postJson('/login', ['login' => $user->email, 'password' => 'Geek#2026'])->assertUnprocessable()->json('errors.login.0');
        $this->postJson('/login', ['login' => $moderator->email, 'password' => 'wrong'])->assertUnprocessable()->assertJsonPath('errors.login.0', $message);
        $this->assertGuest();
    }

    public function test_login_blocks_after_three_attempts_for_normalized_login(): void
    {
        $this->moderator();
        foreach (['87011234567', '7011234567', '+7 (701) 123-45-67'] as $phone) {
            $this->postJson('/login', ['login' => $phone, 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/login', ['login' => '7011234567', 'password' => 'Geek#2026'])
            ->assertStatus(429)->assertHeader('Retry-After', '1800');
        $this->travel(30)->minutes();
        $this->postJson('/login', ['login' => '7011234567', 'password' => 'Geek#2026'])->assertOk();
    }

    public function test_revoked_role_ends_existing_session(): void
    {
        $moderator = $this->moderator();
        $this->post('/login', ['login' => strtoupper($moderator->email), 'password' => 'Geek#2026'])->assertRedirect('/');
        $moderator->update(['role' => Role::User]);
        $this->app['auth']->forgetGuards();
        $this->get('/adverts')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_forbidden_transition_does_not_change_status(): void
    {
        $advert = $this->published();
        $this->actingAs($this->moderator())->postJson("/adverts/{$advert->id}/status", [
            'expected_status' => 'published', 'status' => 'moderation',
        ])->assertUnprocessable();
        $this->assertSame(AdvertStatus::Published, $advert->fresh()->status);
    }

    public function test_stale_status_is_rejected(): void
    {
        $advert = $this->published();
        $this->actingAs($this->moderator())->postJson("/adverts/{$advert->id}/status", [
            'expected_status' => 'moderation', 'status' => 'declined', 'decline_reason_id' => $this->reason()->id,
        ])->assertUnprocessable()->assertJsonPath('errors.status.0', 'Статус объявления уже изменён другим модератором');
        $this->assertDatabaseCount('advert_status_history', 0);
    }

    public function test_declining_disables_active_and_scheduled_services(): void
    {
        $actor = $this->moderator();
        $advert = $this->published();
        $this->actingAs($actor);
        $this->postJson("/adverts/{$advert->id}/services", ['type' => 'vip'])->assertCreated();
        $this->postJson("/adverts/{$advert->id}/services", ['type' => 'vip'])->assertCreated();
        $this->postJson("/adverts/{$advert->id}/status", [
            'expected_status' => 'published', 'status' => 'declined', 'decline_reason_id' => $this->reason()->id,
        ])->assertNoContent();
        $this->assertSame(2, $advert->services()->where('disabled_by', $actor->id)->whereNotNull('disabled_at')->count());
        $this->assertDatabaseHas('advert_status_history', ['advert_id' => $advert->id, 'to_status' => 'declined']);
    }

    public function test_service_extension_starts_after_previous_interval(): void
    {
        $advert = $this->published();
        $this->actingAs($this->moderator());
        $uri = "/adverts/{$advert->id}/services";
        $first = AdvertService::findOrFail($this->postJson($uri, ['type' => 'badge'])->assertCreated()->json('id'));
        $second = AdvertService::findOrFail($this->postJson($uri, ['type' => 'badge'])->assertCreated()->json('id'));
        $this->assertTrue($first->ends_at->equalTo($second->starts_at));
        $this->assertSame(ServiceType::Badge, $second->type);
        $this->assertSame('900.00', $second->price);
        $this->deleteJson($uri.'/'.$first->id)->assertNoContent();
        $this->assertNotNull($second->fresh()->disabled_at);
    }

    public function test_other_decline_reason_requires_comment(): void
    {
        $advert = $this->published();
        $this->actingAs($this->moderator())->postJson("/adverts/{$advert->id}/status", [
            'expected_status' => 'published', 'status' => 'declined', 'decline_reason_id' => $this->reason(true)->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('comment');
    }

    public function test_category_with_declined_advert_or_children_cannot_be_deleted(): void
    {
        $root = Category::create(['name' => 'Root', 'slug' => 'root']);
        $child = Category::create(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->id]);
        Advert::factory()->create(['category_id' => $child->id, 'status' => AdvertStatus::Declined]);
        $this->actingAs($this->moderator())->deleteJson("/categories/{$root->id}")->assertUnprocessable();
        $this->deleteJson("/categories/{$child->id}")->assertUnprocessable();
        $this->assertDatabaseCount('categories', 2);
    }

    public function test_category_uniqueness_and_slug_remain_correct(): void
    {
        $this->actingAs($this->moderator());
        $root = $this->postJson('/categories', ['name' => 'LEGO'])->assertCreated()->json('id');
        $other = $this->postJson('/categories', ['name' => 'Книги'])->assertCreated()->json('id');
        $this->postJson('/categories', ['name' => 'lego'])->assertUnprocessable();
        $id = $this->postJson('/categories', ['name' => 'Аксессуары', 'parent_id' => $root])->assertCreated()->json('id');
        $this->postJson('/categories', ['name' => 'Аксессуары', 'parent_id' => $other])->assertCreated()->assertJsonPath('slug', 'aksessuary-2');
        $this->postJson('/categories', ['name' => 'Ещё уровень', 'parent_id' => $id])->assertUnprocessable();
        $this->putJson("/categories/{$id}", ['name' => 'Коробки', 'parent_id' => $root])->assertOk()->assertJsonPath('slug', 'aksessuary');
    }

    public function test_user_search_does_not_coerce_partial_numeric_id(): void
    {
        DB::table('users')->insert(['id' => 5, 'name' => 'Контрольный пользователь', 'email' => 'five@geek.test',
            'phone' => '77000000005', 'password' => 'unusable', 'role' => Role::User->value, 'created_at' => now()]);
        $this->actingAs($this->moderator())->get('/users?q=5abc')->assertOk()->assertSee('Пользователи не найдены.');
        $this->get('/users?q=5')->assertOk()->assertSee('Контрольный пользователь');
    }

    public function test_user_search_ignores_email_case_and_preserves_accents(): void
    {
        User::factory()->create(['name' => 'Пользователь с акцентом', 'email' => 'josé@example.test']);

        $this->actingAs($this->moderator())
            ->get(route('users.index', ['q' => '  JOSÉ@EXAMPLE.TEST  ']))
            ->assertOk()
            ->assertSee('Пользователь с акцентом');

        $this->get(route('users.index', ['q' => 'jose@example.test']))
            ->assertOk()
            ->assertSee('Пользователи не найдены.');
    }

    public function test_email_login_ignores_case_and_preserves_accents(): void
    {
        $moderator = $this->moderator();
        $moderator->update(['email' => 'josé@example.test']);

        $this->postJson('/login', ['login' => 'jose@example.test', 'password' => 'Geek#2026'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.login.0', 'Неверный логин или пароль');
        $this->assertGuest();

        $this->postJson('/login', ['login' => '  JOSÉ@EXAMPLE.TEST  ', 'password' => 'Geek#2026'])
            ->assertOk()
            ->assertJsonPath('id', $moderator->id);
        $this->assertAuthenticatedAs($moderator);
    }

    public function test_advert_search_matches_literal_wildcards(): void
    {
        $this->published(['title' => 'Скидка 100% на набор_LEGO']);
        $this->published(['title' => 'Скидка 1000 на набор-LEGO']);
        $this->actingAs($this->moderator())->get('/adverts?q=100%25+%D0%BD%D0%B0%D0%B1%D0%BE%D1%80_')
            ->assertOk()->assertSee('Скидка 100% на набор_LEGO')->assertDontSee('Скидка 1000');
        $this->getJson('/adverts?price_from=abc')->assertUnprocessable();
    }

    public function test_export_keeps_filters_order_bom_and_csv_escaping(): void
    {
        $text = "Состояние: \"как новый\";\nкомплект полный, коробка есть";
        $this->published(['title' => 'Дорогое', 'body' => $text, 'price' => 200]);
        $this->published(['title' => 'Дешевле', 'price' => 100]);
        $this->published(['title' => 'Исключено', 'price' => 10]);
        $response = $this->actingAs($this->moderator())->get('/adverts/export?price_from=100&sort=price&direction=asc');
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringNotContainsString('Исключено', $csv);
        $file = fopen('php://temp', 'w+');
        fwrite($file, substr($csv, 3));
        rewind($file);
        fgetcsv($file, null, ';', '"', '');
        $cheap = fgetcsv($file, null, ';', '"', '');
        $expensive = fgetcsv($file, null, ';', '"', '');
        fclose($file);
        $this->assertSame('Дешевле', $cheap[1]);
        $this->assertSame('Дорогое', $expensive[1]);
        $this->assertSame($text, $expensive[7]);
        $this->assertDatabaseHas('export_logs', ['row_count' => 2]);
    }

    public function test_advert_list_uses_at_most_eight_queries(): void
    {
        $advert = $this->published();
        Advert::factory()->count(22)->create(['user_id' => $advert->user_id, 'category_id' => $advert->category_id]);
        $advert->photos()->create(['path' => 'demo/building.jpg', 'position' => 1]);
        $this->actingAs($this->moderator());
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/adverts')->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(8, $count);
    }

    public function test_advert_list_filtered_by_category_and_status_uses_at_most_eight_queries(): void
    {
        $root = Category::create(['name' => 'LEGO', 'slug' => 'lego']);
        $child = Category::create(['name' => 'Technic', 'slug' => 'technic', 'parent_id' => $root->id]);
        $other = Category::create(['name' => 'Книги', 'slug' => 'books']);
        $actor = $this->moderator();

        $this->published(['title' => 'Набор из корневой категории', 'category_id' => $root->id]);
        $this->published(['title' => 'Набор из подкатегории', 'category_id' => $child->id]);
        $this->published(['title' => 'Набор из другой категории', 'category_id' => $other->id]);
        Advert::factory()->create([
            'title' => 'Набор ожидает модерации',
            'category_id' => $child->id,
            'status' => AdvertStatus::Moderation,
        ]);

        $this->postJson('/login', ['login' => $actor->email, 'password' => 'Geek#2026'])->assertOk();
        $this->app['auth']->forgetGuards();

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $response = $this->get(route('adverts.index', [
                'category_id' => $root->id,
                'status' => [AdvertStatus::Published->value],
            ]));
            $count = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }

        $response->assertOk()
            ->assertSee('Набор из корневой категории')
            ->assertSee('Набор из подкатегории')
            ->assertDontSee('Набор из другой категории')
            ->assertDontSee('Набор ожидает модерации')
            ->assertSee('<span class="number">1</span>', false);
        $this->assertLessThanOrEqual(8, $count);

        $this->getJson(route('adverts.index', ['category_id' => $other->id + 100]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }
}
