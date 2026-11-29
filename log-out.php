<?php declare(strict_types=1);

// AI [A15]: session.php line written by Claude — Claude Opus 5.5, 2026-11-28. The rest is mine from week 6 [A5].
// Load the same session (and cookie settings) the rest of the site uses, then end it
require_once __DIR__ . '/inc/session.php';
$_SESSION = [];
session_destroy();

header('Location: index.php');

exit;