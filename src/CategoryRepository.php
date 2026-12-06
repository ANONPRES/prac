<?php

declare(strict_types=1);

final class CategoryRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(string $name): array
    {
        $statement = $this->pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
        $statement->execute(['name' => $name]);

        return ['id' => (int) $this->pdo->lastInsertId(), 'name' => $name];
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT id, name FROM categories ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();

        return $category === false ? null : $category;
    }

    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
