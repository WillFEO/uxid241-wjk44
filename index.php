<?php declare(strict_types=1);

// AI [A15] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Add a header nav that shows admin links when logged in.
// Written by Claude: the session.php line.
// Start the session so the header knows whether an admin is logged in
require_once __DIR__ . '/inc/session.php';

// AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time.
// Guided: I added the database connection and the category list for the home page dropdown.
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

try {
  $categories = all_categories($conn);
} catch (mysqli_sql_exception $e) {
  server_error($e);
}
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
  <?php // AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Center the welcome text, make Browse a big button, and put the search button beside the box. Written by Claude. ?>
  <div class="page-intro">
    <h1>Welcome to the UXID241 Recipe Site</h1>
    <h2 class="page-subtitle">Explore a variety of delicious recipes and cooking tips!</h2>
  </div>
  <p class="hero-action"><a class="button-link button-large" href="recipes.php">Browse all recipes</a></p>
  <?php // The search box and its button sit side by side in .search-row ?>
  <form class="search-form" action="search.php" method="get">
    <label for="search-input">Search for a recipe</label>
    <div class="search-row">
      <input type="text" id="search-input" name="q">
      <?php // AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time. Guided: I added the category dropdown (no auto-submit on the home page, so people can finish typing). ?>
      <select name="category" id="category-select" aria-label="Select category">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit">Search</button>
    </div>
  </form>
</body>
</html>