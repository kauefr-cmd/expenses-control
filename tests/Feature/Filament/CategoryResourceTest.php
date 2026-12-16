<?php

namespace Tests\Feature\Filament;

use App\Filament\Expenses\Resources\Categories\CategoryResource;
use App\Filament\Expenses\Resources\Categories\Pages\CreateCategory;
use App\Filament\Expenses\Resources\Categories\Pages\EditCategory;
use App\Filament\Expenses\Resources\Categories\Pages\ListCategories;
use App\Filament\Expenses\Support\CategoryColors;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\User;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\Concerns\InspectsNotifications;
use Tests\TestCase;

class CategoryResourceTest extends TestCase
{
    use ActsAsPanelUser;
    use InspectsNotifications;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function usages(): array
    {
        return [
            'gasto fixo' => [FixedExpenseTemplate::class],
            'conta fixa' => [FixedExpense::class],
            'conta variável' => [VariableExpense::class],
        ];
    }

    /**
     * @param  class-string  $model
     */
    private function categoryUsedBy(string $model): Category
    {
        $category = Category::factory()->create();

        $model::factory()->for($category)->create();

        return $category;
    }

    private function inUseNotification(): Notification
    {
        return Notification::make()
            ->danger()
            ->title('Não foi possível excluir')
            ->body(CategoryResource::IN_USE_MESSAGE);
    }

    public function test_creates_a_category(): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Saúde'])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(CategoryResource::getUrl('index'));

        $this->assertSame('Saúde', Category::sole()->name);
    }

    public function test_a_new_category_suggests_the_next_color_of_the_palette(): void
    {
        Livewire::test(CreateCategory::class)
            ->assertFormSet(['color' => CategoryColors::PALETTE[0]]);

        Category::factory()->count(2)->create();
        Category::factory()->count(5)->create(['user_id' => User::factory()->create()->id]);

        Livewire::test(CreateCategory::class)
            ->assertFormSet(['color' => CategoryColors::PALETTE[2]]);

        Category::factory()->count(8)->create();

        Livewire::test(CreateCategory::class)
            ->assertFormSet(['color' => CategoryColors::PALETTE[0]]);
    }

    public function test_creates_a_category_with_the_chosen_color(): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Viagem', 'color' => '#14b8a6'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('#14b8a6', Category::sole()->color);
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function invalidColors(): array
    {
        return [
            'vazia' => [null, 'required'],
            'nome da cor' => ['vermelho', 'regex'],
            'formato curto' => ['#abc', 'regex'],
            'com transparência' => ['#14b8a6ff', 'regex'],
            'sem #' => ['14b8a6', 'regex'],
        ];
    }

    #[DataProvider('invalidColors')]
    public function test_rejects_a_color_outside_the_hex_format(?string $color, string $rule): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Viagem', 'color' => $color])
            ->call('create')
            ->assertHasFormErrors(['color' => $rule]);

        $this->assertSame(0, Category::query()->count());
    }

    public function test_the_list_shows_the_color_of_each_category(): void
    {
        $category = Category::factory()->create(['color' => '#ec4899']);

        Livewire::test(ListCategories::class)
            ->assertTableColumnStateSet('color', '#ec4899', $category);
    }

    public function test_edits_a_category(): void
    {
        $category = Category::factory()->create(['name' => 'Lazer']);

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['name' => 'Lazer e viagens'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(CategoryResource::getUrl('index'));

        $this->assertSame('Lazer e viagens', $category->fresh()->name);
    }

    public function test_edits_the_color_of_a_category(): void
    {
        $category = Category::factory()->create(['color' => '#6366f1']);

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->assertFormSet(['color' => '#6366f1'])
            ->fillForm(['color' => '#f97316'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('#f97316', $category->fresh()->color);
    }

    public function test_deletes_an_unused_category_from_the_table(): void
    {
        $category = Category::factory()->create();

        Livewire::test(ListCategories::class)
            ->callAction(TestAction::make('delete')->table($category))
            ->assertNotified();

        $this->assertModelMissing($category);
    }

    public function test_deletes_an_unused_category_from_the_edit_page(): void
    {
        $category = Category::factory()->create();

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->callAction('delete')
            ->assertRedirect(CategoryResource::getUrl('index'));

        $this->assertModelMissing($category);
    }

    /**
     * @param  class-string  $model
     */
    #[DataProvider('usages')]
    public function test_does_not_delete_a_category_in_use_from_the_table(string $model): void
    {
        $category = $this->categoryUsedBy($model);

        Livewire::test(ListCategories::class)
            ->callAction(TestAction::make('delete')->table($category))
            ->assertNotified($this->inUseNotification());

        $this->assertModelExists($category);
    }

    /**
     * @param  class-string  $model
     */
    #[DataProvider('usages')]
    public function test_does_not_delete_a_category_in_use_from_the_edit_page(string $model): void
    {
        $category = $this->categoryUsedBy($model);

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->callAction('delete')
            ->assertNotified($this->inUseNotification())
            ->assertNoRedirect();

        $this->assertModelExists($category);
    }

    public function test_bulk_delete_keeps_the_categories_in_use(): void
    {
        $unused = Category::factory()->count(2)->create();
        $inUse = $this->categoryUsedBy(VariableExpense::class);

        Livewire::test(ListCategories::class)
            ->selectTableRecords([...$unused, $inUse])
            ->callAction(TestAction::make('delete')->table()->bulk());

        $unused->each(fn (Category $category) => $this->assertModelMissing($category));
        $this->assertModelExists($inUse);

        $notification = $this->pullSoleNotification();

        $this->assertSame('warning', $notification->getStatus());
        $this->assertStringContainsString('1 categoria está em uso e não foi excluída.', $notification->getBody());
    }

    public function test_bulk_delete_with_only_categories_in_use_deletes_nothing(): void
    {
        $inUse = [
            $this->categoryUsedBy(FixedExpenseTemplate::class),
            $this->categoryUsedBy(FixedExpense::class),
        ];

        Livewire::test(ListCategories::class)
            ->selectTableRecords($inUse)
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertSame(2, Category::whereKey(collect($inUse)->pluck('id'))->count());

        $notification = $this->pullSoleNotification();

        $this->assertSame('danger', $notification->getStatus());
        $this->assertStringContainsString('2 categorias estão em uso e não foram excluídas.', $notification->getBody());
    }
}
