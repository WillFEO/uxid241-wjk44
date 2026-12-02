# AI Log

This log records every time I used AI on this project, so a reader can tell which code I wrote and which code an AI wrote. It follows the course AI policy.

**Tool:** Claude (Anthropic), model Claude Opus 5.5, used through the Claude app for the whole term. No other AI tools were used.

**How to read it:**

- Each entry has a number like **A7**. Every AI-assisted block in the code has a comment like `// AI [A7] — Claude Opus 5.5, 2026-11-18. Prompt (paraphrased): ...` that points back to that entry.
- My prompts were very long (often a full assignment brief plus lecture notes and my own notes for context), so each entry gives the request **paraphrased** instead of pasted in full. Paraphrases are not in quote marks, because they are not my exact words.
- Each code comment uses one of two labels:
  - **Written by Claude:** Claude wrote the code. I read it, tested it, and can explain it.
  - **Guided:** I wrote the code myself, following steps, explanations or generic examples from Claude. Claude then reviewed it and pointed out bugs, which I fixed.
- Code with no `AI` tag is my own.

---

## A1. Recipe data workbook (2026-10-01 to 2026-10-06)

**Prompt (paraphrased):** Turn the professor's recipe PDFs into a spreadsheet. Then: Audit the sheet against the PDFs, fill the gaps, and match the step photos to the right steps.

**Claude produced:**

- The recipe workbook (recipes, ingredients, steps, tools, tips, images).
- Content filling the gaps the professor left in the PDFs on purpose:
  - every missing ingredient and step title;
  - step 5 of the Tuscan recipe;
  - the three recipes that only had a title;
  - a main-protein `category` for each recipe.
- The step photo order (pixel-matched to the PDFs).
- A PowerShell one-liner and a rename map that copied the photos into `images-renamed/` with clean names.

**My part:** I asked the professor about the gaps (he allowed students or AI to fill them), checked the workbook, and ran the rename myself.

**Where it shows:** the seed data in `schema.sql`. The `source` column in the workbook marks every AI-written row.

## A2. Week 3: first database and list page (2026-10-15)

**Prompt (paraphrased):** Read the lecture and my class notes, then give me a step-by-step guide with example code and an explanation of each part, for a `recipes` table seeded with my first 5 recipes and a page that lists them.

**Claude wrote:** the guide and its example code for:

- the first `recipes` table in `schema.sql`;
- `inc/config.example.php`;
- `inc/db.php` (connection in try/catch);
- `recipes.php`.

**My part:** I typed the code from the guide, set up the database in phpMyAdmin, fixed my XAMPP MySQL port problem, and tested it.

## A3. Week 4 alpha: related tables and search (2026-10-20)

**Prompt (paraphrased):** Read the week 3 context, the lecture and my repo. I want at least one more related table, building on my search and recipes pages.

**Claude wrote:**

- The `categories` and `ingredients` tables with foreign keys, and seed data for all 40 recipes from my workbook.
- `e()`, `get_value()`, `all_recipes()` and `search_recipes()` (a JOIN with DISTINCT and LIKE parameters) in `inc/functions.php`.
- `inc/recipe-list.php`, and the updated `recipes.php` and `search.php`.
- The HTTP 500 error handling in `inc/db.php`.
- After reviewing my repo against the alpha requirements: the `servings` column, the array check in `get_value()`, and a README rewrite.

**My part:** I loaded and exported the schema, typed and tested the pages, and committed.

## A4. Week 5: steps, images, recipe page and first styling (2026-10-28 to 2026-10-29)

**Prompt (paraphrased):** Add enhancements: a steps table, the recipe images, a page for a single recipe, and start on styling.

**Claude wrote:**

- The `steps` table and image-path data from my workbook.
- `find_recipe()`, `recipe_ingredients()`, `recipe_steps()` and `format_ingredient()`.
- `recipe.php` (with a 404 for a bad id) and the links to it in `inc/recipe-list.php`.
- The first version of `css/style.css`: fonts, color variables, the recipe grid and the recipe page.

**My part:** I chose the fonts, ran the database update, re-exported the schema, and tested everything.

## A5. Week 6: login and sessions (2026-11-05)

**Prompt (paraphrased):** Read the lecture and my notes, then stand by as my assistant. I want to do as much of this as I can on my own and will ask for help piece by piece.

**Guided:** I wrote the users table, the login and register forms, `admin.php`, `log-out.php` and `inc/require-login.php` myself. Claude explained `password_hash`, `password_verify` and `session_regenerate_id`, checked my code against the lecture, and pointed out bugs.

**Claude wrote:** the form and message styles in `css/style.css`, and the README update.

## A6. Week 7 beta: create, edit and delete (2026-11-11)

**Prompt (paraphrased):** Same as week 6: I build most of it myself, and you stand by for help.

**Guided:** I wrote the create form, the edit page, the delete, `read_recipe_form()`, `validate_recipe()` and `post_value()`. Claude broke the work into steps, explained validation, Post/Redirect/Get and deleting child rows first, and reviewed my code.

