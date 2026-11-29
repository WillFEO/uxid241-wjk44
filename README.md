# uxid241-wjk44

## Project Description - Cookbook

A server-side online cookbook built with PHP and MySQL for UXID241 (Scripting for IDM II) at Drexel University. As of the beta, visitors can browse all 40 recipes, search them by keyword, and open any recipe to see its ingredients and step-by-step photos, all without logging in. Admins log in to a session-protected area where they can add, edit, and delete recipes. Every database query that uses visitor or admin input goes through a prepared statement, passwords are stored only as `password_hash` hashes, and everything printed to the page is escaped with `htmlspecialchars`.

## AI use

- **Claude (Anthropic, Claude Opus 5.5).** This is the only AI tool I used, all term, through the Claude app. My full list of requests, paraphrased, with dates and who wrote what, is in [AI-LOG.md](AI-LOG.md). Every AI-assisted block in the code has a comment like `// AI [A12]: ...` that points to its log entry and says either **written by Claude** or **guided**. Guided means I wrote the code myself from Claude's steps, explanations or generic examples, and Claude reviewed it.
  - **Written by Claude:**
    - The database tables and seed data, made from my recipe workbook.
    - The week 3 to week 5 starter code: the connection, the list, search and recipe pages, and the read queries in `inc/functions.php`.
    - `inc/session.php`, `templates/header.php` and `inc/recipe-list.php`.
    - All of the CSS and the page layout markup.
    - The textarea sizing script.
    - Most of the explanatory comments.
    - `process_step_images()`.
  - **Guided (I wrote it):**
    - Login, logout and the admin guard (week 6).
    - Create, edit and delete (beta).
    - The image upload and its validation (week 8, following the lecture).
    - The final project's ingredient and step editing, the shared form, the create page, the step image handling, the transactions and file cleanup, and `delete_recipe()`.
    - The "Add +" buttons.
  - **Recipe content:** Claude turned the course PDFs into my recipe workbook. It also wrote the content the professor left out on purpose (missing ingredients, step titles, one step, three title-only recipes and the categories), which the professor allowed. The workbook marks every AI-written row.
- **Not from AI:** the `mysqli_execute_query()` fallback for older PHP in `inc/functions.php` came from a classmate's Canvas post. Claude only suggested keeping one shared copy of it.
- **No AI used for:** setting up XAMPP, phpMyAdmin and GitHub, importing and exporting the database, deploying to the Drexel server, testing, or choosing the site's look (the fonts, colors and layout changes were my requests; Claude wrote the CSS to match).

## How to run locally

1. Install XAMPP (Windows/macOS/Linux) or MAMP (macOS/Windows) and start **Apache** and **MySQL**.
2. Put this repo inside the server's web folder: `htdocs` for XAMPP (e.g. `C:\xampp\htdocs` or `/Applications/XAMPP/htdocs`) or MAMP's `htdocs`.
3. Open phpMyAdmin (XAMPP: `http://localhost/phpmyadmin`; MAMP: `http://localhost:8888/phpMyAdmin/`), go to **Import**, choose `schema.sql`, and run it. This creates the `cookbook` database with its `categories`, `recipes`, `ingredients`, `steps` and `users` tables and seed data. No accounts are seeded; see **Admin login** below.
4. Copy `inc/config-example.php` to `inc/config.php` and fill in your MySQL username, password and port (XAMPP defaults: `root`, empty password, port 3306; MAMP defaults: `root` / `root`, port 8889).
5. Open `http://localhost/uxid241-wjk44/` (MAMP: `http://localhost:8888/uxid241-wjk44/`).

## Admin login

There is no seeded admin account. Registration is open:

1. Go to `log-in.php` (or click **Log In or Register Here** on the home page).
2. In the **Register** form, enter any valid email address and a password of at least 8 characters, then click **Register**.
3. Log in with the same email and password in the **Log In** form. You land on `admin.php`.

Any registered account can use the admin area. Logged-out visitors who open `admin.php` or `edit-recipe.php` are redirected to `log-in.php`.

## Feature built: Search

