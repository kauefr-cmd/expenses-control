# Finance Control

A personal finance management application built with **Laravel 13** and **Filament 5**. It provides an admin-style panel to track monthly income, fixed and variable expenses, recurring bills, and budgets — all visualized through interactive charts and stats.

> **Live demo:** try the app at <https://finance-control.ddns.net/> using the credentials below:
>
> ```
> login:    user@email.com
> password: usertest
> ```

## Overview

Finance Control helps you keep an organized, month-by-month view of your personal finances. You set a monthly budget (e.g. your salary), register your fixed and variable expenses by category, and the dashboard shows you the totals, the remaining balance, and how spending evolves over time.

The application is structured around a dedicated **Expenses** Filament panel, accessible at `/expenses` after login.

## Features

- **Monthly Budget** — register the available budget (income/salary) for each month/year combination.
- **Categories** — organize expenses by category. A category that still has expenses or templates cannot be deleted; the panel explains why instead of failing.
- **Fixed Expense Templates** — define the recurring bills you have every month (rent, internet, subscriptions, etc.). A template that already generated expenses cannot be deleted; deactivate it instead.
- **Monthly expense generation** — with one click on the dashboard, generate the fixed expenses for a given month/year from the active templates. Running it again only creates the ones that are missing.
- **Fixed Expenses** — month-specific fixed bills, each with a status (`pending`, `paid`, `overdue`) and a due day. They are only created from templates.
- **Variable Expenses** — one-off or installment-based purchases. An installment plan creates one expense per month (up to 60), rolling over to the next year when needed.
- **Overdue tracking** — a daily scheduled command marks pending expenses whose due day has passed as `overdue`.
- **Lists filtered by period** — the fixed expense, variable expense, and budget lists start on the current month and year.
- **Dashboard with filters** — filter all widgets by month and year:
    - **Stats Overview**: salary, fixed total, variable total, total spent, pending, overdue, paid, and remaining balance.
    - **Expenses by Category**: pie chart breaking down spending per category (combining fixed and variable).
    - **Monthly Evolution**: 12-month line chart comparing fixed vs. variable spending across the selected year.

## Tech Stack

- **PHP 8.3+**
- **Laravel 13**
- **Filament 5.6** (admin panel, forms, tables, widgets, charts)
- **SQLite** (the migrations are written and tested against SQLite)
- **Vite + Tailwind CSS 4** for assets

## Domain Model

| Model                  | Purpose                                                              |
|------------------------|----------------------------------------------------------------------|
| `MonthlyBudget`        | Available budget for a given `month` + `year`                        |
| `Category`             | Expense categorization (`name`, `color`, `icon`)                     |
| `FixedExpenseTemplate` | Blueprint for recurring fixed expenses                               |
| `FixedExpense`         | Materialized fixed expense for a specific month, linked to a template|
| `VariableExpense`      | One-off or installment-based purchase                                |

Two enums drive the workflow:

- `DueMonthly` — the twelve months (`January`..`December`, stored as text) with Portuguese labels.
- `ExpenseStatus` — `pending`, `paid`, `overdue` (with label, color, and icon for the UI).

## Getting Started

### Requirements

- PHP **8.3+** with the standard Laravel extensions (`pdo`, `pdo_sqlite`, `mbstring`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `dom`)
- Composer
- Node.js 20+

### Installation

```bash
git clone <your-repo-url> finance-control
cd finance-control

composer install
cp .env.example .env
php artisan key:generate

# Create the SQLite database file
touch database/database.sqlite

php artisan migrate

# Create your login for the panel
php artisan make:filament-user

# Optional: sample categories, templates, expenses, and budgets
php artisan db:seed --class=ExpensesSeeder

npm install
npm run build
```

The application timezone defaults to `America/Sao_Paulo`; set `APP_TIMEZONE` in `.env` to change it. It defines what "today" and "the current month" are for the dashboard and for overdue tracking.

Or use the bundled composer script which runs the full setup:

```bash
composer setup
```

### Running locally

The project ships with an all-in-one dev script that runs the PHP server, the queue worker, log tailing (`pail`), and Vite concurrently:

```bash
composer dev
```

Then open:

- App root: <http://localhost:8000>
- **Expenses panel**: <http://localhost:8000/expenses>

Log in with the user created by `php artisan make:filament-user` (the panel has no public registration).

### Scheduled tasks

Overdue tracking runs through Laravel's scheduler (`expenses:mark-overdue`, every day at 00:10). On the server, add the scheduler to cron:

```
* * * * * cd /path/to/finance-control && php artisan schedule:run >> /dev/null 2>&1
```

You can also run it by hand:

```bash
php artisan expenses:mark-overdue
```

### Tests

The suite uses PHPUnit with an in-memory SQLite database: unit tests for the enums, models, actions, and the summary service, and feature tests for every panel page, form, table action, widget, the scheduled command, and the migrations.

```bash
composer test
```

## Typical Workflow

1. **Create your categories** (Food, Housing, Transport, etc.).
2. **Set a Monthly Budget** for the current month.
3. **Register Fixed Expense Templates** for your recurring bills.
4. From the **Dashboard**, click **"Gerar despesas do mês"** to materialize the fixed expenses for the chosen month/year.
5. **Add Variable Expenses** as they happen (with installment support).
6. Use the status button in the lists to mark each expense as paid when settled. Expenses past their due day become overdue automatically.
7. Check the dashboard widgets for an at-a-glance view of your finances.

## Project Structure

```
app/
├── Actions/                     # Month generation, installments, overdue marking
├── Console/Commands/            # expenses:mark-overdue
├── Data/                        # PeriodSummary (dashboard totals)
├── Enums/                       # DueMonthly, ExpenseStatus
├── Filament/Expenses/
│   ├── Actions/                 # Status toggle, delete-unless-in-use
│   ├── Pages/Dashboard.php      # Filtered dashboard + month-generation action
│   ├── Resources/               # CRUD for each model
│   ├── Support/                 # Shared form fields and period filters
│   └── Widgets/                 # StatsOverview, ExpensesByCategory, MonthlyEvolution
├── Models/                      # Eloquent models
├── Providers/Filament/
│   └── ExpensesPanelProvider.php
└── Services/                    # ExpenseSummaryService (aggregated queries)
database/migrations/             # Schema definitions
routes/console.php               # Schedule
tests/                           # Unit and Feature tests
```
