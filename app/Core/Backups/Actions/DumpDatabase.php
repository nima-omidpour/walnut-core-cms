<?php

declare(strict_types=1);

namespace App\Core\Backups\Actions;

use App\Core\Backups\Exceptions\BackupFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;

/**
 * Writes the whole database to one file in `$directory`, in plain PHP over PDO: shared hosts
 * often have no `mysqldump` binary or forbid running programs (ADR 0011).
 *
 * - MySQL and MariaDB: `database.sql`, a standard dump (DROP, CREATE, INSERT) that phpMyAdmin or
 *   `mysql` can import. It is read inside one `REPEATABLE READ` snapshot, so every table is from the
 *   same moment while the site keeps running. Tables that only hold transient data (cache,
 *   sessions, queue) keep their structure but no rows.
 * - SQLite (development): `database.sqlite`, made with `VACUUM INTO`.
 */
final class DumpDatabase
{
    public function handle(string $directory): string
    {
        $driver = DB::connection()->getDriverName();

        return match ($driver) {
            'mysql', 'mariadb' => $this->dumpMysql($directory.'/database.sql'),
            'sqlite' => $this->dumpSqlite($directory.'/database.sqlite'),
            default => throw BackupFailed::unsupportedDatabase($driver),
        };
    }

    private function dumpSqlite(string $path): string
    {
        DB::statement('VACUUM INTO ?', [$path]);

        return $path;
    }

    private function dumpMysql(string $path): string
    {
        $chunk = max(100, (int) config('walnut.backups.database_chunk', 1000));
        /** @var list<string> $skipRows */
        $skipRows = (array) config('walnut.backups.skip_rows', []);

        $pdo = DB::connection()->getPdo();
        $tables = array_column(Schema::getTables(), 'name');
        sort($tables);

        $file = fopen($path, 'wb');
        if ($file === false) {
            throw BackupFailed::failed('writing the database dump');
        }

        try {
            fwrite($file, '-- Walnut CMS database backup, created '.now()->utc()->toDateTimeString()." UTC\n");
            fwrite($file, "-- Restore: import this file in phpMyAdmin (Import) or run: mysql -u USER -p DATABASE < database.sql\n\n");
            fwrite($file, "SET NAMES utf8mb4;\nSET time_zone = '+00:00';\nSET FOREIGN_KEY_CHECKS = 0;\nSET UNIQUE_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

            // One consistent snapshot of every InnoDB table.
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

            foreach ($tables as $table) {
                $name = $this->identifier((string) $table);
                $statement = $pdo->query("SHOW CREATE TABLE `{$name}`");
                $create = $statement === false ? false : $statement->fetch(PDO::FETCH_NUM);
                if (! is_array($create) || ! isset($create[1])) {
                    throw BackupFailed::failed('reading the structure of table '.$name);
                }

                fwrite($file, "DROP TABLE IF EXISTS `{$name}`;\n{$create[1]};\n\n");

                if (! in_array($name, $skipRows, true)) {
                    $this->dumpRows($pdo, $file, $name, $chunk);
                }
            }

            $pdo->exec('COMMIT');
            fwrite($file, "SET FOREIGN_KEY_CHECKS = 1;\nSET UNIQUE_CHECKS = 1;\n");
        } finally {
            fclose($file);
        }

        return $path;
    }

    /**
     * @param  resource  $file
     */
    private function dumpRows(PDO $pdo, $file, string $table, int $chunk): void
    {
        $columns = Schema::getColumns($table);
        $names = array_map(fn (array $column): string => $this->identifier((string) $column['name']), $columns);
        if ($names === []) {
            return;
        }

        // Walk by `id` when it is a whole number (fast on big tables), otherwise by offset.
        $keyset = false;
        foreach ($columns as $column) {
            if ($column['name'] === 'id' && str_contains(strtolower((string) $column['type_name']), 'int')) {
                $keyset = true;
            }
        }
        $order = $keyset ? '`id`' : '`'.$names[0].'`';
        $list = '`'.implode('`,`', $names).'`';

        $last = null;
        $offset = 0;
        do {
            $where = $keyset && $last !== null ? ' WHERE `id` > '.$last : '';
            $limit = $keyset ? " LIMIT {$chunk}" : " LIMIT {$chunk} OFFSET {$offset}";
            $statement = $pdo->query("SELECT * FROM `{$table}`{$where} ORDER BY {$order}{$limit}");
            $rows = $statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);
            if ($rows === []) {
                break;
            }

            $values = [];
            foreach ($rows as $row) {
                $values[] = '('.implode(',', array_map(fn (mixed $value): string => $this->literal($pdo, $value), array_values($row))).')';
            }
            fwrite($file, "INSERT INTO `{$table}` ({$list}) VALUES\n".implode(",\n", $values).";\n");

            if ($keyset) {
                $last = (int) end($rows)['id'];
            }
            $offset += $chunk;
        } while (count($rows) === $chunk);

        fwrite($file, "\n");
    }

    private function literal(PDO $pdo, mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value) => (string) $value,
            is_float($value) => sprintf('%.17g', $value),
            is_string($value) && $value !== '' && ! mb_check_encoding($value, 'UTF-8') => '0x'.bin2hex($value),
            default => (string) $pdo->quote((string) $value),
        };
    }

    /** Table and column names come from the database; refuse anything unusual rather than quote it. */
    private function identifier(string $name): string
    {
        if (preg_match('/^[A-Za-z0-9_$]+$/', $name) !== 1) {
            throw BackupFailed::failed('reading a table or column with an unusual name');
        }

        return $name;
    }
}
