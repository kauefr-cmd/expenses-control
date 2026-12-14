<?php

namespace Tests\Unit\Enums;

use App\Enums\ExpenseStatus;
use Filament\Support\Icons\Heroicon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExpenseStatusTest extends TestCase
{
    /**
     * @return array<string, array{ExpenseStatus, string, string, string}>
     */
    public static function statuses(): array
    {
        return [
            'pendente' => [ExpenseStatus::Pending, 'pending', 'Pendente', 'warning'],
            'pago' => [ExpenseStatus::Paid, 'paid', 'Pago', 'success'],
            'atrasado' => [ExpenseStatus::Overdue, 'overdue', 'Atrasado', 'danger'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_value_label_and_color(ExpenseStatus $status, string $value, string $label, string $color): void
    {
        $this->assertSame($value, $status->value);
        $this->assertSame($label, $status->getLabel());
        $this->assertSame($color, $status->getColor());
    }

    public function test_labels_start_with_an_uppercase_letter(): void
    {
        foreach (ExpenseStatus::cases() as $status) {
            $label = $status->getLabel();

            $this->assertSame(mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1), $label);
        }
    }

    /**
     * @return array<string, array{ExpenseStatus, Heroicon, ExpenseStatus}>
     */
    public static function transitions(): array
    {
        return [
            'pendente vira pago' => [ExpenseStatus::Pending, Heroicon::OutlinedClock, ExpenseStatus::Paid],
            'pago volta a pendente' => [ExpenseStatus::Paid, Heroicon::OutlinedCheckCircle, ExpenseStatus::Pending],
            'atrasado vira pago' => [ExpenseStatus::Overdue, Heroicon::OutlinedXCircle, ExpenseStatus::Paid],
        ];
    }

    #[DataProvider('transitions')]
    public function test_icon_of_each_status(ExpenseStatus $status, Heroicon $icon): void
    {
        $this->assertSame($icon, $status->getIcon());
    }

    #[DataProvider('transitions')]
    public function test_toggled_returns_the_next_status(ExpenseStatus $status, Heroicon $icon, ExpenseStatus $next): void
    {
        $this->assertSame($next, $status->toggled());
    }
}
