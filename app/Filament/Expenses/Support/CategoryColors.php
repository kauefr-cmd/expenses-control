<?php

namespace App\Filament\Expenses\Support;

use App\Models\Category;

final class CategoryColors
{
    public const PALETTE = [
        '#6366f1',
        '#f59e0b',
        '#ef4444',
        '#10b981',
        '#3b82f6',
        '#ec4899',
        '#8b5cf6',
        '#14b8a6',
        '#f97316',
        '#06b6d4',
    ];

    public static function forIndex(int $index): string
    {
        return self::PALETTE[$index % count(self::PALETTE)];
    }

    public static function next(): string
    {
        return self::forIndex(Category::query()->count());
    }
}
