<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class RoutingTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    public function test_root_redirects_to_the_expenses_panel(): void
    {
        $this->get('/')->assertRedirect('/expenses');
    }

    public function test_guest_is_redirected_to_the_panel_login(): void
    {
        $this->get('/expenses')
            ->assertRedirect(Filament::getPanel('expenses')->getLoginUrl());
    }

    public function test_login_page_renders(): void
    {
        $this->get('/expenses/login')->assertOk();
    }

    public function test_expenses_is_the_only_and_default_panel(): void
    {
        $this->assertSame(['expenses'], array_keys(Filament::getPanels()));
        $this->assertSame('expenses', Filament::getDefaultPanel()->getId());
    }

    public function test_admin_panel_does_not_exist(): void
    {
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
    }

    public function test_authenticated_user_sees_the_dashboard(): void
    {
        $this->actingAsPanelUser();

        $this->get('/expenses')->assertOk();
    }
}
