<?php
// require-login.php
declare(strict_types=1);
// AI [A5, A15]: I wrote this guard in week 6 (guided). Claude switched it to inc/session.php — Claude Opus 5.5, 2026-11-28.
// Guard for admin pages: anyone not logged in is sent to the login page before the page runs.
require_once __DIR__ . '/session.php';

if (!is_logged_in()) {
  header('Location: log-in.php');
  exit;
}