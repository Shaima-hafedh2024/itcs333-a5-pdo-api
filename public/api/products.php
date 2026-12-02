<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// GET: List all products or get a single product
if ($method === 'GET') {

    if (isset($_GET['id'])) {

        $stmt = $pdo->prepare(
            "SELECT * FROM products WHERE id = :id"
        );

        $stmt->execute(['id' => $_GET['id']]);

        $product = $stmt->fetch();

        if (!$product) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        } else {
            http_response_code(200);
            echo json_encode($product);
        }

    } else {

        $stmt = $pdo->prepare(
            "SELECT * FROM products ORDER BY id"
        );

        $stmt->execute();

        http_response_code(200);
        echo json_encode($stmt->fetchAll());
    }

    exit;
}

// Validate product data
function validateProduct(array $data): array
{
    $errors = [];

    if (
        !isset($data['name']) ||
        !is_string($data['name']) ||
        trim($data['name']) === '' ||
        strlen($data['name']) > 100
    ) {
        $errors['name'] = 'Name must be 1-100 characters';
    }

    if (
        !isset($data['price']) ||
        !is_numeric($data['price']) ||
        $data['price'] < 0
    ) {
        $errors['price'] = 'Price must be a non-negative number';
    }

    if (
        array_key_exists('stock', $data) &&
        (!is_int($data['stock']) || $data['stock'] < 0)
    ) {
        $errors['stock'] = 'Stock must be a non-negative integer';
    }

    return $errors;
}

if ($method === 'POST') {

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        $data = [];
    }

    $errors = validateProduct($data);

    if (!empty($errors)) {
        http_response_code(422);

        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);

        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO products (name, price, stock)
         VALUES (:name, :price, :stock)"
    );

    $stmt->execute([
        'name' => $data['name'],
        'price' => $data['price'],
        'stock' => $data['stock'] ?? 0
    ]);

    $id = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    http_response_code(201);
    echo json_encode($stmt->fetch());

    exit;
}

if ($method === 'PUT') {

    $id = $_GET['id'] ?? null;

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        $data = [];
    }

    $errors = validateProduct($data);

    if (!empty($errors)) {
        http_response_code(422);

        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);

        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE products
         SET name = :name, price = :price, stock = :stock
         WHERE id = :id"
    );

    $stmt->execute([
        'name' => $data['name'],
        'price' => $data['price'],
        'stock' => $data['stock'] ?? 0,
        'id' => $id
    ]);

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    http_response_code(200);
    echo json_encode($stmt->fetch());

    exit;
}
if ($method === 'DELETE') {

    $id = $_GET['id'] ?? null;

    $stmt = $pdo->prepare(
        "DELETE FROM products WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    } else {
        http_response_code(200);
        echo json_encode(['deleted' => true]);
    }

    exit;
}

http_response_code(501);
echo json_encode(['error' => 'not implemented']);