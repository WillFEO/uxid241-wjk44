<?php
declare(strict_types=1);

// AI [A2, A3] — Claude Opus 5.5, 2026-10-15 and 2026-10-20. Prompt (paraphrased): Give me a step-by-step guide for a page that lists my recipes.
// Written by Claude; I typed and tested it. The centered title markup is from [A16].

require_once __DIR__ . '/inc/session.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

try {
  $recipes = all_recipes($conn);
} catch (mysqli_sql_exception $e) {
  server_error($e);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recipes</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php require __DIR__ . '/templates/header.php'; ?>
  <div class="page-intro">
    <h1>Recipes</h1>
    <?php if (count($recipes) === 0): ?>
      <h2 class="page-subtitle">No recipes yet.</h2>
    <?php else: ?>
      <h2 class="page-subtitle">Showing <?= count($recipes) ?> recipes</h2>
    <?php endif; ?>
  </div>

  <?php if (count($recipes) > 0): ?>
    <?php require __DIR__ . '/inc/recipe-list.php'; ?>
  <?php endif; ?>
</body>
</html>