<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'login']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method']);
    exit;
}

$userId   = $_SESSION['user_id'];
$recipeId = (int)($_POST['recipe_id'] ?? 0);
$title    = trim($_POST['title'] ?? '');
$image    = trim($_POST['image'] ?? '');

// Only accept normal https image links
if ($image !== '' && !preg_match('#^https://#i', $image)) {
    $image = '';
}
if ($recipeId <= 0 || $title === '') {
    http_response_code(400);
    echo json_encode(['error' => 'bad request']);
    exit;
}

$check = $pdo->prepare('SELECT id FROM favourites WHERE user_id = ? AND recipe_id = ?');
$check->execute([$userId, $recipeId]);

if ($check->fetch()) {
    $del = $pdo->prepare('DELETE FROM favourites WHERE user_id = ? AND recipe_id = ?');
    $del->execute([$userId, $recipeId]);
    echo json_encode(['favourited' => false]);
} else {
    $ins = $pdo->prepare('INSERT INTO favourites (user_id, recipe_id, title, image) VALUES (?, ?, ?, ?)');
    $ins->execute([$userId, $recipeId, mb_substr($title, 0, 255), mb_substr($image, 0, 255)]);
    echo json_encode(['favourited' => true]);
}