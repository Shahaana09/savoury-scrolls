<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT recipe_id, title, image FROM favourites
     WHERE user_id = ? ORDER BY created_at DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My favourites - Savoury Scrolls</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <p><a href="index.php">&larr; Back to search</a></p>
  <h1>My favourites</h1>

  <?php if (!$rows): ?>
    <p>No favourites yet. Open a recipe and click the heart button to save it.</p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($rows as $r): ?>
        <a class="card" href="recipe.php?id=<?= (int)$r['recipe_id'] ?>">
          <?php if ($r['image']): ?>
            <img src="<?= htmlspecialchars($r['image']) ?>" alt="<?= htmlspecialchars($r['title']) ?>">
          <?php endif; ?>
          <h3><?= htmlspecialchars($r['title']) ?></h3>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</body>
</html>