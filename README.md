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

- **Data per user** — each user only sees and changes their own categories, templates, expenses, and salaries.
- **Sign-up with an invite code** — when `REGISTRATION_INVITE_CODE` is set in `.env`, the login page links to a sign-up page that asks for that code. Without it, sign-up is off and users are created with `php artisan make:filament-user`. Each user changes their name, e-mail, and password on the profile page, and can reset a forgotten password by e-mail from the login page.
- **Monthly Budget** — register the available budget (income/salary) for each month/year combination.
- **Categories** — organize expenses by category, each with its own color, used in the pie chart and as a colored badge in the lists. A category that still has expenses or templates cannot be deleted; the panel explains why instead of failing.
- **Fixed Expense Templates** — define the recurring bills you have every month (rent, internet, subscriptions, etc.). A template that already generated expenses cannot be deleted; deactivate it instead.
- **Monthly expense generation** — the fixed expenses of the current month are generated automatically from the active templates on the 1st of each month. A dashboard button generates any other month/year, or adds templates created later in the month. Running it again only creates the ones that are missing.
- **Fixed Expenses** — month-specific fixed bills, each with a status (`pending`, `paid`, `overdue`) and a due day. They are only created from templates.
- **Variable Expenses** — one-off or installment-based purchases. An installment plan creates one expense per month (up to 60), rolling over to the next year when needed. When editing an installment, the changes (name, amount, category, description, due day) can be applied to the other installments of the purchase, and the whole purchase can be deleted at once.
- **Payment date** — marking an expense as paid (status button, bulk action, dashboard, or form) records the day it was paid; the form lets you change it, and the lists show it. Moving an expense out of paid clears the date.
- **Payment receipts** — an optional photo (JPG, PNG, WebP) or PDF of up to 10 MB can be attached to each fixed or variable expense, from the form or from the clip button in the lists. Photos are shrunk in the browser before the upload. Files are stored in the private `storage/app/private/receipts` folder and only their owner can open them; deleting the expense, or replacing the receipt, deletes the file. Include that folder in your backups.
- **Overdue tracking** — a daily scheduled command marks pending expenses whose due day has passed as `overdue`.
- **Due reminders by e-mail** — every morning, each user gets an e-mail listing their unpaid expenses due the next day, with the total. Sending e-mail (reminders and password reset) needs the `MAIL_*` settings in `.env` pointing to an SMTP service.
- **Export to Excel or CSV** — the fixed expense, variable expense, and template lists download exactly what they show (filters and search applied) as `.xlsx`, with real numbers and dates, or as `.csv` with `;` and decimal commas, which Excel in Portuguese opens directly.
- **Import from Excel or CSV** — variable expenses and templates can be loaded from a spreadsheet with the same columns as the export. The import window offers a template to download, with sample rows and a "Como preencher" sheet that explains what each column accepts. Amounts like `1.234,56` or `R$ 1234.56`, dates as `dd/mm/yyyy` or real Excel dates, and `3/10` installments, which create the remaining months, are understood; missing categories are created. If any row has an error, nothing is imported and every problem is listed by line. Rows that match an existing record (same name, amount, due date, and installment) are skipped and listed, unless the user turns on the option to import them anyway.
- **Lists filtered by period** — the fixed expense, variable expense, and budget lists start on the current month and year.
- **Lists that fit on a phone** — on phones the expense and template lists show each row as a card, with the status button and icon-only edit and delete buttons. Cards keep only the name, amount, and due date (templates also keep active); category, payment date, installment, and status columns appear from tablet width, and the month and active columns of the expense lists only on wide screens. The dashboard's upcoming list hides the category on phones.
- **Dashboard with filters** — filter the widgets by month and year:
    - **Stats Overview**: salary, fixed total, variable total, total spent, pending, overdue, paid, and remaining balance. Salary and spending cards show the change from the previous month (for example, "+12% em relação a abril"), green when it improved and red when it got worse.
    - **Committed salary**: a bar with the share of the month's salary already taken by expenses, split into paid, pending, and overdue, plus what is left (or how much spending exceeds the salary).
    - **Upcoming bills**: overdue expenses and those due in the next 7 days, fixed and variable together, each with a button to mark it as paid. It always starts from today and ignores the period filter.
    - **Expenses by Category**: pie chart breaking down spending per category (combining fixed and variable), in each category's color.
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

Log in with the user created by `php artisan make:filament-user`, or set `REGISTRATION_INVITE_CODE` in `.env` and sign up on the login page with that code.

### Scheduled tasks

Three commands run through Laravel's scheduler, in the application timezone:

- `expenses:generate-month`, on the 1st of each month at 00:05, creates the month's fixed expenses.
- `expenses:mark-overdue`, every day at 00:10, marks pending expenses past their due day as overdue.
- `expenses:send-due-reminders`, every day at 08:00, e-mails each user the expenses due the next day.

On the server, add the scheduler to cron:

```
* * * * * cd /path/to/finance-control && php artisan schedule:run >> /dev/null 2>&1
```

You can also run them by hand. `expenses:generate-month` takes `--month` (1–12) and `--year` to generate another period:

```bash
php artisan expenses:generate-month
php artisan expenses:generate-month --month=1 --year=2027
php artisan expenses:mark-overdue
php artisan expenses:send-due-reminders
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
4. The fixed expenses of each month are generated on the 1st. To generate another month, or after registering a new template mid-month, click **"Gerar despesas do mês"** on the **Dashboard**.
5. **Add Variable Expenses** as they happen (with installment support).
6. Use the status button in the lists to mark each expense as paid when settled. Expenses past their due day become overdue automatically.
7. Check the dashboard widgets for an at-a-glance view of your finances.

## Project Structure

```
app/
├── Actions/                     # Month generation, installments, overdue marking
├── Console/Commands/            # expenses:generate-month, expenses:mark-overdue, expenses:send-due-reminders
├── Data/                        # PeriodSummary (dashboard totals)
├── Enums/                       # DueMonthly, ExpenseStatus
├── Filament/Expenses/
│   ├── Actions/                 # Status toggle, delete-unless-in-use
│   ├── Pages/Dashboard.php      # Filtered dashboard + month-generation action
│   ├── Resources/               # CRUD for each model
│   ├── Support/                 # Shared form fields and period filters
│   └── Widgets/                 # StatsOverview, BudgetUsage, UpcomingExpenses, ExpensesByCategory, MonthlyEvolution
├── Models/                      # Eloquent models
├── Notifications/               # E-mail with the expenses due tomorrow
├── Providers/Filament/
│   └── ExpensesPanelProvider.php
├── Services/                    # ExpenseSummaryService (aggregated queries)
└── Spreadsheets/                # Excel/CSV reading and writing, and the importers
database/migrations/             # Schema definitions
routes/console.php               # Schedule
tests/                           # Unit and Feature tests
```
