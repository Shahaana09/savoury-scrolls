<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Savoury Scrolls</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header>
    <h1>Savoury Scrolls</h1>
    <nav>
      <?php if (isset($_SESSION['user_id'])): ?>
        Hi, <?= htmlspecialchars($_SESSION['user_name']) ?> |
        <a href="favourites.php">Favourites</a> |
        <a href="history.php">Viewed</a> |
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a> | <a href="register.php">Register</a>
      <?php endif; ?>
    </nav>
  </header>

  <section class="hero">
    <h2>What's in your kitchen today?</h2>
    <p>Type the ingredients you have and find recipes with calories, videos and nutrition charts.</p>
  </section>

  <section class="search">
    <input id="ingredients" placeholder="Ingredients, e.g. tomato, onion, paneer">
    <select id="cuisine">
      <option value="">Any cuisine</option>
      <option>Indian</option>
      <option>Italian</option>
      <option>Chinese</option>
      <option>Mexican</option>
    </select>
    <select id="diet">
      <option value="">Any diet</option>
      <option>vegetarian</option>
      <option>vegan</option>
      <option>gluten free</option>
    </select>
    <select id="time">
      <option value="0">Any time</option>
      <option value="15">Under 15 min</option>
      <option value="30">Under 30 min</option>
      <option value="60">Under 60 min</option>
    </select>
    <button id="searchBtn" type="button">Search</button>
  </section>

  <div id="results" class="grid"></div>
  <script src="assets/js/app.js"></script>
</body>
</html>