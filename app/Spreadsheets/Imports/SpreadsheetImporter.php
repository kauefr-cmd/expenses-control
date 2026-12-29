<?php

namespace App\Spreadsheets\Imports;

use App\Filament\Expenses\Support\CategoryColors;
use App\Models\Category;
use App\Models\User;
use App\Spreadsheets\CellValue;
use App\Spreadsheets\ImportResult;
use App\Spreadsheets\SpreadsheetColumn;
use App\Spreadsheets\SpreadsheetImportException;
use App\Spreadsheets\SpreadsheetReader;
use App\Spreadsheets\SpreadsheetRow;
use App\Spreadsheets\SpreadsheetSheet;
use App\Spreadsheets\SpreadsheetWriter;
use Closure;
use Illuminate\Support\Facades\DB;

abstract class SpreadsheetImporter
{
    protected const NAME_HINT = 'Nome da conta, até 255 caracteres.';

    protected const CATEGORY_HINT = 'Nome da categoria. Maiúsculas e acentos não importam; se ela ainda não existir, é criada.';

    protected const AMOUNT_HINT = 'Valor em reais, maior que zero: 1.234,56, 99,90 ou R$ 99,90.';

    private const TEMPLATE_SHEET = 'Modelo';

    private const INSTRUCTIONS_SHEET = 'Como preencher';

    private const INSTRUCTIONS_NOTES = [
        'Apague as linhas de exemplo da aba Modelo e preencha uma conta por linha. Só a primeira aba é importada.',
        'As colunas podem ficar em qualquer ordem, e colunas a mais são ignoradas.',
        'Também dá para importar um arquivo .csv com as mesmas colunas, separado por ponto e vírgula ou vírgula.',
        'Se alguma linha tiver erro, nada é importado e o site mostra a linha e a coluna de cada problema.',
        'O que já estiver cadastrado com o mesmo nome, valor e vencimento é pulado, a não ser que você peça para importar mesmo assim.',
    ];

    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly SpreadsheetWriter $writer,
    ) {}

    /**
     * @return array<string, SpreadsheetColumn>
     */
    abstract public function columns(): array;

    /**
     * @return list<array<string, mixed>>
     */
    abstract protected function exampleRows(): array;

    /**
     * @return array<string, mixed>
     */
    abstract protected function parse(SpreadsheetRow $row): array;

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  Closure(string): int  $categoryId
     * @return array{int, list<string>}
     */
    abstract protected function save(User $user, array $records, Closure $categoryId, bool $importDuplicates): array;

    abstract protected function recordsLabel(int $count): string;

    public function import(User $user, string $path, string $extension, bool $importDuplicates = false): ImportResult
    {
        $rows = $this->reader->read($path, $extension, $this->columns());
        $records = array_map(fn (SpreadsheetRow $row): array => $this->parse($row), $rows);
        $errors = array_merge(...array_map(fn (SpreadsheetRow $row): array => $row->errors(), $rows));

        if ($errors !== []) {
            throw new SpreadsheetImportException($errors);
        }

        return DB::transaction(function () use ($user, $records, $importDuplicates): ImportResult {
            $categoriesBefore = Category::query()->whereBelongsTo($user)->count();
            [$created, $skipped] = $this->save($user, $records, $this->categoryResolver($user), $importDuplicates);

            return new ImportResult(
                $created,
                Category::query()->whereBelongsTo($user)->count() - $categoriesBefore,
                $skipped,
            );
        });
    }

    public function summary(ImportResult $result): string
    {
        $records = $this->recordsLabel($result->records);

        return match ($result->categories) {
            0 => $records,
            1 => "{$records} e 1 categoria criada",
            default => "{$records} e {$result->categories} categorias criadas",
        };
    }

    public function template(): string
    {
        $examples = $this->exampleRows();
        $headers = array_keys($examples[0]);

        return $this->writer->workbook([
            new SpreadsheetSheet(
                $headers,
                array_map(array_values(...), $examples),
                self::TEMPLATE_SHEET,
                array_fill(0, count($headers), 18.0),
            ),
            new SpreadsheetSheet(
                ['Coluna', 'Obrigatória', 'Como preencher'],
                [
                    ...array_map(
                        fn (SpreadsheetColumn $column): array => [$column->label, $column->required ? 'Sim' : 'Não', $column->hint],
                        array_values($this->columns()),
                    ),
                    [],
                    ...array_map(fn (string $note): array => [$note], self::INSTRUCTIONS_NOTES),
                ],
                self::INSTRUCTIONS_SHEET,
                [20.0, 13.0, 100.0],
            ),
        ]);
    }

    protected static function categoryKey(string $name): string
    {
        return CellValue::normalized($name);
    }

    /**
     * @return Closure(string): int
     */
    private function categoryResolver(User $user): Closure
    {
        $ids = Category::query()
            ->whereBelongsTo($user)
            ->orderBy('id')
            ->get(['id', 'name'])
            ->reverse()
            ->mapWithKeys(fn (Category $category): array => [self::categoryKey($category->name) => $category->id])
            ->all();

        return function (string $name) use (&$ids, $user): int {
            return $ids[self::categoryKey($name)] ??= Category::query()->create([
                'user_id' => $user->id,
                'name' => $name,
                'color' => CategoryColors::forIndex(Category::query()->whereBelongsTo($user)->count()),
            ])->id;
        };
    }
}