Type a keyword into the search box on the home page (or go to `search.php?q=chicken`). The search matches the keyword against recipe titles, subtitles, category names and ingredient names, using a prepared statement with `LIKE` parameters, and shows the matching recipes as cards. Each card links to the full recipe.

## Recipe image upload (Week 8)

On `edit-recipe.php?id=N` (admin only), choose a JPG, PNG or WebP file in **Main Recipe Image** and click **Save Changes**. The photo replaces that recipe's main image on the list, search and recipe pages. Leaving the field empty keeps the current image. To remove an image, tick **Remove current image** and save; the recipe then shows no photo. When an uploaded image is replaced or removed, `delete_uploaded_file()` deletes the old file from `uploads/` (only files in `uploads/`; the original `images-renamed` photos are never deleted).

Every upload goes through `save_upload()` in `inc/functions.php` before it is stored:

1. The upload error code must be `UPLOAD_ERR_OK` (PHP received the whole file).
2. The file must be 2 MB or smaller.
3. The real type is read from the file's bytes with `finfo`, never from the browser's claimed type or the filename.
4. That type must be on an allowlist (`image/jpeg`, `image/png`, `image/webp`), and the saved extension comes from the same allowlist, not from the user's filename.
5. `make_safe_name()` cleans the original name to lowercase letters, digits and hyphens (so `../../evil.php.png` becomes `evil-php.png`) and adds `-1`, `-2` and so on if the name is taken.
6. The file is moved with `move_uploaded_file`, and the path (`uploads/<name>`) is saved with a prepared `UPDATE`.

Files are stored in `uploads/`, which holds an `.htaccess` that denies any PHP-type file, so nothing in that folder can run as code. Uploaded photos are gitignored; only the folder, `.gitkeep` and `.htaccess` are committed.

## Pages

- `index.php`: home page with the search form and a link to the full recipe list.
- `recipes.php`: the list page. Shows every recipe with its subtitle, category, servings and ingredients, read from the database with mysqli.
- `recipe.php?id=N`: one full recipe (title, subtitle, photo, ingredients, and every step with its photo). Every recipe title on the list and search pages links here.
- `search.php`: search results. Matches the keyword against recipe titles, subtitles, categories and ingredient names using a prepared statement.
- `log-in.php`: log in and register forms. Login looks the user up by email with a prepared statement, checks the password with `password_verify`, then calls `session_regenerate_id(true)` and stores the user's id in `$_SESSION`. Register saves the email and a `password_hash` result (never the plain password).
- `admin.php`: the admin area (session-protected). Shows who is signed in, a **create recipe** form (title, optional subtitle, category dropdown, servings 1 to 12, all validated on the server before a prepared `INSERT`), and a list of every recipe with **Edit** and **Delete** buttons. Delete is a POST form with a confirm prompt; it removes the recipe's ingredients and steps, then the recipe, each with a prepared `DELETE ... WHERE ... = ?`.
- `edit-recipe.php?id=N`: edit one recipe (session-protected). The form is pre-filled from the database (including the current image), uses the same validation as create, accepts a new main image upload, and saves with a prepared `UPDATE ... WHERE id = ?`. An unknown id returns a 404.
- `log-out.php`: clears and destroys the session, then returns to the home page.
- `inc/`: shared code. `db.php` connects to the database, `functions.php` holds the queries plus the shared form helpers (`post_value`, `read_recipe_form`, `validate_recipe`), `recipe-list.php` is the list markup both pages share, `require-login.php` is the guard that sends anyone not logged in to `log-in.php`, and `config.php` (not committed) holds credentials.

## Database

- `categories`: one row per category (Beef, Chicken, Fish & Seafood, Pork, Turkey, Vegetarian).
- `recipes`: title, subtitle, servings, created date, and `category_id`, a foreign key to `categories.id`.
- `recipes` also stores image paths (`main_image`, `ingredients_image`) pointing into `images-renamed/`.
- `steps`: one row per step (step number, title, instructions, image path), with `recipe_id` a foreign key to `recipes.id`.
- `ingredients`: one row per ingredient line (quantity, unit, name, sort order), with `recipe_id` a foreign key to `recipes.id`.
- `users`: one row per account (unique email, `password_hash`, created date). Passwords are stored only as a `password_hash` result.
