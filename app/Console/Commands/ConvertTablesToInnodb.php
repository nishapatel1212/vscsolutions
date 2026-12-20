<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ConvertTablesToInnodb extends Command
{
    /**
     * php artisan db:convert-innodb [--dry-run] [--skip-fk]
     *
     * One-off migration-adjacent command (not a migration itself, since it
     * needs to run against an already-live MyISAM database where the engine
     * was never set — see config/database.php's mysql.engine, now InnoDB
     * for every table created from here on). Converts every MyISAM table
     * in the current database to InnoDB, then re-adds the foreign key
     * constraints the migrations already declared via ->constrained(...)
     * (MyISAM silently ignores FK clauses, so they were never actually
     * created even though the migrations "ran" successfully).
     *
     * Never deletes rows. If a column has orphaned values (pointing at a
     * parent row that no longer exists), that one FK is skipped and
     * reported instead of being added — fix the data first, then re-run.
     */
    protected $signature = 'db:convert-innodb {--dry-run : Preview without changing anything} {--skip-fk : Only convert storage engine, skip adding foreign key constraints}';

    protected $description = 'Convert MyISAM tables to InnoDB and restore the foreign key constraints MyISAM silently dropped';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $skipFk = (bool) $this->option('skip-fk');

        $database = DB::connection()->getDatabaseName();

        $myIsamTables = collect(DB::select(
            "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND ENGINE = 'MyISAM'",
            [$database]
        ))->pluck('TABLE_NAME');

        if ($myIsamTables->isEmpty()) {
            $this->info('No MyISAM tables found — nothing to convert.');
        } else {
            $this->info(($dryRun ? '[dry-run] ' : '') . "Converting {$myIsamTables->count()} table(s) to InnoDB:");

            foreach ($myIsamTables as $table) {
                $this->line("  - {$table}");

                if (!$dryRun) {
                    DB::statement("ALTER TABLE `{$table}` ENGINE=InnoDB");
                    Log::info('Converted table to InnoDB', ['table' => $table]);
                }
            }
        }

        if ($skipFk) {
            $this->info('Skipping foreign key restoration (--skip-fk).');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info('Restoring foreign key constraints declared in migrations...');

        $relations = $this->discoverForeignKeys();

        if ($relations->isEmpty()) {
            $this->warn('No ->constrained(...) foreign keys could be parsed from database/migrations/.');

            return self::SUCCESS;
        }

        $existing = $this->existingConstraintColumns($database);

        foreach ($relations as $relation) {
            $this->applyForeignKey($relation, $existing, $dryRun);
        }

        return self::SUCCESS;
    }

    /**
     * Parses database/migrations/*.php for `$table->foreignId('col')->...->constrained(...)->...OnDelete()`
     * chains, matching each one to the table it was added to (the nearest
     * preceding Schema::create()/Schema::table() call in the same file).
     * Deliberately does not try to parse spatie/permission's dynamic
     * `$table->foreign($variable)` calls in create_permission_tables.php —
     * those use runtime variables, not literal strings, and spatie
     * manages that schema itself.
     *
     * @return \Illuminate\Support\Collection<int, array{table: string, column: string, references: string, onDelete: string}>
     */
    private function discoverForeignKeys()
    {
        $relations = collect();

        foreach (File::glob(database_path('migrations/*.php')) as $path) {
            $content = File::get($path);

            $tableOffsets = [];
            foreach (['Schema::create', 'Schema::table'] as $call) {
                if (preg_match_all('/' . preg_quote($call, '/') . "\(\s*['\"](\\w+)['\"]/", $content, $m, PREG_OFFSET_CAPTURE)) {
                    foreach ($m[1] as $i => $match) {
                        $tableOffsets[] = ['offset' => $m[0][$i][1], 'table' => $match[0]];
                    }
                }
            }
            usort($tableOffsets, fn ($a, $b) => $a['offset'] <=> $b['offset']);

            if (!preg_match_all("/foreignId\(\s*['\"](\\w+)['\"]\s*\)(.*?);/s", $content, $fkMatches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach ($fkMatches[1] as $i => $columnMatch) {
                $column = $columnMatch[0];
                $chain = $fkMatches[2][$i][0];
                $offset = $fkMatches[0][$i][1];

                if (!str_contains($chain, 'constrained')) {
                    continue; // foreignId() without ->constrained(...) was never meant to be a real FK.
                }

                $table = null;
                foreach ($tableOffsets as $t) {
                    if ($t['offset'] <= $offset) {
                        $table = $t['table'];
                    } else {
                        break;
                    }
                }
                if (!$table) {
                    continue;
                }

                $references = preg_match("/constrained\(\s*['\"](\\w+)['\"]\s*\)/", $chain, $refMatch)
                    ? $refMatch[1]
                    : Str::plural(Str::beforeLast($column, '_id'));

                $onDelete = match (true) {
                    str_contains($chain, 'cascadeOnDelete') => 'CASCADE',
                    str_contains($chain, 'nullOnDelete') => 'SET NULL',
                    str_contains($chain, 'restrictOnDelete') => 'RESTRICT',
                    (bool) preg_match("/onDelete\(\s*['\"]cascade['\"]/i", $chain) => 'CASCADE',
                    (bool) preg_match("/onDelete\(\s*['\"]set\s*null['\"]/i", $chain) => 'SET NULL',
                    (bool) preg_match("/onDelete\(\s*['\"]restrict['\"]/i", $chain) => 'RESTRICT',
                    default => 'RESTRICT',
                };

                $relations->push([
                    'table' => $table,
                    'column' => $column,
                    'references' => $references,
                    'onDelete' => $onDelete,
                ]);
            }
        }

        return $relations->unique(fn ($r) => $r['table'] . '.' . $r['column']);
    }

    /**
     * Columns that already have a real FK constraint (e.g. added by hand
     * before this command existed) — never touched again.
     */
    private function existingConstraintColumns(string $database): array
    {
        $rows = DB::select(
            "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL",
            [$database]
        );

        return collect($rows)->map(fn ($r) => "{$r->TABLE_NAME}.{$r->COLUMN_NAME}")->flip()->toArray();
    }

    private function applyForeignKey(array $relation, array $existing, bool $dryRun): void
    {
        ['table' => $table, 'column' => $column, 'references' => $references, 'onDelete' => $onDelete] = $relation;
        $label = "{$table}.{$column} -> {$references}.id ({$onDelete})";

        if (!Schema::hasTable($table) || !Schema::hasTable($references)) {
            $this->warn("  skip {$label}: table missing (probably not migrated here)");

            return;
        }

        if (isset($existing["{$table}.{$column}"])) {
            $this->line("  already has a constraint, skipping: {$label}");

            return;
        }

        $orphans = DB::table($table)
            ->whereNotNull($column)
            ->whereNotIn($column, function ($query) use ($references) {
                $query->select('id')->from($references);
            })
            ->count();

        if ($orphans > 0) {
            $this->error("  SKIPPED {$label}: {$orphans} orphaned row(s) in {$table}.{$column} with no matching {$references}.id — fix the data, then re-run.");
            Log::warning('Skipped foreign key due to orphaned rows', $relation + ['orphans' => $orphans]);

            return;
        }

        if ($dryRun) {
            $this->line("  [dry-run] would add constraint: {$label}");

            return;
        }

        $constraintName = "{$table}_{$column}_foreign";
        DB::statement(
            "ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraintName}` FOREIGN KEY (`{$column}`) REFERENCES `{$references}`(`id`) ON DELETE {$onDelete}"
        );
        $this->info("  added constraint: {$label}");
        Log::info('Added foreign key constraint', $relation);
    }
}
