<?php
session_start();
require 'includes/db.php';
$config = require 'includes/config.php';

$id = (int)($_GET['id'] ?? 0);
$recipe = null;

if ($id > 0) {
    $url = "https://api.spoonacular.com/recipes/{$id}/information?" . http_build_query([
        'apiKey' => $config['spoonacular_key'],
        'includeNutrition' => 'true',
    ]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $response = curl_exec($ch);
    if ($response !== false) {
        $data = json_decode($response, true);
        if (isset($data['id'])) {
            $recipe = $data;
        }
    }
}

// Save to history if logged in
if ($recipe && isset($_SESSION['user_id'])) {
    $del = $pdo->prepare('DELETE FROM viewed_recipes WHERE user_id = ? AND recipe_id = ?');
    $del->execute([$_SESSION['user_id'], $recipe['id']]);
    $ins = $pdo->prepare('INSERT INTO viewed_recipes (user_id, recipe_id, title, image) VALUES (?, ?, ?, ?)');
    $ins->execute([$_SESSION['user_id'], $recipe['id'], $recipe['title'], $recipe['image'] ?? '']);
}

$calories = null;
if ($recipe && isset($recipe['nutrition']['nutrients'])) {
    foreach ($recipe['nutrition']['nutrients'] as $n) {
        if ($n['name'] === 'Calories') { $calories = round($n['amount']); break; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $recipe ? htmlspecialchars($recipe['title']) : 'Recipe' ?> - Savoury Scrolls</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <p><a href="index.php">&larr; Back to search</a></p>

<?php if (!$recipe): ?>
  <p class="error">Sorry, that recipe could not be loaded.</p>
<?php else: ?>
  <div class="recipe">
    <h1><?= htmlspecialchars($recipe['title']) ?></h1>
    <?php if (!empty($recipe['image'])): ?>
      <img src="<?= htmlspecialchars($recipe['image']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>">
    <?php endif; ?>

    <p>
      <strong>Ready in:</strong> <?= (int)($recipe['readyInMinutes'] ?? 0) ?> min |
      <strong>Servings:</strong> <?= (int)($recipe['servings'] ?? 0) ?>
      <?php if ($calories !== null): ?> | <strong>Calories:</strong> <?= $calories ?> kcal<?php endif; ?>
    </p>

    <h2>Ingredients</h2>
    <ul>
      <?php foreach (($recipe['extendedIngredients'] ?? []) as $ing): ?>
        <li><?= htmlspecialchars($ing['original']) ?></li>
      <?php endforeach; ?>
    </ul>

    <h2>Instructions</h2>
    <?php $steps = $recipe['analyzedInstructions'][0]['steps'] ?? []; ?>
    <?php if ($steps): ?>
      <ol>
        <?php foreach ($steps as $s): ?>
          <li><?= htmlspecialchars($s['step']) ?></li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?>
      <p>No step-by-step instructions available for this recipe.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>
</body>
</html>