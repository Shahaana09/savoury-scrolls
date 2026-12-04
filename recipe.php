<?php
session_start();
require 'includes/db.php';
$config = require 'includes/config.php';

// Small helper that calls Spoonacular and returns the decoded answer
function spoon_get($path, $params, $config) {
    $params['apiKey'] = $config['spoonacular_key'];
    $url = 'https://api.spoonacular.com' . $path . '?' . http_build_query($params);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $response = curl_exec($ch);
    if ($response === false) {
        return null;
    }
    return json_decode($response, true);
}

$id = (int)($_GET['id'] ?? 0);
$recipe = null;

if ($id > 0) {
    $data = spoon_get("/recipes/{$id}/information", ['includeNutrition' => 'true'], $config);
    if (isset($data['id'])) {
        $recipe = $data;
    }
}

// Save to history if logged in
if ($recipe && isset($_SESSION['user_id'])) {
    $del = $pdo->prepare('DELETE FROM viewed_recipes WHERE user_id = ? AND recipe_id = ?');
    $del->execute([$_SESSION['user_id'], $recipe['id']]);
    $ins = $pdo->prepare('INSERT INTO viewed_recipes (user_id, recipe_id, title, image) VALUES (?, ?, ?, ?)');
    $ins->execute([$_SESSION['user_id'], $recipe['id'], $recipe['title'], $recipe['image'] ?? '']);
}

// Is it already a favourite?
$isFav = false;
if ($recipe && isset($_SESSION['user_id'])) {
    $f = $pdo->prepare('SELECT 1 FROM favourites WHERE user_id = ? AND recipe_id = ?');
    $f->execute([$_SESSION['user_id'], $recipe['id']]);
    $isFav = (bool)$f->fetchColumn();
}

$calories = null;
$macros = null;
$ingredientCals = [];
$videoId = null;
$videoExact = false;

if ($recipe) {
    $nutrition = $recipe['nutrition'] ?? [];

    // Calories per serving
    foreach (($nutrition['nutrients'] ?? []) as $n) {
        if ($n['name'] === 'Calories') { $calories = round($n['amount']); break; }
    }

    // Protein / fat / carbs split for the donut chart
    $cb = $nutrition['caloricBreakdown'] ?? null;
    if ($cb) {
        $macros = [
            round($cb['percentProtein']),
            round($cb['percentFat']),
            round($cb['percentCarbs']),
        ];
    }

    // Calories for each ingredient
    foreach (($nutrition['ingredients'] ?? []) as $ing) {
        $cal = null;
        foreach (($ing['nutrients'] ?? []) as $n) {
            if ($n['name'] === 'Calories') { $cal = round($n['amount']); break; }
        }
        if ($cal !== null) {
            $ingredientCals[] = [
                'name'   => $ing['name'] ?? '',
                'amount' => round($ing['amount'] ?? 0, 1),
                'unit'   => $ing['unit'] ?? '',
                'cal'    => $cal,
            ];
        }
    }
    usort($ingredientCals, fn($a, $b) => $b['cal'] <=> $a['cal']);

    // YouTube video: try the full title, then shorter searches
    $words = preg_split('/\s+/', trim($recipe['title']));
    $tries = array_unique([
        $recipe['title'],
        implode(' ', array_slice($words, 0, 3)),
        implode(' ', array_slice($words, -2)),
    ]);
    foreach ($tries as $q) {
        $v = spoon_get('/food/videos/search', ['query' => $q, 'number' => 1], $config);
        $vid = $v['videos'][0]['youTubeId'] ?? '';
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $vid)) {
            $videoId = $vid;
            $videoExact = ($q === $recipe['title']);
            break;
        }
    }
}

$chartIngredients = array_slice($ingredientCals, 0, 8);
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $recipe ? htmlspecialchars($recipe['title']) : 'Recipe' ?> - Savoury Scrolls</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>
<body>
  <p><a href="index.php">&larr; Back to search</a></p>

<?php if (!$recipe): ?>
  <p class="error">Sorry, that recipe could not be loaded.</p>
