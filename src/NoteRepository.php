<?php

declare(strict_types=1);

/**
 * Доступ к данным таблицы notes через PDO.
 */
final class NoteRepository
{
    /**
     * Принимает подключение к БД для выполнения SQL-запросов.
     *
     * @param PDO $pdo Подключение к SQLite, созданное в Database::connect().
     */
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Возвращает все заметки или заметки выбранной категории.
     *
     * @return array<int, array<string, mixed>> Список заметок из таблицы notes.
     */
    public function all(?int $categoryId = null): array
    {
        $sql = 'SELECT id, title, text, created_at, category_id FROM notes';
        $parameters = [];
        if ($categoryId !== null) {
            $sql .= ' WHERE category_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }
        $statement = $this->pdo->prepare($sql . ' ORDER BY id DESC');
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    /**
     * Создаёт новую заметку в БД.
     *
     * @param string $title Заголовок заметки, уже проверенный контроллером.
     * @param string $text Текст заметки, уже проверенный контроллером.
     * @param int|null $categoryId ID категории или null.
     *
     * @return array<string, mixed> Созданная заметка.
     */
    public function create(string $title, string $text, ?int $categoryId = null): array
    {
        $createdAt = date(DATE_ATOM);
        $statement = $this->pdo->prepare(
            'INSERT INTO notes (title, text, created_at, category_id)
            VALUES (:title, :text, :created_at, :category_id)'
        );
        $statement->execute([
            'title' => $title,
            'text' => $text,
            'created_at' => $createdAt,
            'category_id' => $categoryId,
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'title' => $title,
            'text' => $text,
            'created_at' => $createdAt,
            'category_id' => $categoryId,
        ];
    }

    /**
     * Ищет одну заметку по id.
     *
     * @param int $id Идентификатор заметки из URL.
     *
     * @return array<string, mixed>|null Массив с заметкой или null, если записи нет.
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, title, text, created_at, category_id FROM notes WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $note = $statement->fetch();

        return $note === false ? null : $note;
    }

    public function hasCategory(int $categoryId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM notes WHERE category_id = :category_id LIMIT 1');
        $statement->execute(['category_id' => $categoryId]);

        return $statement->fetchColumn() !== false;
    }
}
