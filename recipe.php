<?php
declare(strict_types=1);

// AI [A4] — Claude Opus 5.5, 2026-10-28. Prompt (paraphrased): Add a page for a single recipe.
// Written by Claude; I typed and tested it. Later changes by Claude: the Edit link [A15] and the two-column layout [A16].
// One full recipe. Which one comes from the URL: recipe.php?id=5

require_once __DIR__ . '/inc/session.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

// (int) turns the URL text into a whole number; anything that isn't a number becomes 0
$id = (int) get_value('id');
$recipe = null;
$ingredients = [];
$steps = [];

try {
  if ($id > 0) {
    $recipe = find_recipe($conn, $id);
  }
  if ($recipe !== null) {
    $ingredients = recipe_ingredients($conn, $id);
    $steps = recipe_steps($conn, $id);
  }
} catch (mysqli_sql_exception $e) {
  server_error($e);
}

// No recipe with that id: tell the browser with a 404 status
if ($recipe === null) {
  http_response_code(404);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $recipe === null ? 'Recipe not found' : e($recipe['title']) ?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="recipe-page">
  <?php require __DIR__ . '/templates/header.php'; ?>

  <?php if ($recipe === null): ?>
    <h1>Recipe not found</h1>
    <p>There is no recipe with that id.</p>
  <?php else: ?>
    <?php // AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Put the image left and the title, subtitle, servings and category right; same idea for ingredients. Written by Claude. ?>
    <?php // Top "info island": the dish photo on the left, the base information on the right (stacks on phones) ?>
    <section class="recipe-hero">
      <?php if ($recipe['main_image'] !== null): ?>
        <img src="<?= e($recipe['main_image']) ?>" alt="<?= e($recipe['title']) ?>">
      <?php endif; ?>
      <div class="recipe-info">
        <h1><?= e($recipe['title']) ?></h1>
        <p class="subtitle"><?= e($recipe['subtitle'] ?? '') ?></p>
        <p class="recipe-tags">
          <span class="tag"><?= e($recipe['category']) ?></span>
          <span class="tag">Serves <?= (int) $recipe['servings'] ?></span>
        </p>
        <?php // Only a logged-in admin gets a shortcut to edit this recipe ?>
        <?php if (is_logged_in()): ?>
          <p><a class="button-link" href="edit-recipe.php?id=<?= (int) $recipe['id'] ?>">Edit this recipe</a></p>
        <?php endif; ?>
      </div>
    </section>

    <?php // Ingredients: the heading and list on the left, the ingredients photo on the right ?>
    <section class="recipe-ingredients">
      <div>
        <h2>Ingredients</h2>
        <ul class="ingredients">
          <?php foreach ($ingredients as $ingredient): ?>
            <li><?= e(format_ingredient($ingredient)) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php if ($recipe['ingredients_image'] !== null): ?>
        <img src="<?= e($recipe['ingredients_image']) ?>" alt="Ingredients for <?= e($recipe['title']) ?>">
      <?php endif; ?>
    </section>

    <h2 class="steps-heading">Steps</h2>
    <?php foreach ($steps as $step): ?>
      <section class="step">
      <h3>
        Step <?= (int) $step['step_number'] ?><?php if ($step['title'] !== null): ?>: <?= e($step['title']) ?><?php endif; ?>
      </h3>
      <?php if ($step['image'] !== null): ?>
        <img src="<?= e($step['image']) ?>" alt="Step <?= (int) $step['step_number'] ?>">
      <?php endif; ?>
      <p><?= e($step['instructions']) ?></p>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
