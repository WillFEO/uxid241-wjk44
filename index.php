<?php declare(strict_types=1);

// AI [A15]: session line written by Claude — Claude Opus 5.5, 2026-11-28
// Start the session so the header knows whether an admin is logged in
require_once __DIR__ . '/inc/session.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UXID241 Recipe Site</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php require __DIR__ . '/templates/header.php'; ?>
  <?php // AI [A16]: centered intro, big browse button and side-by-side search written by Claude — Claude Opus 5.5, 2026-11-29 ?>
  <div class="page-intro">
    <h1>Welcome to the UXID241 Recipe Site</h1>
    <h2 class="page-subtitle">Explore a variety of delicious recipes and cooking tips!</h2>
  </div>
  <p class="hero-action"><a class="button-link button-large" href="recipes.php">Browse all recipes</a></p>
  <?php // The search box and its button sit side by side in .search-row ?>
  <form class="search-form" action="search.php" method="get">
    <label for="search-input">Search for a recipe</label>
    <div class="search-row">
      <input type="text" id="search-input" name="q" required>
      <button type="submit">Search</button>
    </div>
  </form>
</body>
</html>