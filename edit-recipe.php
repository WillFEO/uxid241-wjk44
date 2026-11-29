<?php declare(strict_types=1);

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
$step_rows = recipe_steps($conn, $id);
$old_step_images = array_filter(array_column($step_rows, 'image'));

$categories = all_categories($conn);
$errors = [];
$title = $recipe['title'];
$subtitle = $recipe['subtitle'];
$category= (int)$recipe['category_id'];
$servings = (int)$recipe['servings'];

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
      $old_image = $recipe['main_image'];
      $main_image = $old_image;
      try {
        $main_image = process_image_upload($_FILES['main_image'] ?? null, $old_image, post_value('remove_image') === '1', __DIR__ . '/uploads');
        $step_rows = process_step_images($step_rows, __DIR__ . '/uploads');
      } catch (RuntimeException $e) {
        if ($main_image !== $old_image) {
          delete_uploaded_file($main_image, __DIR__ . '/uploads'); // the NEW file, since the DB never saved it
        }
        $errors[] = $e->getMessage();
      }
      
      // AI use: UPDATE flow, id-in-form-action approach, and transaction with rollback suggested by Claude (Anthropic), reviewed and tested by me
      if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
          mysqli_execute_query($conn, 'UPDATE recipes SET title = ?, subtitle = ?, category_id = ?, servings = ?, main_image = ? WHERE id = ?', [$title, $subtitle, $category, $servings, $main_image, $id]);
          save_ingredients($conn, $id, $ingredient_rows);
          save_steps($conn, $id, $step_rows);
          mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
          mysqli_rollback($conn);
          if ($main_image !== $old_image) {
            delete_uploaded_file($main_image, __DIR__ . '/uploads'); // the NEW file, since the DB never saved it
          }
          $new_uploads = array_diff(array_column($step_rows, 'image'), $old_step_images);
          foreach ($new_uploads as $new_upload) {
            delete_uploaded_file($new_upload, __DIR__ . '/uploads');
          }
          server_error($e);
        }

        if ($main_image !== $old_image) {
          delete_uploaded_file($old_image, __DIR__ . '/uploads');
        }

        $old_step_images = array_diff($old_step_images, array_column($step_rows, 'image'));
        foreach ($old_step_images as $old_path) {
          delete_uploaded_file($old_path, __DIR__ . '/uploads');
        }
        header('Location: recipe.php?id=' . $id);
        exit;
      }
    }
  }
}

$ingredient_rows[] = ['quantity' => '', 'unit' => '', 'name' => '']; // one blank row for adding
$step_rows[] = ['title' => '', 'instructions' => '', 'image' => null]; // one blank row for adding

$form_action = 'edit-recipe.php?id=' . $id;
$submit_label = 'Save Changes';
$current_image = $recipe['main_image'];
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
  <?php require __DIR__ . '/templates/recipe-form.php'; ?>
  <nav><a href="index.php">Back to home</a></nav>
  <nav><a href="recipes.php">Browse all recipes</a></nav>
  <nav><a href="log-out.php">Log Out</a></nav>
</body>
</html>