<?php else: ?>
  <div class="recipe">
    <h1><?= htmlspecialchars($recipe['title']) ?></h1>

    <?php if (isset($_SESSION['user_id'])): ?>
      <button id="favBtn" type="button" class="fav <?= $isFav ? 'on' : '' ?>"
              data-id="<?= (int)$recipe['id'] ?>"
              data-title="<?= htmlspecialchars($recipe['title']) ?>"
              data-image="<?= htmlspecialchars($recipe['image'] ?? '') ?>">
        <?= $isFav ? '♥ Saved' : '♡ Save to favourites' ?>
      </button>
    <?php else: ?>
      <p><a href="login.php">Log in</a> to save this recipe.</p>
    <?php endif; ?>

    <?php if (!empty($recipe['image'])): ?>
      <img src="<?= htmlspecialchars($recipe['image']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>">
    <?php endif; ?>

    <p>
      <strong>Ready in:</strong> <?= (int)($recipe['readyInMinutes'] ?? 0) ?> min |
      <strong>Servings:</strong> <?= (int)($recipe['servings'] ?? 0) ?>
      <?php if ($calories !== null): ?> | <strong>Calories:</strong> <?= $calories ?> kcal per serving<?php endif; ?>
    </p>

    <h2><?= ($videoId && !$videoExact) ? 'A related cooking video' : 'Watch how to cook it' ?></h2>
    <?php if ($videoId): ?>
      <div class="video">
        <iframe src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars($videoId) ?>"
                title="Recipe video" allowfullscreen loading="lazy"></iframe>
      </div>
    <?php else: ?>
      <p>No video found for this recipe.</p>
    <?php endif; ?>
    <p><a href="https://www.youtube.com/results?search_query=<?= urlencode($recipe['title'] . ' recipe') ?>"
          target="_blank" rel="noopener">Search more videos on YouTube &rarr;</a></p>

    <?php if ($macros || $chartIngredients): ?>
      <h2>Nutrition at a glance</h2>
      <div class="charts">
        <?php if ($macros): ?>
          <div class="chart-box">
            <h3>Where the calories come from</h3>
            <div class="chart-wrap"><canvas id="macroChart"></canvas></div>
          </div>
        <?php endif; ?>
        <?php if ($chartIngredients): ?>
          <div class="chart-box">
            <h3>Calories by ingredient (kcal)</h3>
            <div class="chart-wrap"><canvas id="ingredientChart"></canvas></div>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <h2>Calories for each food</h2>
    <?php if ($ingredientCals): ?>
      <table class="cal">
        <tr><th>Food</th><th>Amount used</th><th>Calories</th></tr>
        <?php foreach ($ingredientCals as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['amount'] . ' ' . $row['unit']) ?></td>
            <td><?= (int)$row['cal'] ?> kcal</td>
          </tr>
        <?php endforeach; ?>
        <tr>
          <td><strong>Whole recipe</strong></td>
          <td></td>
          <td><strong><?= array_sum(array_column($ingredientCals, 'cal')) ?> kcal</strong></td>
        </tr>
      </table>
      <p class="note">Estimates for the amounts in this recipe, not per 100 g.</p>
    <?php else: ?>
      <p>No calorie breakdown is available for this recipe.</p>
    <?php endif; ?>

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

<script>
  const macros = <?= json_encode($macros, $jsonFlags) ?>;
  const ingData = <?= json_encode($chartIngredients, $jsonFlags) ?>;

  if (typeof Chart !== 'undefined') {
    const macroCanvas = document.getElementById('macroChart');
    if (macroCanvas && macros) {
      new Chart(macroCanvas, {
        type: 'doughnut',
        data: {
          labels: ['Protein %', 'Fat %', 'Carbs %'],
          datasets: [{ data: macros, backgroundColor: ['#c2410c', '#f59e0b', '#65a30d'] }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
      });
    }

    const ingCanvas = document.getElementById('ingredientChart');
    if (ingCanvas && ingData.length) {
      new Chart(ingCanvas, {
        type: 'bar',
        data: {
          labels: ingData.map(i => i.name),
          datasets: [{ data: ingData.map(i => i.cal), backgroundColor: '#c2410c' }]
        },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } } }
      });
    }
  }

  const favBtn = document.getElementById('favBtn');
  if (favBtn) {
    favBtn.addEventListener('click', async () => {
      const body = new URLSearchParams({
        recipe_id: favBtn.dataset.id,
        title: favBtn.dataset.title,
        image: favBtn.dataset.image
      });
      try {
        const res = await fetch('api/favourite.php', { method: 'POST', body });
        const data = await res.json();
        if (data.error) { alert('Please log in first.'); return; }
        favBtn.classList.toggle('on', data.favourited);
        favBtn.textContent = data.favourited ? '♥ Saved' : '♡ Save to favourites';
      } catch (e) {
        alert('Could not save. Please try again.');
      }
    });
  }
</script>
</body>
</html>