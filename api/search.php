<?php
header('Content-Type: application/json');
$config = require __DIR__ . '/../includes/config.php';

$ingredients = trim($_GET['ingredients'] ?? '');
$cuisine     = trim($_GET['cuisine'] ?? '');
$diet        = trim($_GET['diet'] ?? '');
$maxTime     = (int)($_GET['maxReadyTime'] ?? 0);

$params = [
    'apiKey'             => $config['spoonacular_key'],
    'includeIngredients' => $ingredients,
    'cuisine'            => $cuisine,
    'diet'               => $diet,
    'number'             => 12,
    'addRecipeNutrition' => 'true',
];
if ($maxTime > 0) {
    $params['maxReadyTime'] = $maxTime;
}

$url = 'https://api.spoonacular.com/recipes/complexSearch?' . http_build_query(array_filter($params));

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
]);
$response = curl_exec($ch);

if ($response === false) {
    http_response_code(502);
    echo json_encode(['error' => 'Could not reach the recipe service.']);
    exit;
}

echo $response;