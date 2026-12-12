<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $instance = null;

    public static function connect(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
            ]);
            self::$instance->exec("SET time_zone = '+08:00'");
        } catch (PDOException $exception) {
            if (DEBUG_MODE) {
                throw $exception;
            }

            http_response_code(500);
            exit('Database connection error. Please try again later.');
        }

        return self::$instance;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $statement = self::connect()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::query($sql, $params);

        return (int) self::connect()->lastInsertId();
    }

    public static function count(string $sql, array $params = []): int
    {
        return (int) self::query($sql, $params)->fetchColumn();
    }

    public static function paginate(
        string $sql,
        array $params,
        int $page,
        int $perPage = ITEMS_PER_PAGE,
        ?string $countSql = null
    ): array {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $countSource = $countSql ?? preg_replace('/\s+ORDER\s+BY\s+.+$/is', '', trim($sql));
        $countSource = $countSource ?: $sql;
        $total = self::count("SELECT COUNT(*) FROM ($countSource) AS paginated_rows", $params);
        $offset = ($page - 1) * $perPage;
        $rows = self::fetchAll("$sql LIMIT $perPage OFFSET $offset", $params);

        return [
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function transaction(callable $callback): mixed
    {
        $connection = self::connect();
        $ownsTransaction = !$connection->inTransaction();

        if ($ownsTransaction) {
            $connection->beginTransaction();
        }

        try {
            $result = $callback();
            if ($ownsTransaction) {
                $connection->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }
}
