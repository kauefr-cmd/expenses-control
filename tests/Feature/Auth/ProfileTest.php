<?php

namespace Tests\Feature\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        Filament::setCurrentPanel('expenses');

        $this->get(Filament::getProfileUrl())->assertRedirect(Filament::getLoginUrl());
    }

    public function test_the_logged_in_user_can_open_the_profile_and_change_the_name(): void
    {
        $user = $this->actingAsPanelUser();

        $this->get(Filament::getProfileUrl())->assertOk();

        Livewire::test(EditProfile::class)
            ->fillForm(['name' => 'Ana Souza'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Ana Souza', $user->fresh()->name);
    }
}
