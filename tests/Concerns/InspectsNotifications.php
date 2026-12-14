<?php

namespace Tests\Concerns;

use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use PHPUnit\Framework\Assert;

trait InspectsNotifications
{
    /**
     * Retira da sessão a única notificação enviada.
     */
    protected function pullSoleNotification(): Notification
    {
        $component = new Notifications;
        $component->mount();

        Assert::assertCount(1, $component->notifications, 'Era esperada exatamente uma notificação.');

        return $component->notifications->first();
    }
}
