<?php

declare(strict_types=1);

/**
 * Подключение к SQLite и инициализация схемы приложения.
 */
final class Database
{
    /**
     * Создаёт PDO-подключение к SQLite-файлу.
     *
     * @param string $path Абсолютный или относительный путь к SQLite-файлу.
     *
     * @return PDO Подключение с режимом ошибок через исключения.
     */
    public static function connect(string $path): PDO
    {
        $dir = dirname($path);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        self::createTables($pdo);

        return $pdo;
    }

    /** Создаёт таблицы и обновляет старую базу без потери заметок. */
    private static function createTables(PDO $pdo): void
    {
        $pdo->beginTransaction();
        try {
            $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
            $pdo->exec($schema);
            $columns = $pdo->query('PRAGMA table_info(notes)')->fetchAll();
            if (!in_array('category_id', array_column($columns, 'name'), true)) {
                $pdo->exec(
                    'ALTER TABLE notes ADD COLUMN category_id INTEGER DEFAULT NULL
                    REFERENCES categories(id) ON DELETE RESTRICT'
                );
            }
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
