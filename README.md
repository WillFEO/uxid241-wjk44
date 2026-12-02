# uxid241-wjk44

## Project Description - Cookbook

A server-side online cookbook built with PHP and MySQL for UXID241 (Scripting for IDM II) at Drexel University. Visitors can browse all 40 recipes, search them by keyword, filter them by category, and open any recipe to see its ingredients and step-by-step photos, all without logging in. One admin account can log in to a session-protected area to add, edit and delete recipes, including each recipe's ingredients, steps and photos. Every database query that uses visitor or admin input goes through a prepared statement, the password is stored only as a `password_hash` hash, everything printed to the page is escaped with `htmlspecialchars`, and every admin form (create, edit and delete) carries a CSRF token that the server checks before changing anything.

## AI use

- **Claude (Anthropic, Claude Opus 5.5).** This is the only AI tool I used, all term, through the Claude app. My full list of requests, paraphrased, with dates and who wrote what, is in [AI-LOG.md](AI-LOG.md). Every AI-assisted block in the code has its own comment, like `// AI [A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): ...`, with the tool, the date and a paraphrase of what I asked (not in quote marks, since it is not my exact words), followed by **Written by Claude** or **Guided**. The number points to the matching entry in the log. Guided means I wrote the code myself from Claude's steps, explanations or generic examples, and Claude reviewed it.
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
    - The category filter on the search (the query, the checks, the dropdowns and `js/search.js`).
  - **Recipe content:** Claude turned the course PDFs into my recipe workbook. It also wrote the content the professor left out on purpose (missing ingredients, step titles, one step, three title-only recipes and the categories), which the professor allowed. The workbook marks every AI-written row.
- **Not from AI:** the `mysqli_execute_query()` fallback for older PHP in `inc/functions.php` came from a classmate's Canvas post. Claude only suggested keeping one shared copy of it.
- **No AI used for:** setting up XAMPP, phpMyAdmin and GitHub, importing and exporting the database, deploying to the Drexel server, testing, or choosing the site's look (the fonts, colors and layout changes were my requests; Claude wrote the CSS to match).

## How to run locally

1. Install XAMPP (Windows/macOS/Linux) or MAMP (macOS/Windows) and start **Apache** and **MySQL**.
2. Put this repo inside the server's web folder: `htdocs` for XAMPP (e.g. `C:\xampp\htdocs` or `/Applications/XAMPP/htdocs`) or MAMP's `htdocs`.
3. Open phpMyAdmin (XAMPP: `http://localhost/phpmyadmin`; MAMP: `http://localhost:8888/phpMyAdmin/`), go to **Import**, choose `schema.sql`, and run it. This creates the `cookbook` database with its `categories`, `recipes`, `ingredients`, `steps` and `users` tables, all 40 recipes, and one admin account (see **Admin login** below).
4. Copy `inc/config.example.php` to `inc/config.php` and fill in your MySQL username, password and port (XAMPP defaults: `root`, empty password, port 3306; MAMP defaults: `root` / `root`, port 8889).
5. Open `http://localhost/uxid241-wjk44/` (MAMP: `http://localhost:8888/uxid241-wjk44/`).

## Admin login

Registration is turned off, so the only account is the one admin seeded by `schema.sql`, with the email `admin1@example.com`. Its password is not in this repo, because the project rules say no secrets in source. The database stores only its `password_hash`.

To log in on your own copy, give that account a password of your own:

1. Make a hash of it in a terminal. With XAMPP on Windows: `C:\xampp\php\php.exe -r "echo password_hash('your-password', PASSWORD_DEFAULT);"` (elsewhere: `php -r` with the same code).
2. In phpMyAdmin, open the `cookbook` database, go to **SQL**, and run `UPDATE users SET password_hash = 'paste-the-hash-here' WHERE id = 1;`
3. Log in with `admin1@example.com` and your password.

Click **Log In** in the header (or go to `log-in.php`) and sign in; you land on `admin.php`. Logged-out visitors who open `admin.php`, `create-recipe.php` or `edit-recipe.php` are redirected to `log-in.php`.

## Search and category filter

Type a keyword into the search box on the home page or the Search page (or go to `search.php?q=chicken`). The search matches the keyword against recipe titles, subtitles, category names and ingredient names, using a prepared statement with `LIKE` parameters, and shows the matching recipes as cards. Each card links to the full recipe.

