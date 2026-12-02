<?php
declare(strict_types=1);

// AI [A3] — Claude Opus 5.5, 2026-10-20. Prompt (paraphrased): Build on my search and list pages with a related table for the alpha.
// Written by Claude; I typed and tested it. The centered title and search form markup are from [A16].

require_once __DIR__ . '/inc/session.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

// AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time.
// Guided: I wrote the category list and the id => name lookup (array_column with a key column) from Claude's steps.
// $category_names is used to check the chosen category and to print its name in the results line.
try {
  $categories = all_categories($conn);
} catch (mysqli_sql_exception $e) {
  server_error($e);
}
$category_names = array_column($categories, 'name', 'id');
$category = 0;
$q = '';
$errors = [];
$recipes = [];
$success = false;

if (isset($_GET['q']) || isset($_GET['category'])) {
  $q = get_value('q');
  // AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time.
  // Guided: I wrote the category reading and checks from Claude's steps; Claude reviewed them.
  // A missing, non-numeric or below-1 category becomes 0, which means "all categories".
  $category = filter_var(get_value('category'), FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]) ?: 0;

  if ($q === '' && $category === 0) {
    $errors[] = 'Please enter a search term or choose a category.';
  }

  if (mb_strlen($q) > 100) {
    $errors[] = 'Search term must be 100 characters or fewer.';
  }

  if ($category !== 0 && !isset($category_names[$category])) {
    $errors[] = 'Please choose a valid category.';
  }

  if (empty($errors)) {
    try {
      $recipes = search_recipes($conn, $q, $category);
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
  <?php // AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time. Guided: I load js/search.js, which reruns the search when the category changes. ?>
  <script src="js/search.js" defer></script>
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
      <input type="text" id="search-input" name="q" value="<?= e($q) ?>">
      <?php // AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time. Guided: I wrote the category dropdown, which keeps the chosen category selected. ?>
      <select name="category" id="category-select" aria-label="Select category">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit">Search</button>
    </div>
  </form>

  <?php if ($success): ?>
    <?php // AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time. Guided: I wrote this line; it names the search text and/or the category, whichever were used. ?>
    <p class="result-count"><?= count($recipes) ?> result(s) <?php if ($q !== ''): ?> for "<?= e($q) ?>"<?php endif ?> in <?= e($category_names[$category] ?? 'all categories') ?></p>
    <?php if (count($recipes) === 0): ?>
      <p class="centered">No recipes match that search. Try an ingredient like "garlic" or a category like "beef".</p>
    <?php else: ?>
      <?php require __DIR__ . '/inc/recipe-list.php'; ?>
    <?php endif; ?>
  <?php endif; ?>
</body>
</html>