<?php
declare(strict_types=1);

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

// AI use: drafted with Claude (Anthropic), reviewed and tested by me.
// Every reusable function lives here. Pages load it with require.

// Escape a value before writing it into HTML
function e(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Read one value from the URL query string, trimmed ('' if missing or not text)
function get_value(string $key): string {
  $value = $_GET[$key] ?? '';
  return is_string($value) ? trim($value) : '';
}

//Read one value from a post, trimmed ('' if missing or not text)
function post_value(string $key): string {
  $value = $_POST[$key] ?? '';
  return is_string($value) ? trim($value) : '';
}

// Every recipe with its category name. No user input, so mysqli_query is fine.
function all_recipes(mysqli $conn): array {
  $sql = 'SELECT recipes.id, recipes.title, recipes.subtitle, recipes.servings, recipes.main_image, categories.name AS category
          FROM recipes
          INNER JOIN categories ON recipes.category_id = categories.id
          ORDER BY recipes.title';
  $result = mysqli_query($conn, $sql);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Recipes whose title, subtitle, category or any ingredient contains $q.
// $q comes from the user, so it only reaches SQL as a bound parameter.
function search_recipes(mysqli $conn, string $q): array {
  $sql = 'SELECT DISTINCT recipes.id, recipes.title, recipes.subtitle, recipes.servings, recipes.main_image, categories.name AS category
          FROM recipes
          INNER JOIN categories ON recipes.category_id = categories.id
          LEFT JOIN ingredients ON ingredients.recipe_id = recipes.id
          WHERE recipes.title LIKE ?
             OR recipes.subtitle LIKE ?
             OR categories.name LIKE ?
             OR ingredients.name LIKE ?
          ORDER BY recipes.title';
  $like = '%' . $q . '%';
  $result = mysqli_execute_query($conn, $sql, [$like, $like, $like, $like]);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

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

// One recipe's ingredient lines, in recipe order
function recipe_ingredients(mysqli $conn, int $recipe_id): array {
  $sql = 'SELECT quantity, unit, name
          FROM ingredients
          WHERE recipe_id = ?
          ORDER BY sort_order';
  $result = mysqli_execute_query($conn, $sql, [$recipe_id]);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// One recipe's steps, in order. title and image can be NULL.
function recipe_steps(mysqli $conn, int $recipe_id): array {
  $sql = 'SELECT step_number, title, instructions, image
          FROM steps
          WHERE recipe_id = ?
          ORDER BY step_number';
  $result = mysqli_execute_query($conn, $sql, [$recipe_id]);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// One ingredient row as a line of text, e.g. "2 cloves Garlic" or "1 Lime" (no unit)
function format_ingredient(array $ingredient): string {
  $line = $ingredient['quantity'];
  if ($ingredient['unit'] !== null) {
    $line .= ' ' . $ingredient['unit'];
  }
  return $line . ' ' . $ingredient['name'];
}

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

// Check the cleaned recipe fields; returns a list of error messages (empty = valid). AI use: category check drafted with Claude.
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

// AI Use: Structure guided by Claude (Anthropic), built and tested by me.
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

// AI Use: Structure guided by Claude (Anthropic), built and tested by me.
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

// AI Use: Structure guided by Claude (Anthropic), built and tested by me.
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
?>