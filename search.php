<?php
declare(strict_types=1);

// AI [A3]: search page written by Claude for the alpha — Claude Opus 5.5, 2026-10-20. I typed and tested it.
// The centered title and search form markup are from [A16].

require_once __DIR__ . '/inc/session.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

$q = '';
$errors = [];
$recipes = [];
$success = false;

if (isset($_GET['q'])) {
  $q = get_value('q');

  if ($q === '') {
    $errors[] = 'Please enter a search term.';
  }

  if (mb_strlen($q) > 100) {
    $errors[] = 'Search term must be 100 characters or fewer.';
  }

  if (empty($errors)) {
    try {
      $recipes = search_recipes($conn, $q);
    } catch (mysqli_sql_exception $e) {
      server_error($e);
    }
    $success = true;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search Results - UXID241 Recipe Site</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php require __DIR__ . '/templates/header.php'; ?>
  <div class="page-intro">
    <h1>Recipe Search</h1>
    <h2 class="page-subtitle">Find recipes by title, ingredient or category</h2>
  </div>

  <?php if (!empty($errors)): ?>
    <ul class="error centered">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php // Same centered search form as the home page (styles: .search-form in css/style.css) ?>
  <form class="search-form" action="search.php" method="get">
    <label for="search-input">Search for a recipe</label>
    <div class="search-row">
      <input type="text" id="search-input" name="q" value="<?= e($q) ?>" required>
      <button type="submit">Search</button>
    </div>
  </form>

  <?php if ($success): ?>
    <p class="result-count"><?= count($recipes) ?> result(s) for "<?= e($q) ?>"</p>
    <?php if (count($recipes) === 0): ?>
      <p class="centered">No recipes match that search. Try an ingredient like "garlic" or a category like "beef".</p>
    <?php else: ?>
      <?php require __DIR__ . '/inc/recipe-list.php'; ?>
    <?php endif; ?>
  <?php endif; ?>
</body>
</html>