<?php declare(strict_types=1);

require __DIR__ . '/inc/require-login.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

$result = mysqli_execute_query($conn, 'SELECT email FROM users WHERE id = ?', [$_SESSION['user_id']]);
$user = mysqli_fetch_assoc($result);

$all_recipes = all_recipes($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  // AI [A21] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through CSRF protection step by step, with detailed explanations.
  // Guided: I added the CSRF check as the first step, so a forged POST stops before anything runs.
  check_csrf();
  $action = $_POST['action'] ?? '';

  if ($action === 'delete') {
    // AI [A13] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Make delete one transaction that also removes the uploaded files.
    // Guided: the delete moved into delete_recipe(); I wrote this try/catch.
    // FILTER_VALIDATE_INT gives false for anything that isn't a whole number, so a bad id deletes nothing
    $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
    if($id) {
      try {
        delete_recipe($conn, $id, __DIR__ . '/uploads');
      } catch (mysqli_sql_exception $e) {
        server_error($e);
      }
    }
    header('Location: admin.php');
    exit;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UXID241 Recipe Site Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="admin-page">
  <?php require __DIR__ . '/templates/header.php'; ?>
  <div class="page-intro">
    <h1>Admin Panel</h1>
    <h2 class="page-subtitle">Logged in as <?= e($user['email']) ?></h2>
  </div>
  <?php // AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Make the admin actions feel like one group. Written by Claude: the panel markup. ?>
  <?php // One panel holds every admin action: the header row has the recipe count and the Create button, the list below has Edit and Delete ?>
  <section class="admin-panel">
    <div class="admin-panel-header">
      <div>
        <h2>Manage Recipes</h2>
        <p><?= count($all_recipes) ?> recipes on the site</p>
      </div>
      <a class="button-link" href="create-recipe.php">Create a new recipe +</a>
    </div>
  <ul class="admin-list">
    <?php foreach ($all_recipes as $recipe): ?>
      <li>
        <a class="admin-title" href="recipe.php?id=<?= (int)$recipe['id'] ?>"><?= e($recipe['title']) ?></a>
        <a class="admin-edit" href="edit-recipe.php?id=<?= (int)$recipe['id'] ?>">Edit</a>
        <?php // AI [A6] — Claude Opus 5.5, 2026-11-11. Prompt (paraphrased): How should the delete button send the recipe id? Guided: Claude suggested a POST form with a hidden id (not a GET link); I wrote it. ?>
        <form method="post" action="admin.php" onsubmit="return confirm('Are you sure you want to delete this recipe?');">
          <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
          <?php // AI [A21] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through CSRF protection step by step, with detailed explanations. Guided: I added the hidden CSRF token field to the delete form. ?>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button class="admin-delete" type="submit" name="action" value="delete">Delete</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
  </section>
</body>
</html>