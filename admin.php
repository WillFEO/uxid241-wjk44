<?php declare(strict_types=1);

require __DIR__ . '/inc/require-login.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

$result = mysqli_execute_query($conn, 'SELECT email FROM users WHERE id = ?', [$_SESSION['user_id']]);
$user = mysqli_fetch_assoc($result);

$all_recipes = all_recipes($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  $action = $_POST['action'] ?? '';

  if ($action === 'delete') {
    // AI use: delete order (child rows first) and redirect suggested by Claude (Anthropic), reviewed and tested by me
    $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
    if($id) {
      mysqli_execute_query($conn, 'DELETE FROM ingredients WHERE recipe_id = ?', [$id]);
      mysqli_execute_query($conn, 'DELETE FROM steps WHERE recipe_id = ?', [$id]);
      mysqli_execute_query($conn, 'DELETE FROM recipes WHERE id = ?', [$id]);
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
<body>
  <h1>Admin Panel: Logged in as <?= e($user['email']) ?></h1>
  <p>Welcome to the admin page!</p>
  <h2>Admin Actions</h2>
  <h3><a href="create-recipe.php">Create a New Recipe</a></h3>
  <h3>Manage All Recipes</h3>
  <ul class="admin-list">
    <?php foreach ($all_recipes as $recipe): ?>
      <li>
        <a class="admin-title" href="recipe.php?id=<?= (int)$recipe['id'] ?>"><?= e($recipe['title']) ?></a>
        <a class="admin-edit" href="edit-recipe.php?id=<?= (int)$recipe['id'] ?>">Edit</a>
        <?php // AI use: POST delete form with hidden id suggested by Claude (Anthropic), reviewed and tested by me ?>
        <form method="post" action="admin.php" onsubmit="return confirm('Are you sure you want to delete this recipe?');">
          <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
          <button class="admin-delete" type="submit" name="action" value="delete">Delete</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
  <nav><a href="index.php">Back to home</a></nav>
  <nav><a href="recipes.php">Browse all recipes</a></nav>
  <nav><a href="log-out.php">Log Out</a></nav>
</body>
</html>