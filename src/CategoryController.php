<?php

declare(strict_types=1);

final class CategoryController
{
    public function __construct(private CategoryRepository $categories, private NoteRepository $notes)
    {
    }

    public function store(): void
    {
        $input = Request::json();
        $name = $input['name'] ?? null;
        if (!is_string($name) || trim($name) === '') {
            Response::json(['errors' => ['name' => 'name must be a non-empty string']], 422);
        }

        Response::json(['data' => $this->categories->create(trim($name))], 201);
    }

    public function index(): void
    {
        Response::json(['data' => $this->categories->all()]);
    }

    public function destroy(int $id): void
    {
        if ($this->categories->find($id) === null) {
            Response::json(['error' => 'Category not found'], 404);
        }
        if ($this->notes->hasCategory($id)) {
            Response::json(['error' => 'Category has notes'], 409);
        }

        try {
            $deleted = $this->categories->delete($id);
        } catch (PDOException $error) {
            // Внешний ключ защищает от удаления, если заметка появилась после проверки.
            if (($error->errorInfo[1] ?? null) === 19) {
                Response::json(['error' => 'Category has notes'], 409);
            }
            throw $error;
        }
        if (!$deleted) {
            Response::json(['error' => 'Category not found'], 404);
        }

        Response::json(['data' => ['id' => $id, 'deleted' => true]]);
    }
}
