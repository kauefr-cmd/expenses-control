<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A coluna `month` foi criada como tinyInteger, mas o model a converte para o
 * enum DueMonthly, que é string ('January'...'December'). No SQLite isso só
 * funcionava pela afinidade de tipo; em MySQL/Postgres o INSERT falhava.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = ['fixed_expenses', 'variable_expenses', 'monthly_budgets'];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('month', 9)->change();
                $table->index(['year', 'month']);
            });
        }

        Schema::table('fixed_expenses', function (Blueprint $table) {
            $table->unique(['fixed_expense_template_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::table('fixed_expenses', function (Blueprint $table) {
            $table->dropUnique(['fixed_expense_template_id', 'month', 'year']);
        });

        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['year', 'month']);
                $table->tinyInteger('month')->change();
            });
        }
    }
};