**Claude suggested or wrote:**

- the category dropdown that keeps the selected option;
- the POST delete form with a hidden id;
- the database check in `validate_recipe()` that the category exists;
- the admin list styles;
- the README update.

## A7. Week 8: image upload (2026-11-18)

**Prompt (paraphrased):** Walk me through the upload one step at a time, using the lecture's upload gates. Give general examples, not code for my files.

**Guided:** I wrote `save_upload()`, `make_safe_name()`, `delete_uploaded_file()` and the upload and remove block on the edit page. They follow the professor's week 8 lecture: error code, 2MB limit, finfo MIME allowlist, extension from the MIME type, safe name, and `move_uploaded_file`. Claude reviewed each step.

**Claude wrote:** the README section on uploads. The `uploads/.htaccess` file comes from the lecture.

## A8. Hosting on the Drexel server (2026-11-19, 2026-11-27)

**Prompt (paraphrased):** Look through my local repo and find out why the site won't connect to the database on the Drexel server.

**Claude did:** traced the problem to the server's `config.php` (an empty file uploaded through FileZilla). No code was written.

**Not AI:** the `mysqli_execute_query()` fallback for PHP older than 8.2 (the Drexel server's PHP is too old for that function) came from a classmate's post on Canvas. I added it to my code myself.

**Claude suggested (2026-11-27):** keep one copy of the fallback in `inc/functions.php`, which every page already requires, instead of a pasted copy on each page. I removed the extra copies.

**My part:** I deployed the site and tested it on the server.

## A9. Final: plan, ingredient editing and the Add buttons (2026-11-27)

**Prompt (paraphrased):** Look over all my code, make a step-by-step plan for the final, and give me one step at a time. I want to avoid you generating my code, but general examples are fine. Also: Could the form have JavaScript 'Add +' buttons for more rows?

**Guided:**

- The ingredient rows in the form.
- `read_ingredient_rows()`, `validate_ingredients()` and `save_ingredients()`.
- Saving the recipe and its ingredients in one transaction.
- `js/edit-recipe.js` (`setupAddButton()`).

Claude gave the plan, generic examples (including the `<template>` and `__INDEX__` pattern), and reviews. I fixed the bugs it found, such as a `return` inside a loop.

## A10. Final: shared form and create page (2026-11-27)

**Prompt (paraphrased):** Should the create page share the form with the edit page? If so, how should it be organized?

**Guided:** I built `templates/recipe-form.php` (used by both pages) and `create-recipe.php` (INSERT, `mysqli_insert_id()`, one transaction). I moved creating recipes out of `admin.php`.

**Claude wrote:** the comment at the top of the form partial that lists the variables each page must set.

## A11. Final: refactors (2026-11-27 to 2026-11-28)

**Prompt (paraphrased):** Add section comments to `functions.php` and find refactor opportunities.

**Claude wrote:** the section layout of `inc/functions.php`. This changed comments and order only, no code.

**Guided:** Claude suggested `process_image_upload()`, `all_categories()` and `server_error()`, with their signatures and behavior. I wrote them and replaced the repeated code with calls to them.

## A12. Final: step editing and step images (2026-11-27 to 2026-11-28)

**Prompt (paraphrased):** Next, steps: each step needs a title, instructions and its own image that can be added, replaced or removed.

**Guided:** I wrote:

- the step rows in the form (from Claude's markup examples);
- `read_step_rows()` (only trusts a current image that is in the database), `validate_steps()`, `uploaded_file_at()` and `save_steps()`;
- the file cleanup in both pages: after a commit, delete old minus new; on a rollback, delete new minus old.

**Claude wrote:** the corrected `process_step_images()`. My version was missing the undo list and the "Step N:" error message, so Claude gave the full fixed function, which I typed in. Claude also caught bugs in my page code, such as a loop variable overwriting `$old_image`.

## A13. Final: delete with transaction and file cleanup (2026-11-28)

**Prompt (paraphrased):** Make delete safe: everything in one transaction, and remove the recipe's uploaded files.

**Guided:** I wrote `delete_recipe()` and the try/catch in `admin.php` from Claude's steps.

## A14. Final: explanatory comments (2026-11-28)

**Prompt (paraphrased):** Add more inline comments and AI comments across the code. Share your plan before you do it.

**Claude wrote:** most of the descriptive comments in the PHP files. These include the numbered page-flow steps in the edit and create pages and the comment above each function. The edit only added comments: Claude checked that every code line stayed the same.

## A15. Final: navigation, sessions and removing registration (2026-11-28)

**Prompt (paraphrased):** Do the navigation and styling (the professor cares less about CSS, so you can write it, with good comments and AI-use comments). Add edit links, and remove the registration form, because the live site lets anyone register.

**Claude wrote:**

- `templates/header.php`, and the header on every page.
- `inc/session.php`: hardened cookie settings and `is_logged_in()`.
- The session changes in `inc/require-login.php`, `log-in.php` and `log-out.php`.
- Removing registration from `log-in.php`.
- The "Edit this recipe" and "View this recipe" links.
- Styles for the header, buttons, admin page and recipe form.

**My part:** I reviewed it and tested it on my laptop.

## A16. Final: styling review (2026-11-29)

**Prompt (paraphrased):** a long list of design changes:

- a stronger header;
- centered page titles with subtitles;
- a big "Browse all recipes" button;
- a centered search with the button beside the box;
- cards that are fully clickable, with a hover lift, servings and a category tag;
- a two-column recipe header and ingredients section;
- tighter labels;
- one admin panel;
- a centered recipe form with clearer image sections and styled file inputs.

All of it had to work on phones. A follow-up round asked for transitions, a custom checkbox, bigger section headings, a white background behind ingredient photos, the main image moved above ingredients, and taller step text boxes.

**Claude wrote:**

- the CSS;
- the markup changes for those designs, across the pages, `inc/recipe-list.php`, `templates/header.php` and `templates/recipe-form.php`;
- the textarea auto-height code in `js/edit-recipe.js`.

**My part:** I reviewed each round on desktop and phone and asked for changes.

## A17. Final: AI attribution (2026-11-29)

**Prompt (paraphrased):** Go through all my AI-use comments so they follow the course AI policy as closely as possible. Paraphrase my prompts instead of quoting them.

**Claude wrote:** this log, the `AI [A#]` tags in the code (comments only), and the README "AI use" section.

## A18. Final: fixes from the professor's feedback (2026-12-01)

**Prompt (paraphrased):** The professor says the README is out of date (it still describes open registration) and some inline comments only say 'see above'. Read over the README, flag what's stale and fix it, and give every AI-assisted block its own comment with the tool, date and what I asked.

**Claude wrote:**

- The rewritten inline AI comments. Every block now has its own two-line tag: tool, date and the paraphrased ask, then who wrote it. This changed comments only, and Claude checked that every code line stayed the same.
- The README updates: the project description, run-locally step 3, the search and image upload sections, the page list, and a new code layout section.

- Later the same day, at my request: the paraphrased prompts lost their quote marks and are now labeled `Prompt (paraphrased):`, in the code comments, this log and the README. Comments only; the code stayed the same.

**My part:** I reviewed the changes.

## A19. Final: search filter by category (2026-12-01)

**Prompt (paraphrased):** Plan a category filter for the search that works before and after a search, then walk me through it one step at a time with general examples. Also: if the JavaScript is easy, I'd like the results to refresh as soon as the category changes, and style the dropdown, on phones too.

**Guided:** I wrote:

- reading and checking `category` in `search.php` (`filter_var` with `min_range`, and the check that the id is a real category);
- the `$category` parameter and the `AND (? = 0 OR recipes.category_id = ?)` filter in `search_recipes()`;
- the category dropdown that keeps its selection, on the Search page and the home page;
- `js/search.js` (rerun the search on change, but not when the box is empty and All Categories is picked), from a general example;
- the results line, using an id => name lookup built with `array_column()`.

Claude explained `#` vs `.` selectors and `array_column()` with a key column, and reviewed each step. It caught that `$categories[$category]` used list positions instead of ids. I chose to skip the category links on the All Recipes page (the dropdown covers it) and to leave the auto-search off the home page.

**Claude wrote:**

- the first comment line in `js/search.js`;
- the dropdown CSS (green arrow, and wrapping the search row onto two lines on phones);
- the README "Search and category filter" section;
- this entry and the `AI [A19]` tags.

## A21. Final: CSRF protection (2026-12-01)

**Prompt (paraphrased):** Get me started with CSRF protection, and explain each step in detail, because this is new to me.

**Guided:** I wrote `csrf_token()` and `check_csrf()` in `inc/functions.php`, the `check_csrf()` call at the start of the POST handling in `admin.php`, `create-recipe.php` and `edit-recipe.php`, and the hidden token field in `templates/recipe-form.php` and the delete form. Claude explained what CSRF is, the three pieces (make, check, send), and why the check uses `random_bytes()`, `hash_equals()`, an empty-token guard and a 403. Claude also gave a general example and reviewed my code.

**Claude wrote:** the comments above the two functions and this entry.

**Also in this session (Claude):** renamed `inc/config-example.php` to `inc/config.example.php` to match the assignment's wording, and changed `.gitignore` so the 313 photos the site uses are committed.

## A22. Final: session cookie path on the shared server (2026-12-01)

**Prompt (paraphrased):** My live site is at digmstudents.westphal.drexel.edu/~wjk44/, with every student's site on the same domain. Is the session cookie's path an issue there?

**Claude wrote:** the `path` line in `inc/session.php`. It limits the session cookie to the site's own folder instead of the whole domain, so other students' pages on the same server never receive it.
