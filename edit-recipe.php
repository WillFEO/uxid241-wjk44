<?php declare(strict_types=1);

// Fallback for servers running PHP older than 8.2 (such as the school's digm
// server), where mysqli_execute_query() doesn't exist yet. It does the same
// job with older mysqli functions: prepare the SQL, bind each value to its ?,
// then run it. On PHP 8.2 and newer the real function exists, so this block
// is skipped.
if (!function_exists('mysqli_execute_query')) {
  function mysqli_execute_query(mysqli $mysql, string $query, ?array $params = null): mysqli_result|bool {
    // Keep the latest statement alive until the next query, so
    // mysqli_affected_rows() and mysqli_insert_id() still report its result
    // (closing it would reset them).
    static $last_statement = null;

    $statement = mysqli_prepare($mysql, $query);
    $last_statement = $statement;

    if ($params !== null && $params !== []) {
      $types = '';
      foreach ($params as $value) {
        $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
      }
      $values = array_values($params);
      mysqli_stmt_bind_param($statement, $types, ...$values);
    }

    mysqli_stmt_execute($statement);

    // INSERT, UPDATE and DELETE return no rows: report success with true,
    // like the real function, without asking for a result.
    if (mysqli_stmt_result_metadata($statement) === false) {
      return true;
    }

    return mysqli_stmt_get_result($statement);
  }
}

require __DIR__ . '/inc/require-login.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

$id = (int) get_value('id');
$recipe = find_recipe($conn, $id);

// No recipe with that id: tell the browser with a 404 status
if ($recipe === null) {
  http_response_code(404);
  exit('Recipe not found');
}

$ingredient_rows = recipe_ingredients($conn, $id);

$categories = all_categories($conn);
$errors = [];
$title = $recipe['title'];
$subtitle = $recipe['subtitle'];
$category= (int)$recipe['category_id'];
$servings = (int)$recipe['servings'];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  $action = $_POST['action'] ?? '';

  if ($action ==='edit') {
    $form = read_recipe_form();
    $title = $form['title'];
    $subtitle = $form['subtitle'];
    $category = $form['category'];
    $servings = $form['servings'];

    $errors = validate_recipe($conn, $title, $subtitle, $category, $servings);

    $ingredient_rows = read_ingredient_rows();
    $errors = array_merge($errors, validate_ingredients($ingredient_rows));

    // AI Use: Structure guided by Claude (Anthropic), built and tested by me.
    if (empty($errors)) {
      $old_image = $recipe['main_image'];
      $main_image = $old_image;
      try {
        $main_image = process_image_upload($_FILES['main_image'] ?? null, $old_image, post_value('remove_image') === '1', __DIR__ . '/uploads');
      } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
      }
      
      // AI use: UPDATE flow, id-in-form-action approach, and transaction with rollback suggested by Claude (Anthropic), reviewed and tested by me
      if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
          mysqli_execute_query($conn, 'UPDATE recipes SET title = ?, subtitle = ?, category_id = ?, servings = ?, main_image = ? WHERE id = ?', [$title, $subtitle, $category, $servings, $main_image, $id]);
          save_ingredients($conn, $id, $ingredient_rows);
          mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
          mysqli_rollback($conn);
          if ($main_image !== $old_image) {
            delete_uploaded_file($main_image, __DIR__ . '/uploads'); // the NEW file, since the DB never saved it
          }
          server_error($e);
        }

        if ($main_image !== $old_image) {
          delete_uploaded_file($old_image, __DIR__ . '/uploads');
        }
        header('Location: recipe.php?id=' . $id);
        exit;
      }
    }
  }
}

$ingredient_rows[] = ['quantity' => '', 'unit' => '', 'name' => '']; // one blank row for adding

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UXID241 Recipe Site Edit Recipe</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/edit-recipe.js" defer></script>
</head>
<body>
  <h1>Edit Recipe</h1>
  <?php if ($errors): ?>
    <ul class="error">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form action="edit-recipe.php?id=<?= (int)$id ?>" method="post" enctype="multipart/form-data">
    <label for="title">Title:</label>
    <input type="text" id="title" name="title" value="<?= e($title) ?>" required>
    <label for="subtitle">Subtitle:</label>
    <input type="text" id="subtitle" name="subtitle" value="<?= e($subtitle ?? '') ?>">
    <label for="category">Category:</label>
    <?php // AI use: category dropdown with selected option drafted by Claude (Anthropic), reviewed and tested by me ?>
    <select id="category" name="category" required>
      <option value="">Choose a category</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int)$cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="servings">Servings (1 to 12):</label>
    <input type="number" id="servings" name="servings" value="<?= (int)$servings ?>" min="1" max="12" required>
    <fieldset>
      <legend>Ingredients</legend>
      <div id="ingredient-rows">
        <?php foreach ($ingredient_rows as $i => $ingredient): ?>
          <div class="ingredient-row">
            <input type="text" name="ingredients[<?= (int)$i ?>][quantity]" value="<?= e($ingredient['quantity']) ?>" aria-label="Quantity" placeholder="Qty">
            <input type="text" name="ingredients[<?= (int)$i ?>][unit]" value="<?= e($ingredient['unit'] ?? '') ?>" aria-label="Unit" placeholder="Unit">
            <input type="text" name="ingredients[<?= (int)$i ?>][name]" value="<?= e($ingredient['name']) ?>" aria-label="Ingredient" placeholder="Ingredient">
          </div>
        <?php endforeach; ?>
      </div>
      <template id="ingredient-template">
        <div class="ingredient-row">
          <input type="text" name="ingredients[__INDEX__][quantity]" aria-label="Quantity" placeholder="Qty">
          <input type="text" name="ingredients[__INDEX__][unit]" aria-label="Unit" placeholder="Unit">
          <input type="text" name="ingredients[__INDEX__][name]" aria-label="Ingredient" placeholder="Ingredient">
        </div>
      </template>
      <button type="button" id="add-ingredient">Add +</button>
    </fieldset>
    <label for="main_image">Main Recipe Image:</label>
    <input type="file" id="main_image" name="main_image" accept="image/jpeg, image/png, image/webp">
    <?php if ($recipe['main_image']): ?>
      <img src="<?= e($recipe['main_image']) ?>" alt="Current photo of <?= e($recipe['title']) ?>" style="max-width: 200px;">
      <label for="remove_image"><input type="checkbox" id="remove_image" name="remove_image" value="1">Remove current image</label>
    <?php endif; ?>
    <button type="submit" name="action" value="edit">Save Changes</button>
  </form>
  <nav><a href="index.php">Back to home</a></nav>
  <nav><a href="recipes.php">Browse all recipes</a></nav>
  <nav><a href="log-out.php">Log Out</a></nav>
</body>
</html>