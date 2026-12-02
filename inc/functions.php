<?php
declare(strict_types=1);

// Every reusable function lives here. Pages load it with require.
// AI attribution: each function has an "AI [A#]" tag naming who wrote it (see AI-LOG.md).
// Most of the explanatory comments in this file were written by Claude [A14]; the section layout is from [A11].
//
// Sections:
//   1. Compatibility       (mysqli_execute_query fallback for older PHP)
//   2. Output and input    (escaping, reading GET and POST values)
//   3. Recipe reads        (queries the public pages use)
//   4. Recipe form         (read and validate the create/edit form)
//   5. Recipe saving       (writing ingredients, and later steps, to the DB)
//   6. File uploads        (validate, name, save and delete uploaded images)



// ======================================================================
// 1. COMPATIBILITY
// Only runs on servers older than PHP 8.2.
// ======================================================================

// Not AI: this fallback came from a classmate's Canvas post.
// AI [A8] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): Look over all my code and find cleanup work.
// Claude only suggested keeping this one shared copy here instead of a pasted copy on every page; I moved it.
// Fallback for servers running PHP older than 8.2 (such as the school's digm
// server), where mysqli_execute_query() doesn't exist yet. It does the same
// job with older mysqli functions: prepare the SQL, bind each value to its ?,
// then run it. On PHP 8.2 and newer the real function exists, so this block
// is skipped.
if (!function_exists('mysqli_execute_query')) {
  function mysqli_execute_query(mysqli $mysql, string $query, ?array $params = null): mysqli_result|bool {
    // Keep the latest statement alive until the next query, so
    // mysqli_affected_rows() and mysqli_insert_id() still report its result
    // (closing it would reset them).
    static $last_statement = null;

    $statement = mysqli_prepare($mysql, $query);
    $last_statement = $statement;

    if ($params !== null && $params !== []) {
      $types = '';
      foreach ($params as $value) {
        $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
      }
      $values = array_values($params);
      mysqli_stmt_bind_param($statement, $types, ...$values);
    }

    mysqli_stmt_execute($statement);

    // INSERT, UPDATE and DELETE return no rows: report success with true,
    // like the real function, without asking for a result.
    if (mysqli_stmt_result_metadata($statement) === false) {
      return true;
    }

    return mysqli_stmt_get_result($statement);
  }
}



// ======================================================================
// 2. OUTPUT AND INPUT HELPERS
// Escape values for HTML, and read GET/POST values safely.
// ======================================================================

