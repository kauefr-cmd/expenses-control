<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'categories',
        'fixed_expense_templates',
        'fixed_expenses',
        'variable_expenses',
        'monthly_budgets',
    ];

    public function up(): void
    {
        $ownerId = DB::table('users')->orderBy('id')->value('id');

        foreach (self::TABLES as $table) {
            if ($ownerId === null && DB::table($table)->exists()) {
                throw new RuntimeException("A tabela {$table} tem registros, mas não há usuário para ser o dono. Crie um usuário e rode a migration de novo.");
            }
        }

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            });
        }

        foreach (self::TABLES as $table) {
            DB::table($table)->whereNull('user_id')->update(['user_id' => $ownerId]);
        }

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
