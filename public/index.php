<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Request.php';
require_once __DIR__ . '/../src/Response.php';
require_once __DIR__ . '/../src/NoteRepository.php';
require_once __DIR__ . '/../src/NoteController.php';

require_once __DIR__ . '/../src/CategoryRepository.php';
require_once __DIR__ . '/../src/CategoryController.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

if ($method === 'GET' && $path === '/') {
    Response::json([
        'name' => 'Native PHP Notes API Starter',
        'message' => 'Open /api/ping or /api/notes',
    ]);
}

if ($method === 'GET' && $path === '/api/ping') {
    Response::json(['status' => 'ok']);
}

$pdo = Database::connect(__DIR__ . '/../data/database.sqlite');
$notes = new NoteRepository($pdo);
$categories = new CategoryRepository($pdo);
$controller = new NoteController($notes, $categories);
$categoryController = new CategoryController($categories, $notes);

if ($path === '/api/categories') {
    if ($method === 'GET') {
        $categoryController->index();
    }
    if ($method === 'POST') {
        $categoryController->store();
    }
    Response::methodNotAllowed(['GET', 'POST']);
}

if (preg_match('#^/api/categories/(\d+)$#', $path, $matches)) {
    if ($method === 'DELETE') {
        $categoryController->destroy((int) $matches[1]);
    }
    Response::methodNotAllowed(['DELETE']);
}

if ($path === '/api/notes') {
    if ($method === 'GET') {
        $controller->index();
    }

    if ($method === 'POST') {
        $controller->store();
    }

    Response::methodNotAllowed(['GET', 'POST']);
}

if ($method === 'GET' && preg_match('#^/api/notes/(\d+)$#', $path, $matches)) {
    $controller->show((int) $matches[1]);
}

Response::json(['error' => 'Route not found'], 404);
