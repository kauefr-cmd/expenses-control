<?php

namespace Tests\Feature\Auth;

use App\Filament\Expenses\Pages\Auth\Register;
use App\Models\Category;
use App\Models\User;
use App\Providers\Filament\ExpensesPanelProvider;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['registration.invite_code' => 'convite-de-teste']);

        Filament::setCurrentPanel('expenses');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'senha-forte-123',
            'passwordConfirmation' => 'senha-forte-123',
            'invite_code' => 'convite-de-teste',
            ...$overrides,
        ];
    }

    public function test_the_login_page_links_to_the_registration_page(): void
    {
        $this->get(Filament::getLoginUrl())
            ->assertOk()
            ->assertSee(Filament::getRegistrationUrl(), escape: false);

        $this->get(Filament::getRegistrationUrl())
            ->assertOk()
            ->assertSee('Código de convite');
    }

    public function test_registers_and_logs_in_with_the_right_invite_code(): void
    {
        Livewire::test(Register::class)
            ->fillForm($this->form())
            ->call('register')
            ->assertHasNoFormErrors()
            ->assertRedirect(Filament::getUrl());

        $user = User::query()->sole();

        $this->assertSame('ana@example.com', $user->email);
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_new_user_starts_without_anyone_else_data(): void
    {
        Category::factory()->count(3)->create(['user_id' => User::factory()->create()->id]);

        Livewire::test(Register::class)
            ->fillForm($this->form())
            ->call('register')
            ->assertHasNoFormErrors();

        $this->assertSame(0, Category::query()->count());
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function invalidCodes(): array
    {
        return [
            'vazio' => [null, 'required'],
            'errado' => ['convite-errado', 'Código de convite inválido.'],
            'diferença de maiúsculas' => ['CONVITE-DE-TESTE', 'Código de convite inválido.'],
            'com espaço' => ['convite-de-teste ', 'Código de convite inválido.'],
        ];
    }

    #[DataProvider('invalidCodes')]
    public function test_a_missing_or_wrong_invite_code_is_refused(?string $code, string $error): void
    {
        Livewire::test(Register::class)
            ->fillForm($this->form(['invite_code' => $code]))
            ->call('register')
            ->assertHasFormErrors(['invite_code' => $error === 'required' ? 'required' : $error]);

        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_without_an_invite_code_configured_registration_is_off(): void
    {
        config(['registration.invite_code' => null]);

        $this->get(Filament::getRegistrationUrl())->assertNotFound();

        $this->assertFalse((new ExpensesPanelProvider($this->app))->panel(Panel::make())->hasRegistration());
    }

    public function test_with_an_invite_code_configured_the_panel_offers_registration(): void
    {
        $this->assertTrue((new ExpensesPanelProvider($this->app))->panel(Panel::make())->hasRegistration());
    }
}
