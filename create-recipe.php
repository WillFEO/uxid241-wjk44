<?php declare(strict_types=1);

require __DIR__ . '/inc/require-login.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

$categories = all_categories($conn);
$errors = [];
$title = '';
$subtitle = null;
$category= 0;
$servings = 2;
$ingredient_rows = [];
$step_rows = [];
$old_step_images = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  $action = $_POST['action'] ?? '';

  if ($action ==='save') {
    $form = read_recipe_form();
    $title = $form['title'];
    $subtitle = $form['subtitle'];
    $category = $form['category'];
    $servings = $form['servings'];

    $errors = validate_recipe($conn, $title, $subtitle, $category, $servings);

    $ingredient_rows = read_ingredient_rows();
    $errors = array_merge($errors, validate_ingredients($ingredient_rows));
    $step_rows = read_step_rows($old_step_images);
    $errors = array_merge($errors, validate_steps($step_rows));

    // AI Use: Structure guided by Claude (Anthropic), built and tested by me.
    if (empty($errors)) {
      $main_image = null;
      try {
        $main_image = process_image_upload($_FILES['main_image'] ?? null, null, false, __DIR__ . '/uploads');
        $step_rows = process_step_images($step_rows, __DIR__ . '/uploads');
      } catch (RuntimeException $e) {
        if ($main_image !== null) {
          delete_uploaded_file($main_image, __DIR__ . '/uploads'); // the NEW file, since the DB never saved it
        }
        $errors[] = $e->getMessage();
      }
      
      // AI use: INSERT, mysqli_insert_id and transaction with rollback suggested by Claude (Anthropic), reviewed and tested by me
      if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
          mysqli_execute_query($conn, 'INSERT INTO recipes (title, subtitle, category_id, servings, main_image) VALUES (?, ?, ?, ?, ?)', [$title, $subtitle, $category, $servings, $main_image]);
          $new_id = mysqli_insert_id($conn);
          save_ingredients($conn, $new_id, $ingredient_rows);
          save_steps($conn, $new_id, $step_rows);
          mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
          mysqli_rollback($conn);
          if ($main_image !== null) {
            delete_uploaded_file($main_image, __DIR__ . '/uploads'); // the NEW file, since the DB never saved it
          }
          $new_uploads = array_diff(array_column($step_rows, 'image'), $old_step_images);
          foreach ($new_uploads as $new_upload) {
            delete_uploaded_file($new_upload, __DIR__ . '/uploads');
          }
          server_error($e);
        }

        header('Location: recipe.php?id=' . $new_id);
        exit;
      }
    }
  }
}

$ingredient_rows[] = ['quantity' => '', 'unit' => '', 'name' => '']; // one blank row for adding
$step_rows[] = ['title' => '', 'instructions' => '', 'image' => null]; // one blank row for adding

$form_action = 'create-recipe.php';
$submit_label = 'Create Recipe';
$current_image = null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UXID241 Recipe Site Create Recipe</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/edit-recipe.js" defer></script>
</head>
<body>
  <h1>Create Recipe</h1>
  <?php require __DIR__ . '/templates/recipe-form.php'; ?>
  <nav><a href="index.php">Back to home</a></nav>
  <nav><a href="recipes.php">Browse all recipes</a></nav>
  <nav><a href="log-out.php">Log Out</a></nav>
</body>
</html>