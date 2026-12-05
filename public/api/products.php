<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

$id = $_GET['id'] ?? null;

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

function validateProduct($input)
{
    $errors = [];

    if (!isset($input['name']) || !is_string($input['name']) || trim($input['name']) === '') {
        $errors['name'] = 'name is required';
    } elseif (strlen($input['name']) > 100) {
        $errors['name'] = 'name must be at most 100 characters';
    }

    if (!isset($input['price']) || !is_numeric($input['price']) || $input['price'] < 0) {
        $errors['price'] = 'price must be a number >= 0';
    }

    if (isset($input['stock']) && (!is_int($input['stock']) || $input['stock'] < 0)) {
        $errors['stock'] = 'stock must be an integer >= 0';
    }

    return $errors;
}

if ($method === 'GET') {
    if ($id === null) {
        $stmt = $pdo->prepare('SELECT * FROM products ORDER BY id');
        $stmt->execute();
        echo json_encode($stmt->fetchAll());
    } else {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            echo json_encode($product);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        }
    }
}

elseif ($method === 'POST') {
    $errors = validateProduct($input);
    if (count($errors) > 0) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $errors]);
        exit;
    }

    $stock = $input['stock'] ?? 0;
    $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
    $stmt->execute([trim($input['name']), $input['price'], $stock]);

    http_response_code(201);
    echo json_encode([
        'id' => (int) $pdo->lastInsertId(),
        'name' => trim($input['name']),
        'price' => $input['price'],
        'stock' => $stock,
    ]);
}

elseif ($method === 'PUT') {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $errors = validateProduct($input);
    if (count($errors) > 0) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $errors]);
        exit;
    }

    $stock = $input['stock'] ?? 0;
    $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
    $stmt->execute([trim($input['name']), $input['price'], $stock, $id]);

    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch());
}

elseif ($method === 'DELETE') {
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['deleted' => true]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    }
}

else {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
}
