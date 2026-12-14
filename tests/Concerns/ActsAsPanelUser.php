<?php

namespace Tests\Concerns;

use App\Models\User;
use Filament\Facades\Filament;

trait ActsAsPanelUser
{
    protected function actingAsPanelUser(): User
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Filament::setCurrentPanel('expenses');

        return $user;
    }
}
