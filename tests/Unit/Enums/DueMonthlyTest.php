<?php

namespace Tests\Unit\Enums;

use App\Enums\DueMonthly;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ValueError;

class DueMonthlyTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, array{int, DueMonthly, string}>
     */
    public static function months(): array
    {
        return [
            'janeiro' => [1, DueMonthly::January, 'Janeiro'],
            'fevereiro' => [2, DueMonthly::February, 'Fevereiro'],
            'março' => [3, DueMonthly::March, 'Março'],
            'abril' => [4, DueMonthly::April, 'Abril'],
            'maio' => [5, DueMonthly::May, 'Maio'],
            'junho' => [6, DueMonthly::June, 'Junho'],
            'julho' => [7, DueMonthly::July, 'Julho'],
            'agosto' => [8, DueMonthly::August, 'Agosto'],
            'setembro' => [9, DueMonthly::September, 'Setembro'],
            'outubro' => [10, DueMonthly::October, 'Outubro'],
            'novembro' => [11, DueMonthly::November, 'Novembro'],
            'dezembro' => [12, DueMonthly::December, 'Dezembro'],
        ];
    }

    #[DataProvider('months')]
    public function test_number_and_from_number_are_inverse(int $number, DueMonthly $month): void
    {
        $this->assertSame($month, DueMonthly::fromNumber($number));
        $this->assertSame($number, $month->number());
    }

    #[DataProvider('months')]
    public function test_label_is_in_portuguese(int $number, DueMonthly $month, string $label): void
    {
        $this->assertSame($label, $month->getLabel());
    }

    #[DataProvider('months')]
    public function test_value_is_the_english_month_name_stored_in_the_database(int $number, DueMonthly $month): void
    {
        $this->assertSame(Carbon::create(2026, $number, 1)->format('F'), $month->value);
    }

    #[DataProvider('months')]
    public function test_current_follows_the_application_clock(int $number, DueMonthly $month): void
    {
        Carbon::setTestNow(Carbon::create(2026, $number, 15));

        $this->assertSame($month, DueMonthly::current());
    }

    public function test_short_labels_are_the_first_three_letters_in_portuguese(): void
    {
        $this->assertSame(
            ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            array_map(fn (DueMonthly $month): string => $month->shortLabel(), DueMonthly::cases()),
        );
    }

    public function test_from_number_rejects_values_outside_1_to_12(): void
    {
        foreach ([0, 13, -1] as $invalid) {
            try {
                DueMonthly::fromNumber($invalid);
                $this->fail("fromNumber({$invalid}) deveria lançar ValueError");
            } catch (ValueError $e) {
                $this->assertStringContainsString((string) $invalid, $e->getMessage());
            }
        }
    }
}
