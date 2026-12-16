<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryColorsMigrationTest extends TestCase
{
    private const MIGRATION = 'database/migrations/2026_12_16_190000_give_existing_categories_distinct_colors.php';

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
        $this->artisan('migrate:rollback', ['--path' => self::MIGRATION])->assertSuccessful();
    }

    private function insertUser(string $email): int
    {
        return DB::table('users')->insertGetId([
            'name' => $email,
            'email' => $email,
            'password' => 'secret',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertCategory(int $userId, string $name, ?string $color = null): int
    {
        return DB::table('categories')->insertGetId(array_filter([
            'user_id' => $userId,
            'name' => $name,
            'color' => $color,
            'created_at' => now(),
            'updated_at' => now(),
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * @return array<string, string>
     */
    private function colorsOf(int $userId): array
    {
        return DB::table('categories')->where('user_id', $userId)->orderBy('id')->pluck('color', 'name')->all();
    }

    public function test_categories_still_in_the_default_color_get_the_palette_in_order_for_each_user(): void
    {
        $ana = $this->insertUser('ana@example.com');
        $bruno = $this->insertUser('bruno@example.com');

        $this->insertCategory($ana, 'Moradia');
        $this->insertCategory($bruno, 'Viagem');
        $this->insertCategory($ana, 'Mercado');
        $this->insertCategory($ana, 'Lazer', '#14b8a6');
        $this->insertCategory($ana, 'Saúde');

        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame(
            ['Moradia' => '#6366f1', 'Mercado' => '#f59e0b', 'Lazer' => '#14b8a6', 'Saúde' => '#10b981'],
            $this->colorsOf($ana),
        );
        $this->assertSame(['Viagem' => '#6366f1'], $this->colorsOf($bruno));
    }

    public function test_the_palette_starts_over_after_ten_categories(): void
    {
        $ana = $this->insertUser('ana@example.com');

        foreach (range(1, 12) as $index) {
            $this->insertCategory($ana, "Categoria {$index}");
        }

        $this->artisan('migrate')->assertSuccessful();

        $colors = array_values($this->colorsOf($ana));

        $this->assertCount(10, array_unique(array_slice($colors, 0, 10)));
        $this->assertSame($colors[0], $colors[10]);
        $this->assertSame($colors[1], $colors[11]);
    }
}
