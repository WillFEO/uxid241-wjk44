<?php
declare(strict_types=1);

// AI [A15, A16] — Claude Opus 5.5, 2026-11-28 and 2026-11-29. Prompt (paraphrased): Add a site header nav that shows admin links when logged in.
// Written by Claude (current-page highlight added 2026-11-29); I reviewed and tested it.
// The site header and main navigation, required right after <body> on every page.
// The page must have loaded inc/session.php first (directly, or through inc/require-login.php),
// so is_logged_in() exists. Visitors see the public links plus Log In; a logged-in admin
// sees Admin, Add Recipe and Log Out instead of Log In.

// The file name of the page being shown (like "recipes.php"), so its link can be marked as the current page.
// aria-current tells screen readers which page you're on, and the CSS uses it to highlight that link.
$current_page = basename($_SERVER['SCRIPT_NAME']);
$nav_current = fn(string $page): string => $current_page === $page ? ' aria-current="page"' : '';
?>
<header class="site-header">
  <a class="brand" href="index.php">Will's UXID241 Cookbook</a>
  <nav aria-label="Main">
    <a href="recipes.php"<?= $nav_current('recipes.php') ?>>All Recipes</a>
    <a href="search.php"<?= $nav_current('search.php') ?>>Search</a>
    <?php if (is_logged_in()): ?>
      <a class="nav-admin" href="admin.php"<?= $nav_current('admin.php') ?>>Admin</a>
      <a class="nav-admin" href="create-recipe.php"<?= $nav_current('create-recipe.php') ?>>Add Recipe</a>
      <a href="log-out.php">Log Out</a>
    <?php else: ?>
      <a href="log-in.php"<?= $nav_current('log-in.php') ?>>Log In</a>
    <?php endif; ?>
  </nav>
</header>
