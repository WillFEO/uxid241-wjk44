<?php
declare(strict_types=1);

// AI [A15] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Harden the session cookie (an item on my final checklist).
// Written by Claude; I reviewed and tested it.
// Starts the session on every page with a hardened cookie, and says whether an admin is logged in.
// Load it with require_once (not require), so it can never run twice on one page.
// It must run before any HTML is printed, because starting a session sends a cookie header.

if (session_status() === PHP_SESSION_NONE) {
  // HTTPS is on when the server says so (the Drexel server); XAMPP on localhost is plain HTTP
  $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
  session_set_cookie_params([
    'lifetime' => 0,        // the cookie ends when the browser closes
    // AI [A22] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Is the cookie path an issue on the shared Drexel server?
    // Written by Claude. Every student's site shares one domain, so the cookie is limited to this
    // site's own folder (/~wjk44/idm232/ live, /uxid241-wjk44/ locally) and other sites never receive it.
    'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
    'httponly' => true,     // JavaScript can't read the session cookie
    'samesite' => 'Lax',    // other sites can't send the cookie along with their form posts
    'secure' => $https,     // on HTTPS, the cookie is never sent over plain HTTP
  ]);
  session_start();
}

// True when someone has logged in on this browser (log-in.php sets $_SESSION['user_id'])
function is_logged_in(): bool {
  return isset($_SESSION['user_id']);
}
