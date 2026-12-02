<?php declare(strict_types=1);

require __DIR__ . '/inc/require-login.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

// AI [A9, A12] — Claude Opus 5.5, 2026-11-27 to 2026-11-28. Prompt (paraphrased): Help me step by step to save a recipe with its ingredients, steps and images.
// Guided: I wrote this page from Claude's steps; Claude reviewed it and wrote the numbered comments [A14].
// Edit one recipe: edit-recipe.php?id=5. The form itself lives in templates/recipe-form.php.
// 
// 1. Load the recipe being edited
$id = (int) get_value('id');
$recipe = find_recipe($conn, $id);

// No recipe with that id: tell the browser with a 404 status
if ($recipe === null) {
  http_response_code(404);
  exit('Recipe not found');
}

// Its current ingredients and steps fill the form on a normal page load
$ingredient_rows = recipe_ingredients($conn, $id);
$step_rows = recipe_steps($conn, $id);
// This recipe's current step image paths (nulls removed). Used to trust the hidden current_image
// fields, and after saving to find old files that are no longer used
$old_step_images = array_filter(array_column($step_rows, 'image'));

// Values the form shows. On POST they're replaced with what was typed, so errors keep the user's input
$categories = all_categories($conn);
$errors = [];
$title = $recipe['title'];
$subtitle = $recipe['subtitle'];
$category= (int)$recipe['category_id'];
$servings = (int)$recipe['servings'];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  // AI [A21] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through CSRF protection step by step, with detailed explanations.
  // Guided: I added the CSRF check as the first step, so a forged POST stops before anything runs.
  check_csrf();
  $action = $_POST['action'] ?? '';

  if ($action ==='save') {
    // 2. Read and clean everything that was submitted
    $form = read_recipe_form();
    $title = $form['title'];
    $subtitle = $form['subtitle'];
    $category = $form['category'];
    $servings = $form['servings'];

    // 3. Validate it all; any error skips the save and re-shows the form
    $errors = validate_recipe($conn, $title, $subtitle, $category, $servings);

    $ingredient_rows = read_ingredient_rows();
    $errors = array_merge($errors, validate_ingredients($ingredient_rows));
    $step_rows = read_step_rows($old_step_images);
    $errors = array_merge($errors, validate_steps($step_rows));

    // AI [A11, A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Where should the image uploads happen in the save?
    // Guided: Claude suggested saving files before the transaction and deleting a new main image if a step file fails; I wrote it.
    if (empty($errors)) {
      // 4. Images: save new uploads now, before the DB transaction (a rollback can't undo a file)
      $old_image = $recipe['main_image'];
      $main_image = $old_image;
      try {
        $main_image = process_image_upload($_FILES['main_image'] ?? null, $old_image, post_value('remove_image') === '1', __DIR__ . '/uploads');
        $step_rows = process_step_images($step_rows, __DIR__ . '/uploads');
      } catch (RuntimeException $e) {
        // An invalid file: remove a new main image saved just before it, then show the message on the form
        // (process_step_images already removed its own new files)
        if ($main_image !== $old_image) {
          delete_uploaded_file($main_image, __DIR__ . '/uploads'); // the NEW file, since the DB never saved it
        }
        $errors[] = $e->getMessage();
      }
      
      // AI [A9, A12] — Claude Opus 5.5, 2026-11-27 to 2026-11-28. Prompt (paraphrased): How do I save everything at once and clean up the old image files?
      // Guided: Claude suggested the transaction with rollback and the array_diff cleanup (after commit delete old minus new; on rollback delete new minus old). I wrote it and fixed the bugs Claude flagged.
      // 5. Save the recipe, ingredients and steps in one transaction: all of it saves, or none of it does
      if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
          mysqli_execute_query($conn, 'UPDATE recipes SET title = ?, subtitle = ?, category_id = ?, servings = ?, main_image = ? WHERE id = ?', [$title, $subtitle, $category, $servings, $main_image, $id]);
          save_ingredients($conn, $id, $ingredient_rows);
          save_steps($conn, $id, $step_rows);
          mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
          // Failed: the DB is back to how it was (still pointing at the OLD images),
          // so delete only the NEW files it never saved (new minus old), then show the error page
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

        // 6. Saved: delete old files nothing points to anymore. The old main image if it changed, then
        // old step images minus the ones still used (replaced, removed, or from deleted steps)
        if ($main_image !== $old_image) {
          delete_uploaded_file($old_image, __DIR__ . '/uploads');
        }

        $old_step_images = array_diff($old_step_images, array_column($step_rows, 'image'));
        foreach ($old_step_images as $old_path) {
          delete_uploaded_file($old_path, __DIR__ . '/uploads');
        }
        // Done: show the updated recipe
        header('Location: recipe.php?id=' . $id);
        exit;
      }
    }
  }
}

// Add one blank row of each so there's always room to add (JS Add buttons can add more)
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
<body class="admin-page">
  <?php require __DIR__ . '/templates/header.php'; ?>
  <div class="page-intro">
    <h1>Edit Recipe</h1>
    <h2 class="page-subtitle"><?= e($recipe['title']) ?></h2>
    <p><a href="recipe.php?id=<?= (int)$id ?>">View this recipe</a> (unsaved changes are lost)</p>
  </div>
  <?php require __DIR__ . '/templates/recipe-form.php'; ?>
</body>
</html>