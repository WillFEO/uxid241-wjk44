<?php declare(strict_types=1);

require __DIR__ . '/inc/require-login.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

// AI [A10, A12] — Claude Opus 5.5, 2026-11-27 to 2026-11-28. Prompt (paraphrased): Should create share the edit page's form, and how should it save?
// Guided: I wrote this page from Claude's steps; Claude reviewed it and wrote the numbered comments [A14].
// Create a new recipe. Same shared form and flow as edit-recipe.php, but everything starts blank and the save is an INSERT.
// 
// Blank starting values for the shared form
$categories = all_categories($conn);
$errors = [];
$title = '';
$subtitle = null;
$category= 0;
$servings = 2;
$ingredient_rows = [];
$step_rows = [];
// A new recipe owns no images yet, so no hidden current_image is ever trusted
$old_step_images = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  // AI [A21] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through CSRF protection step by step, with detailed explanations.
  // Guided: I added the CSRF check as the first step, so a forged POST stops before anything runs.
  check_csrf();
  $action = $_POST['action'] ?? '';

  if ($action ==='save') {
    // 1. Read and clean everything that was submitted
    $form = read_recipe_form();
    $title = $form['title'];
    $subtitle = $form['subtitle'];
    $category = $form['category'];
    $servings = $form['servings'];

    // 2. Validate it all; any error skips the save and re-shows the form with what was typed
    $errors = validate_recipe($conn, $title, $subtitle, $category, $servings);

    $ingredient_rows = read_ingredient_rows();
    $errors = array_merge($errors, validate_ingredients($ingredient_rows));
    $step_rows = read_step_rows($old_step_images);
    $errors = array_merge($errors, validate_steps($step_rows));

    // AI [A11, A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Where should the image uploads happen in the save?
    // Guided: Claude suggested saving files before the transaction and deleting a new main image if a step file fails; I wrote it.
    if (empty($errors)) {
      // 3. Images: save new uploads now, before the DB transaction (a rollback can't undo a file)
      $main_image = null;
      try {
        $main_image = process_image_upload($_FILES['main_image'] ?? null, null, false, __DIR__ . '/uploads');
        $step_rows = process_step_images($step_rows, __DIR__ . '/uploads');
      } catch (RuntimeException $e) {
        // An invalid file: remove a new main image saved just before it, then show the message on the form
        if ($main_image !== null) {
          delete_uploaded_file($main_image, __DIR__ . '/uploads'); // the NEW file, since the DB never saved it
        }
        $errors[] = $e->getMessage();
      }
      
      // AI [A10] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): How does the create page get the new recipe's id for its ingredients and steps?
      // Guided: Claude suggested INSERT, then mysqli_insert_id(), all in one transaction; I wrote it and the rollback cleanup.
      // 4. Insert the recipe, then its ingredients and steps using the new id, all in one transaction
      if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
          mysqli_execute_query($conn, 'INSERT INTO recipes (title, subtitle, category_id, servings, main_image) VALUES (?, ?, ?, ?, ?)', [$title, $subtitle, $category, $servings, $main_image]);
          // The id MySQL just gave the new recipe (AUTO_INCREMENT); ingredients and steps need it
          $new_id = mysqli_insert_id($conn);
          save_ingredients($conn, $new_id, $ingredient_rows);
          save_steps($conn, $new_id, $step_rows);
          mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
          // Failed: nothing was saved, so every new upload (main and steps) is unused. Delete them, then show the error page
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

        // Done: show the new recipe
        header('Location: recipe.php?id=' . $new_id);
        exit;
      }
    }
  }
}

// Add one blank row of each so there's always room to add (JS Add buttons can add more)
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
<body class="admin-page">
  <?php require __DIR__ . '/templates/header.php'; ?>
  <div class="page-intro">
    <h1>Create Recipe</h1>
    <h2 class="page-subtitle">Add a new recipe with its ingredients, steps and photos</h2>
  </div>
  <?php require __DIR__ . '/templates/recipe-form.php'; ?>
</body>
</html>