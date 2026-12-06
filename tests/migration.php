<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/NoteRepository.php';

$path = sys_get_temp_dir() . '/notes-migration-' . bin2hex(random_bytes(8)) . '.sqlite';
try {
    $old = new PDO('sqlite:' . $path);
    $old->exec('CREATE TABLE notes (
        id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL,
        text TEXT NOT NULL, created_at TEXT NOT NULL
    )');
    $old->exec("INSERT INTO notes VALUES (7, 'Старая', 'Сохранить', '2026-01-01')");
    $old = null;

    for ($attempt = 0; $attempt < 2; $attempt++) {
        $pdo = Database::connect($path);
        $notes = new NoteRepository($pdo);
        $note = $notes->find(7);
        if ($note !== [
            'id' => 7, 'title' => 'Старая', 'text' => 'Сохранить',
            'created_at' => '2026-01-01', 'category_id' => null,
        ]) {
            throw new RuntimeException('Old note changed after migration');
        }
        if ((int) $pdo->query('PRAGMA foreign_keys')->fetchColumn() !== 1) {
            throw new RuntimeException('Foreign keys must be enabled');
        }
    }
    $pdo->exec("INSERT INTO categories (id, name) VALUES (1, 'Учёба')");
    $notes->create('Новая', 'Проверка', 1);
    try {
        $pdo->exec('DELETE FROM categories WHERE id = 1');
        throw new RuntimeException('Foreign key allowed deleting an occupied category');
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) !== 19) {
            throw $error;
        }
    }
    echo "OK: migration preserves old notes, can repeat, and enforces foreign keys\n";
} finally {
    $notes = null;
    $pdo = null;
    if (is_file($path)) {
        unlink($path);
    }
}