**Filter axis: category** (the recipe's main protein, such as Chicken or Fish & Seafood). Both search forms have a category dropdown next to the search box, and the filter works with or without a keyword:

- Keyword and category: only recipes that match the keyword **and** are in that category (`search.php?q=garlic&category=2`).
- Category only: every recipe in that category (`search.php?category=2`).
- **All Categories** (`category=0` or no category): no filter.

On the Search page, changing the dropdown reruns the search right away and keeps the keyword (`js/search.js`). Without JavaScript, the Search button does the same. The home page doesn't rerun on its own, so people can finish typing first. The chosen category stays selected on the results page, and the results line names what was searched, such as _7 result(s) for "garlic" in Chicken_.

The category arrives in the URL, so `search.php` checks it before using it: anything that isn't a whole number of 1 or more counts as All Categories, and an id that isn't in the `categories` table gets an error message. It reaches SQL only as a bound parameter, through `AND (? = 0 OR recipes.category_id = ?)` in `search_recipes()`.

## Recipe and step image uploads

On the create and edit pages (admin only), the **Main Recipe Image** section and each step have their own image area. When there is an image, it shows as **Current image**, with **Replace with a new image** (a JPG, PNG or WebP file) and a **Remove this image** checkbox; otherwise it says **No image yet. Add one**. Leaving the file empty keeps the current image. After a save, `delete_uploaded_file()` deletes any uploaded file that is no longer used (only files in `uploads/`; the original `images-renamed/` photos are never deleted). If the save fails, the new files are deleted instead, so `uploads/` never fills with orphans.

Every upload goes through `save_upload()` in `inc/functions.php` before it is stored:

1. The upload error code must be `UPLOAD_ERR_OK` (PHP received the whole file).
2. The file must be 2 MB or smaller.
3. The real type is read from the file's bytes with `finfo`, never from the browser's claimed type or the filename.
4. That type must be on an allowlist (`image/jpeg`, `image/png`, `image/webp`), and the saved extension comes from the same allowlist, not from the user's filename.
5. `make_safe_name()` cleans the original name to lowercase letters, digits and hyphens (so `../../evil.php.png` becomes `evil-php.png`) and adds `-1`, `-2` and so on if the name is taken.
6. The file is moved with `move_uploaded_file`, and the path (`uploads/<name>`) is saved with the recipe in a prepared `INSERT` or `UPDATE`.

Files are stored in `uploads/`, which holds an `.htaccess` that denies any PHP-type file, so nothing in that folder can run as code. Uploaded photos are gitignored; only the folder, `.gitkeep` and `.htaccess` are committed.

## Pages

- `index.php`: home page with a **Browse all recipes** button and the search form (keyword and category).
- `recipes.php`: every recipe as a card (photo, title, subtitle, servings and category).
- `recipe.php?id=N`: one full recipe (photo, category, servings, ingredients, and every step with its photo). An unknown id returns a 404.
- `search.php`: search and category filter results, shown with the same cards.
- `log-in.php`: the admin login. It looks the user up by email with a prepared statement, checks the password with `password_verify`, then calls `session_regenerate_id(true)` and stores only the user's id in `$_SESSION`. A wrong email or password gets one vague message.
- `admin.php` (admin only): the recipe list with **Edit** and **Delete** for each recipe, and a **Create a new recipe** button. Delete is a POST form with a confirm prompt; `delete_recipe()` removes the recipe, its ingredients and its steps in one transaction, then deletes its uploaded photos.
- `create-recipe.php` and `edit-recipe.php?id=N` (admin only): the same form for both. It has title, subtitle, category, servings, the main image, ingredient rows and step rows (each step with its own image), and **Add Ingredient +** and **Add Step +** buttons for more rows. Everything is validated on the server first, then the recipe, ingredients and steps save in one transaction.
- `log-out.php`: clears and destroys the session, then returns to the home page.

## Code layout

- `inc/`: shared PHP.
  - `config.php` holds the credentials and is not committed; `config.example.php` is the template.
  - `db.php` connects to the database.
  - `session.php` starts the session with a hardened cookie (httponly, SameSite=Lax, and secure on HTTPS) and defines `is_logged_in()`.
  - `require-login.php` is the guard that sends anyone not logged in to `log-in.php`.
  - `functions.php` holds every query, form reader, validator, save function and upload helper, in six commented sections.
  - `recipe-list.php` is the card grid shared by the list and search pages.
- `templates/`: `header.php` (the site header and navigation on every page) and `recipe-form.php` (the shared create/edit form).
- `js/edit-recipe.js`: the **Add +** buttons and the step text box sizing on the recipe form.
- `js/search.js`: reruns the search when the category dropdown changes on the Search page.
- `css/style.css`: every style for the site.
- `images-renamed/`: the recipe photos from the course assets, one folder per recipe (`dish.jpg`, `ingredients.png`, `step-N.jpg`). Only the 313 photos the site shows are committed.
- `uploads/`: uploaded photos (gitignored), with an `.htaccess` that stops any PHP-type file from running.

## Database

- `categories`: one row per category (Beef, Chicken, Fish & Seafood, Pork, Turkey, Vegetarian).
- `recipes`: title, subtitle, servings, created date, and `category_id`, a foreign key to `categories.id`.
- `recipes` also stores image paths (`main_image`, `ingredients_image`) pointing into `images-renamed/`.
- `steps`: one row per step (step number, title, instructions, image path), with `recipe_id` a foreign key to `recipes.id`.
- `ingredients`: one row per ingredient line (quantity, unit, name, sort order), with `recipe_id` a foreign key to `recipes.id`.
- `users`: one row per account (unique email, `password_hash`, created date). Passwords are stored only as a `password_hash` result.
