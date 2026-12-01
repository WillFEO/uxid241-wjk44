<?php
// require-login.php
declare(strict_types=1);
// AI [A15] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Use the hardened session on every page.
// I wrote this guard in week 6 (guided, [A5]); Claude switched it to inc/session.php.
// Guard for admin pages: anyone not logged in is sent to the login page before the page runs.
require_once __DIR__ . '/session.php';

if (!is_logged_in()) {
  header('Location: log-in.php');
  exit;
}