// AI [A3] — Claude Opus 5.5, 2026-10-20. Prompt (paraphrased): Build on my search and list pages with a related table for the alpha.
// Written by Claude (get_value's array check came from Claude's alpha review). I typed and tested e() and get_value().
// Escape a value before writing it into HTML
function e(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Read one value from the URL query string, trimmed ('' if missing or not text)
function get_value(string $key): string {
  $value = $_GET[$key] ?? '';
  return is_string($value) ? trim($value) : '';
}

// AI [A6] — Claude Opus 5.5, 2026-11-11. Prompt (paraphrased): Stand by and help me build create and edit for the beta.
// Guided: I wrote post_value() as the POST version of get_value(); Claude reviewed it.
// Read one value from POST, trimmed ('' if missing or not text)
function post_value(string $key): string {
  $value = $_POST[$key] ?? '';
  return is_string($value) ? trim($value) : '';
}

// AI [A11] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Find refactor opportunities in functions.php.
// Guided: Claude suggested server_error() and its signature; I wrote it and replaced the repeated catch code with it.
// Log the real error (for me, in the PHP error log), send a 500 status, and stop with a generic message.
// Visitors never see database details. Used in every catch that can't recover.
function server_error(Throwable $e): void {
  error_log($e->getMessage());
  http_response_code(500);
  exit('An error occurred. Please try again later.');
}

// AI [A21] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through CSRF protection step by step, with detailed explanations.
// Guided: I wrote csrf_token() from Claude's steps and general example.
// The CSRF token: one random 64-character string per session, kept in $_SESSION and printed
// as a hidden field in every admin form. random_bytes() is unguessable, unlike rand().
function csrf_token(): string {
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

// AI [A21] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through CSRF protection step by step, with detailed explanations.
// Guided: I wrote check_csrf() from Claude's steps.
// Stops a POST with 403 unless its token matches the session copy. Another site can make the
// browser send a form here, but it can't read our pages, so it can't know the token.
// hash_equals() takes the same time however much matches, so timing gives nothing away.
function check_csrf(): void {
  $expected = $_SESSION['csrf_token'] ?? '';
  $sent = $_POST['csrf_token'] ?? '';

  if ($expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
    http_response_code(403);
    exit('Your form expired. Go back, reload the page, and try again.');
  }
}



// ======================================================================
// 3. RECIPE READS
// SELECT queries for the list, search and detail pages.
// ======================================================================

// AI [A3] — Claude Opus 5.5, 2026-10-20. Prompt (paraphrased): Build on my search and list pages with a related table for the alpha.
// Written by Claude: all_recipes(). I typed and tested it.
// Every recipe with its category name. No user input, so mysqli_query is fine.
function all_recipes(mysqli $conn): array {
  $sql = 'SELECT recipes.id, recipes.title, recipes.subtitle, recipes.servings, recipes.main_image, categories.name AS category
          FROM recipes
          INNER JOIN categories ON recipes.category_id = categories.id
          ORDER BY recipes.title';
  $result = mysqli_query($conn, $sql);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// AI [A3] — Claude Opus 5.5, 2026-10-20. Prompt (paraphrased): Build on my search and list pages with a related table for the alpha.
// Written by Claude: search_recipes() (the JOIN, DISTINCT and LIKE parameters). I typed and tested it.
// Recipes whose title, subtitle, category or any ingredient contains $q.
// $q comes from the user, so it only reaches SQL as a bound parameter.
// AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time.
// Guided: I added the $category parameter and the AND (? = 0 OR recipes.category_id = ?) filter; 0 means all categories.
function search_recipes(mysqli $conn, string $q, int $category): array {
  $sql = 'SELECT DISTINCT recipes.id, recipes.title, recipes.subtitle, recipes.servings, recipes.main_image, categories.name AS category
          FROM recipes
          INNER JOIN categories ON recipes.category_id = categories.id
          LEFT JOIN ingredients ON ingredients.recipe_id = recipes.id
          WHERE (recipes.title LIKE ?
             OR recipes.subtitle LIKE ?
             OR categories.name LIKE ?
             OR ingredients.name LIKE ?)
             AND (? = 0 OR recipes.category_id = ?)
          ORDER BY recipes.title';
  $like = '%' . $q . '%';
  $result = mysqli_execute_query($conn, $sql, [$like, $like, $like, $like, $category, $category]);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// AI [A4] — Claude Opus 5.5, 2026-10-28. Prompt (paraphrased): Add a steps table, the recipe images and a page for a single recipe.
// Written by Claude: find_recipe(). I typed and tested it.
// One recipe with its category name and image paths, or null if no recipe has this id.
// $id comes from the URL, so it only reaches SQL as a bound parameter.
function find_recipe(mysqli $conn, int $id): ?array {
  $sql = 'SELECT recipes.id, recipes.title, recipes.subtitle, recipes.servings,
                 recipes.main_image, recipes.ingredients_image, recipes.category_id, categories.name AS category
          FROM recipes
          INNER JOIN categories ON recipes.category_id = categories.id
          WHERE recipes.id = ?';
  $result = mysqli_execute_query($conn, $sql, [$id]);
  return mysqli_fetch_assoc($result);
}

// AI [A4] — Claude Opus 5.5, 2026-10-28. Prompt (paraphrased): Add a steps table, the recipe images and a page for a single recipe.
// Written by Claude: recipe_ingredients(). I typed and tested it.
// One recipe's ingredient lines, in recipe order
function recipe_ingredients(mysqli $conn, int $recipe_id): array {
  $sql = 'SELECT quantity, unit, name
          FROM ingredients
          WHERE recipe_id = ?
          ORDER BY sort_order';
  $result = mysqli_execute_query($conn, $sql, [$recipe_id]);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// AI [A4] — Claude Opus 5.5, 2026-10-28. Prompt (paraphrased): Add a steps table, the recipe images and a page for a single recipe.
// Written by Claude: recipe_steps(). I typed and tested it.
// One recipe's steps, in order. title and image can be NULL.
function recipe_steps(mysqli $conn, int $recipe_id): array {
  $sql = 'SELECT step_number, title, instructions, image
          FROM steps
          WHERE recipe_id = ?
          ORDER BY step_number';
  $result = mysqli_execute_query($conn, $sql, [$recipe_id]);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// AI [A4] — Claude Opus 5.5, 2026-10-28. Prompt (paraphrased): Add a steps table, the recipe images and a page for a single recipe.
// Written by Claude: format_ingredient(). I typed and tested it.
// One ingredient row as a line of text, e.g. "2 cloves Garlic" or "1 Lime" (no unit)
function format_ingredient(array $ingredient): string {
  $line = $ingredient['quantity'];
  if ($ingredient['unit'] !== null) {
    $line .= ' ' . $ingredient['unit'];
  }
  return $line . ' ' . $ingredient['name'];
}

// AI [A11] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Find refactor opportunities in functions.php.
// Guided: Claude suggested all_categories() for the two category dropdowns; I wrote it.
// Every category (id, name) for the category dropdowns. No user input, so mysqli_query is fine.
function all_categories(mysqli $conn): array {
  return mysqli_fetch_all(mysqli_query($conn, 'SELECT id, name FROM categories ORDER BY name'), MYSQLI_ASSOC);
}


// ======================================================================
// 4. RECIPE FORM: READ AND VALIDATE
// Turn raw POST data into clean values, then check them.
// Each validate_* function returns a list of error messages (empty = valid).
// ======================================================================

// AI [A6] — Claude Opus 5.5, 2026-11-11. Prompt (paraphrased): Stand by and help me build create and edit for the beta.
// Guided: I wrote read_recipe_form(); Claude reviewed it.
// Read and clean the recipe form fields from POST (blank subtitle becomes null, bad numbers become false)
function read_recipe_form(): array {
  $title = post_value('title');
  $subtitle = post_value('subtitle');
  $subtitle = $subtitle === '' ? null : $subtitle;
  $category = filter_var(post_value('category'), FILTER_VALIDATE_INT);
  $servings = filter_var(post_value('servings'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);

  return [
    'title' => $title,
    'subtitle' => $subtitle,
    'category' => $category,
    'servings' => $servings
  ];
}

// AI [A6] — Claude Opus 5.5, 2026-11-11. Prompt (paraphrased): Stand by and help me build create and edit for the beta.
// Guided: I wrote validate_recipe(); Claude reviewed it and wrote the category check marked inside.
// Check the cleaned recipe fields; returns a list of error messages (empty = valid).
function validate_recipe(mysqli $conn, string $title, ?string $subtitle, int|false $category, int|false $servings): array {
  $errors = [];

  if ($title === '') {
    $errors[] = 'Title is required.';
  }
  elseif (mb_strlen($title) > 120) {
    $errors[] = 'Title must be no more than 120 characters long.';
  }

  if ($subtitle !== null && mb_strlen($subtitle) > 120) {
    $errors[] = 'Subtitle must be no more than 120 characters long.';
  }

  if (!$category) {
    $errors[] = 'Category is required.';
  }
  else {
    // AI [A6] — Claude Opus 5.5, 2026-11-11. Prompt (paraphrased): How do I make sure the submitted category is real?
    // Written by Claude: check that the chosen category exists in the database.
    $check = mysqli_execute_query($conn, 'SELECT id FROM categories WHERE id = ?', [$category]);
    if (mysqli_num_rows($check) === 0) {
      $errors[] = 'Category does not exist, choose a valid category';
    }
  }

  if (empty($servings)) {
    $errors[] = 'Servings must be a whole number from 1 to 12.';
  }

  return $errors;
}

// AI [A9] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): Give me a step-by-step plan for editing ingredients, with general examples only.
// Guided: I wrote read_ingredient_rows() from Claude's steps and fixed the bugs it flagged.
// Read the ingredient rows from POST, trimmed; blank rows skipped, blank unit becomes null.
function read_ingredient_rows(): array {
  // The form sends ingredients[i][quantity|unit|name], which PHP turns into one nested array per row
  $raw = $_POST['ingredients'] ?? [];
  // A hand-made request could send anything, so give up unless it's a list of rows
  if (!is_array($raw)) {
    return [];
  }
  $rows = [];
  foreach ($raw as $row) {
    if (!is_array($row)) {
      continue;
    }
    // Trim each field; anything that isn't text (like an array) becomes ''
    $quantity = $row['quantity'] ?? '';
    $quantity = is_string($quantity) ? trim($quantity) : '';
    $name = $row['name'] ?? '';
    $name = is_string($name) ? trim($name) : '';
    $unit = $row['unit'] ?? '';
    $unit = is_string($unit) ? trim($unit) : '';
    // Nothing typed: skip the row. This is how the blank row and cleared rows (deleted ingredients) drop out
    if ($name === '' && $unit === '' && $quantity === '') {
      continue;
    }
    // Add it to the clean list. [] numbers rows 0, 1, 2 with no gaps, which becomes sort_order when saving
    $rows[] = [
      'name' => $name,
      'unit' => $unit === '' ? null : $unit,
      'quantity' => $quantity
    ];
  }
  return $rows;
}

// AI [A9] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): Give me a step-by-step plan for editing ingredients, with general examples only.
// Guided: I wrote validate_ingredients() from Claude's steps and fixed the bugs it flagged (a return inside the loop, the unit limit).
// Check cleaned ingredient rows; returns a list of error messages (empty = valid). Limits match the DB columns.
function validate_ingredients(array $rows): array {
  $errors = [];
  foreach ($rows as $i => $row) {
    $n = $i + 1; // Human-readable row number for error messages
    if ($row['name'] === '') {
      $errors[] = "Ingredient $n: Name is required.";
    }
    elseif (mb_strlen($row['name']) > 255) {
      $errors[] = "Ingredient $n: Name is too long. (Max 255 characters)";
    }

    if ($row['quantity'] === '') {
      $errors[] = "Ingredient $n: Quantity is required.";
    }
    elseif (mb_strlen($row['quantity']) > 10) {
      $errors[] = "Ingredient $n: Quantity is too long. (Max 10 characters)";
    }

    if ($row['unit'] !== null && mb_strlen($row['unit']) > 20) {
      $errors[] = "Ingredient $n: Unit is too long. (Max 20 characters)";
    }
  }
  return $errors;
}

// AI [A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Help me add step editing with a title, instructions and an image per step.
// Guided: I wrote read_step_rows(); Claude suggested only trusting images that are in the DB.
// Read the step rows from POST, trimmed; rows with no title and no instructions are skipped (that deletes the step).
// A row's current image is kept only if it is in $allowed_images (this recipe's real step images from the DB), so a hidden field edited in the browser can't point a step at any other file. 'key' is the row's original form number, used to find its uploaded file in $_FILES['step_image'].
function read_step_rows(array $allowed_images): array {
  // Same pattern as read_ingredient_rows, but keep $i (the row's number in the form) for finding its file
  $raw = $_POST['steps'] ?? [];
  if (!is_array($raw)) {
    return [];
  }
  $rows = [];
  foreach ($raw as $i =>$row) {
    if (!is_array($row)) {
      continue;
    }
    $title = $row['title'] ?? '';
    $title = is_string($title) ? trim($title) : '';
    $instructions = $row['instructions'] ?? '';
    $instructions = is_string($instructions) ? trim($instructions) : '';
    // No title and no instructions: skip it (the blank row, or a step cleared to delete it)
    if ($title === '' && $instructions === '') {
      continue;
    }
    // Security check: only trust the hidden current_image if it is exactly one of this recipe's step images
    $current = $row['current_image'] ?? '';
    $image = (is_string($current) && in_array($current, $allowed_images, true)) ? $current : null;
    // image = trusted current path or null, remove_image = was the box ticked, key = original form number
    $rows[] = [
      'title' => $title,
      'instructions' => $instructions,
      'image' => $image,
      'remove_image' => ($row['remove_image'] ?? '') === '1',
      'key' => $i 
    ];
  }
  return $rows;
}

// AI [A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Help me add step editing with a title, instructions and an image per step.
// Guided: I wrote validate_steps() from Claude's steps; Claude reviewed it.
// Check cleaned step rows; returns a list of error messages (empty = valid). Title and instructions are required.
function validate_steps(array $rows): array {
  $errors = [];
  foreach ($rows as $i => $row) {
    $n = $i + 1; // Human-readable row number for error messages
    if ($row['title'] === '') {
      $errors[] = "Step $n: Title is required.";
    }
    elseif (mb_strlen($row['title']) > 120) {
      $errors[] = "Step $n: Title is too long. (Max 120 characters)";
    }
    if ($row['instructions'] === '') {
      $errors[] = "Step $n: Instructions are required.";
    }
    elseif (mb_strlen($row['instructions']) > 5000) {
      $errors[] = "Step $n: Instructions are too long. (Max 5000 characters)";
    }
  }
  return $errors;
}



// ======================================================================
// 5. RECIPE SAVING
// Writes to the DB. Pages call these inside a transaction.
// ======================================================================

// AI [A9] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): How should edited ingredients be saved?
// Guided: Claude explained delete-then-insert inside a transaction; I wrote save_ingredients().
// Replace a recipe's ingredients with $rows (delete all, then insert in order; sort_order = position + 1).
// Called inside the page's transaction, so a failure here undoes the whole save.
function save_ingredients(mysqli $conn, int $recipe_id, array $rows): void {
  // Delete existing ingredients for the recipe
  mysqli_execute_query($conn, 'DELETE FROM ingredients WHERE recipe_id = ?', [$recipe_id]);

  // Insert new ingredients
  foreach ($rows as $i => $row) {
    mysqli_execute_query($conn, 'INSERT INTO ingredients (recipe_id, sort_order, name, unit, quantity) VALUES (?, ?, ?, ?, ?)', [$recipe_id, $i + 1, $row['name'], $row['unit'], $row['quantity']]);
  }
}

// AI [A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Help me add step editing with a title, instructions and an image per step.
// Guided: I wrote save_steps() with the same pattern as save_ingredients().
// Replace a recipe's steps with $rows (delete all, then insert in order; step_number = position + 1).
// Called inside the page's transaction, like save_ingredients().
function save_steps(mysqli $conn, int $recipe_id, array $rows): void {
  //Delete existing steps for the recipe
  mysqli_execute_query($conn, 'DELETE FROM steps WHERE recipe_id = ?', [$recipe_id]);
  
  //Insert new steps
  foreach ($rows as $i => $row) {
    mysqli_execute_query($conn, 'INSERT INTO steps (recipe_id, step_number, title, instructions, image) VALUES (?, ?, ?, ?, ?)', [$recipe_id, $i + 1, $row['title'], $row['instructions'], $row['image']]);
  }
}

// AI [A13] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Make delete one transaction that also removes the uploaded files.
// Guided: I wrote delete_recipe() from Claude's steps.
// Delete a recipe with its ingredients and steps in one transaction, then remove its uploaded image files.
// Throws mysqli_sql_exception (after rolling back) so the page decides how to report it.
function delete_recipe(mysqli $conn, int $id, string $folder): void {
  // Collect the image paths first: once the rows are deleted they can't be looked up
  $recipe = find_recipe($conn, $id);
  $main_image = $recipe['main_image'] ?? null;
  $step_images = array_column(recipe_steps($conn, $id), 'image');
  $images_to_delete = array_merge([$main_image], $step_images);

  // Child rows first (they point at the recipe), then the recipe itself; all or nothing
  mysqli_begin_transaction($conn);
  try {
    mysqli_execute_query($conn, 'DELETE FROM ingredients WHERE recipe_id = ?', [$id]);
    mysqli_execute_query($conn, 'DELETE FROM steps WHERE recipe_id = ?', [$id]);
    mysqli_execute_query($conn, 'DELETE FROM recipes WHERE id = ?', [$id]);
    mysqli_commit($conn);
  } catch (mysqli_sql_exception $e) {
    // Something failed: undo every delete, then pass the error up to the page
    mysqli_rollback($conn);
    throw $e;
  }
  // Only after the commit: delete the files. Only uploads/ paths are removed, so nulls and the
  // original images-renamed/ photos are skipped by delete_uploaded_file()
  foreach ($images_to_delete as $path) {
    delete_uploaded_file($path, $folder);
  }
}



// ======================================================================
// 6. FILE UPLOADS
// Upload validation and storage. Files only ever go in uploads/.
// ======================================================================

// AI [A7] — Claude Opus 5.5, 2026-11-18. Prompt (paraphrased): Walk me through the week 8 upload gates one step at a time.
// Guided: I wrote make_safe_name() following the lecture; Claude reviewed it.
// Turn a client filename into a safe, unique name in the given folder using the verified extension.
function make_safe_name(string $original_name, string $ext, string $folder): string {
  $base = pathinfo($original_name, PATHINFO_FILENAME);
  $base = strtolower($base);
  $base = preg_replace('/[^a-z0-9]+/', '-', $base);
  $base = substr($base, 0, 60);
  $base = trim($base, '-');
  if ($base === '') {
    $base = 'upload';
  }

  $safe_name = $base . '.' . $ext; 
  $counter = 1;
  while (file_exists($folder . '/' . $safe_name)) {
    $safe_name = $base . '-' . $counter . '.' . $ext;
    $counter++;
  }

  return $safe_name;
}

// AI [A7] — Claude Opus 5.5, 2026-11-18. Prompt (paraphrased): Walk me through the week 8 upload gates one step at a time.
// Guided: I wrote save_upload() following the lecture; Claude reviewed it.
// Save an uploaded image to the given folder, returning the saved filename. Throws RuntimeException on error.
function save_upload(string $tmp_name, string $original_name, int $size, int $error, string $folder): string {
  // If PHP did not receive the full upload, throw an error. This is a security measure to prevent partial uploads from being saved.
  if ($error !== UPLOAD_ERR_OK) {
    throw new RuntimeException('The file upload failed, please try again.');
  }

  // If an uploaded image is larger than 2MB, throw an error. This is a security measure to prevent large files from being uploaded.
  if ($size > 2 * 1024 * 1024) {
    throw new RuntimeException('File is too large (max 2MB).');
  }

  // Determine the MIME type of the uploaded file and map it to an extension. Only allow JPEG, PNG, and WebP.
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime_type = $finfo->file($tmp_name);
  $ext_map = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
  ];
  if (!isset($ext_map[$mime_type])) {
    throw new RuntimeException('Invalid file type. Only JPEG, PNG, and WebP are allowed.');
  }
  $ext = $ext_map[$mime_type];

  // Generate a safe filename based on the original name and extension, ensuring it doesn't overwrite existing files.
  $safe_name = make_safe_name($original_name, $ext, $folder);

  // Move the uploaded file to the target folder with the safe name. If it fails, throw an error.
  if (!move_uploaded_file($tmp_name, $folder . '/' . $safe_name)) {
    throw new RuntimeException('Could not save the file');
  }

  return $safe_name;
}

// AI [A7] — Claude Opus 5.5, 2026-11-18. Prompt (paraphrased): How do I delete the old file when an image is replaced or removed?
// Guided: I wrote delete_uploaded_file(); Claude suggested only deleting uploads/ paths, by basename().
// Delete an uploaded file if it exists and is in the uploads folder. Does nothing if the path is null or not in the uploads folder.
function delete_uploaded_file(?string $path, string $folder): void {
  if ($path === null || !str_starts_with($path, 'uploads/')) {
    return;
  }
  $full_path = $folder . '/' . basename($path);
  if (is_file($full_path)) {
    unlink($full_path);
  }
}

// AI [A11] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Find refactor opportunities in functions.php.
// Guided: Claude suggested process_image_upload(), its signature and its three cases; I wrote it.
// Decide an image path after a form save: a new upload wins, then the Remove checkbox, otherwise keep $current.
// Returns "uploads/<name>", null (removed or none), or $current. Throws RuntimeException if the upload is invalid.
function process_image_upload(?array $file, ?string $current, bool $remove, string $folder): ?string {
  // 1. A new file was picked (error 4 means the input was left empty): validate it, save it, use the new path
  if ($file !== null && is_int($file['error'] ?? null) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
    $saved = save_upload($file['tmp_name'], $file['name'], $file['size'], $file['error'], $folder);
    return 'uploads/' . $saved;
  }
  // 2. No new file, but Remove was ticked: no image
  if ($remove) {
    return null;
  }
  // 3. Neither: keep the current image
  return $current;
}

// AI [A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): How do I read each step's file from the step_image[i] inputs?
// Guided: Claude explained how PHP groups $_FILES for bracketed inputs; I wrote uploaded_file_at().
// Collect one row's upload from a bracketed file input (like step_image[3]) into the normal one-file shape.
// PHP groups these by property, so row 3's file is spread over $_FILES['step_image']['name'][3], ['tmp_name'][3],
// ['size'][3] and ['error'][3]. Returns null if that row sent no file input.
function uploaded_file_at(string $field, int|string $key): ?array {
  $files = $_FILES[$field] ?? null;
  if (!is_array($files) || !isset($files['error'][$key])) {
    return null;
  }
  return [
    'name' => $files['name'][$key],
    'tmp_name' => $files['tmp_name'][$key],
    'size' => $files['size'][$key],
    'error' => $files['error'][$key]
  ];
}

// AI [A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Review my process_step_images() and fix what is wrong.
// Written by Claude: my first version had no undo list or "Step N:" message, so Claude gave the corrected function, which I typed in and tested.
// Run process_image_upload() for each step row and store each step's final image path back in the row.
// Throws RuntimeException ("Step N: ...") if a file is invalid, after deleting any new files this call already saved.
function process_step_images(array $rows, string $folder): array {
  // Undo list: new files saved by this call, deleted again if a later step's file is invalid
  $saved = [];
  foreach ($rows as $i => $row) {
    try {
      $image = process_image_upload(uploaded_file_at('step_image', $row['key']), $row['image'], $row['remove_image'], $folder);
    } catch (RuntimeException $e) {
      foreach ($saved as $path) {
        delete_uploaded_file($path, $folder);
      }
      throw new RuntimeException('Step ' . ($i + 1) . ': ' . $e->getMessage());
    }
    // Not null and different from before means it was just uploaded: add it to the undo list
    if ($image !== null && $image !==  $row['image']) {
      $saved[] = $image;
    }
    // Write into $rows[$i], not $row ($row is only a copy of the row)
    $rows[$i]['image'] = $image;
  }
  return $rows;
}

?>
