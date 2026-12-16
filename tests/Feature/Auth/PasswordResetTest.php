<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('expenses');

        Notification::fake();
    }

    public function test_the_login_page_links_to_the_password_reset(): void
    {
        $this->get(Filament::getLoginUrl())
            ->assertOk()
            ->assertSee(Filament::getRequestPasswordResetUrl(), escape: false);

        $this->get(Filament::getRequestPasswordResetUrl())->assertOk();
    }

    public function test_an_existing_user_receives_the_reset_link_by_email(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => 'ana@example.com'])
            ->call('request')
            ->assertHasNoFormErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_an_unknown_email_gets_no_email_and_no_hint_that_it_does_not_exist(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => 'desconhecido@example.com'])
            ->call('request')
            ->assertHasNoFormErrors();

        Notification::assertNothingSent();
    }
}
