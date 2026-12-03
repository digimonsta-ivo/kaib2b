<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Koneksi database (PDO) + helper query dengan prepared statement.
 * Mendukung driver mysql dan sqlite (ganti DB_DRIVER di .env).
 * Dipakai oleh Repository di setiap modul; controller tidak memanggil SQL langsung.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = require BASE_PATH . '/config/database.php';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // prepared statement asli di server
        ];

        if ($config['driver'] === 'sqlite') {
            self::$pdo = new PDO('sqlite:' . $config['sqlite'], null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database']
        );
        self::$pdo = new PDO($dsn, $config['username'], $config['password'], $options);
        self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        return self::$pdo;
    }

    /** @return list<array<string, mixed>> */
    public static function select(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function first(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** Jalankan UPDATE/DELETE, kembalikan jumlah baris terpengaruh. */
    public static function execute(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    /**
     * INSERT dari array kolom => nilai. Nama kolom berasal dari kode (bukan input user),
     * tetapi tetap dicek dengan regex sebagai pengaman tambahan.
     * @param array<string, mixed> $data
     */
    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        self::assertIdentifiers([$table, ...$columns]);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', array_fill(0, count($columns), '?'))
        );
        self::run($sql, array_values($data));
        return (int) self::connection()->lastInsertId();
    }

    /**
     * UPDATE sederhana: Database::update('companies', ['name' => 'X'], 'id = ?', [5]).
     * @param array<string, mixed> $data
     */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        self::assertIdentifiers([$table, ...array_keys($data)]);
        $sets = implode(', ', array_map(static fn (string $col): string => "{$col} = ?", array_keys($data)));
        return self::execute("UPDATE {$table} SET {$sets} WHERE {$where}", [...array_values($data), ...$whereParams]);
    }

    /**
     * Jalankan beberapa query sebagai satu kesatuan: semua berhasil atau semua dibatalkan.
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function driver(): string
    {
        return (string) self::connection()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    private static function run(string $sql, array $params): PDOStatement
    {
        $statement = self::connection()->prepare($sql);
        $position = 1;
        foreach ($params as $key => $value) {
            // Integer di-bind sebagai INT agar LIMIT/OFFSET bekerja tanpa emulasi
            $type = match (true) {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $statement->bindValue(is_int($key) ? $position++ : $key, $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    /** @param list<string> $names */
    private static function assertIdentifiers(array $names): void
    {
        foreach ($names as $name) {
            if (!preg_match('/^[a-z_][a-z0-9_]*$/', $name)) {
                throw new \InvalidArgumentException("Nama tabel/kolom tidak valid: {$name}");
            }
        }
    }
}
