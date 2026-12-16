<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DEFAULT_COLOR = '#6366f1';

    private const PALETTE = [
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

    public function up(): void
    {
        DB::table('categories')
            ->orderBy('id')
            ->get(['id', 'user_id', 'color'])
            ->groupBy('user_id')
            ->each(fn (Collection $categories) => $categories->values()->each(function (object $category, int $index): void {
                if ($category->color !== self::DEFAULT_COLOR) {
                    return;
                }

                DB::table('categories')
                    ->where('id', $category->id)
                    ->update(['color' => self::PALETTE[$index % count(self::PALETTE)]]);
            }));
    }

    public function down(): void
    {
        //
    }
};
