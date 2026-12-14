<?php

namespace Tests\Feature\Filament;

use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\CreateFixedExpenseTemplate;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\EditFixedExpenseTemplate;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\Concerns\InspectsNotifications;
use Tests\TestCase;

class FixedExpenseTemplateResourceTest extends TestCase
{
    use ActsAsPanelUser;
    use InspectsNotifications;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    private function templateInUse(): FixedExpenseTemplate
    {
        $template = FixedExpenseTemplate::factory()->create();

        FixedExpense::factory()->for($template, 'template')->create();

        return $template;
    }

    private function inUseNotification(): Notification
    {
        return Notification::make()
            ->danger()
            ->title('Não foi possível excluir')
            ->body(FixedExpenseTemplateResource::IN_USE_MESSAGE);
    }

    public function test_creates_a_fixed_expense_template(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CreateFixedExpenseTemplate::class)
            ->fillForm([
                'name' => 'Internet',
                'amount' => '119.90',
                'category_id' => $category->id,
                'due_day' => 8,
                'active' => true,
                'status' => ExpenseStatus::Pending->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $template = FixedExpenseTemplate::sole();

        $this->assertSame('Internet', $template->name);
        $this->assertSame('119.90', $template->amount);
        $this->assertTrue($template->category->is($category));
        $this->assertSame(8, $template->due_day);
        $this->assertTrue($template->active);
    }

    public function test_deactivates_a_fixed_expense_template(): void
    {
        $template = $this->templateInUse();

        Livewire::test(EditFixedExpenseTemplate::class, ['record' => $template->getRouteKey()])
            ->fillForm(['active' => false])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(FixedExpenseTemplateResource::getUrl('index'));

        $this->assertFalse($template->fresh()->active);
        $this->assertSame(1, $template->fixedExpenses()->count());
    }

    public function test_deletes_a_template_that_never_generated_expenses(): void
    {
        $template = FixedExpenseTemplate::factory()->create();

        Livewire::test(ListFixedExpenseTemplates::class)
            ->callAction(TestAction::make('delete')->table($template))
            ->assertNotified();

        $this->assertModelMissing($template);
    }

    public function test_does_not_delete_a_template_in_use_from_the_table(): void
    {
        $template = $this->templateInUse();

        Livewire::test(ListFixedExpenseTemplates::class)
            ->callAction(TestAction::make('delete')->table($template))
            ->assertNotified($this->inUseNotification());

        $this->assertModelExists($template);
    }

    public function test_does_not_delete_a_template_in_use_from_the_edit_page(): void
    {
        $template = $this->templateInUse();

        Livewire::test(EditFixedExpenseTemplate::class, ['record' => $template->getRouteKey()])
            ->callAction('delete')
            ->assertNotified($this->inUseNotification())
            ->assertNoRedirect();

        $this->assertModelExists($template);
    }

    public function test_bulk_delete_keeps_the_templates_in_use(): void
    {
        $unused = FixedExpenseTemplate::factory()->create();
        $inUse = [$this->templateInUse(), $this->templateInUse()];

        Livewire::test(ListFixedExpenseTemplates::class)
            ->selectTableRecords([$unused, ...$inUse])
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertModelMissing($unused);
        $this->assertSame(2, FixedExpenseTemplate::count());

        $notification = $this->pullSoleNotification();

        $this->assertSame('warning', $notification->getStatus());
        $this->assertStringContainsString(
            '2 gastos fixos já geraram contas mensais e não foram excluídos.',
            $notification->getBody(),
        );
    }
}
