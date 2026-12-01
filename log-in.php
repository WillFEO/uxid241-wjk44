<?php declare(strict_types=1);

require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';

// AI [A15] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Remove the registration form and use the hardened session.
// Written by Claude: the session.php line, the redirect for logged-in users, and removing the register form.
// Registration was removed for the final: the only account is the seeded admin, so nobody else can reach the admin pages.
require_once __DIR__ . '/inc/session.php';

// Already logged in: go straight to the admin page
if (is_logged_in()) {
  header('Location: admin.php');
  exit;
}

$error = '';

// AI [A5] — Claude Opus 5.5, 2026-11-05. Prompt (paraphrased): Stand by while I build login on my own and help me piece by piece.
// Guided: I wrote the login check from the week 6 lecture; Claude reviewed it.
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  $email = trim($_POST['email'] ?? '');
  $plain = $_POST['password'] ?? '';
  $action = $_POST['action'] ?? '';

  if ($action === 'login'){
    $result = mysqli_execute_query($conn, 'SELECT id, password_hash FROM users WHERE email = ?' , [$email]);
    $user = mysqli_fetch_assoc($result);

    if ($user !== null && password_verify($plain, $user['password_hash'])){
      session_regenerate_id(true);
      $_SESSION['user_id'] = $user['id'];
      header('Location: admin.php');
      exit;
    }

    $error = 'Invalid email or password';
  }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UXID241 Recipe Site Log In</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php require __DIR__ . '/templates/header.php'; ?>
  <div class="page-intro">
    <h1>Log In</h1>
    <h2 class="page-subtitle">Admin log in. Visitors don't need an account to browse or search recipes.</h2>
  </div>
  <?php if ($error): ?>
    <p class="error centered"><?= e($error) ?></p>
  <?php endif; ?>
  <?php // AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Fix the label spacing on the log in form. Written by Claude: the .field wrappers. ?>
  <form class="login-form" action="log-in.php" method="post">
    <div class="field">
      <label for="login-email">Email:</label>
      <input type="email" id="login-email" name="email" required>
    </div>
    <div class="field">
      <label for="login-password">Password:</label>
      <input type="password" id="login-password" name="password" required>
    </div>
    <button type="submit" name="action" value="login">Log In</button>
  </form>
</body>
</html>