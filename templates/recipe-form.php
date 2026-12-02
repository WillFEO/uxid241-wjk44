<?php
declare(strict_types=1);

// AI [A10] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): Should create and edit share one form?
// Guided: I built this partial; Claude wrote this header comment and the AI-tagged markup below.
// One recipe form used by both create-recipe.php and edit-recipe.php.
// It has no logic of its own: the page that requires it must set these first.
//   $form_action      string        URL the form posts to
//   $submit_label     string        text on the submit button
//   $errors           array         error messages to list above the form (empty = none)
//   $title            string        recipe title
//   $subtitle         ?string       recipe subtitle (null = none)
//   $category         int|false     selected category id
//   $servings         int|false     servings (1 to 12)
//   $categories       array         every category, from all_categories()
//   $ingredient_rows  array         ingredient rows (quantity, unit, name), incl. the blank row
//   $step_rows        array         step rows (title, instructions, image), incl. the blank row
//   $current_image    ?string       current main image path (null = none)

?>
<?php // .form-wrap centers the errors and the form together in the page ?>
<div class="form-wrap">
<?php if ($errors): ?>
  <ul class="error">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<form class="recipe-form" action="<?= e($form_action) ?>" method="post" enctype="multipart/form-data">
  <?php // AI [A21] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through CSRF protection step by step, with detailed explanations. Guided: I added the hidden CSRF token field (create and edit). ?>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <?php // AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Center the form and put labels closer to their fields. Written by Claude: the .field wrappers and the category/servings row. ?>
  <div class="field">
    <label for="title">Title:</label>
    <input type="text" id="title" name="title" value="<?= e($title) ?>" required>
  </div>
  <div class="field">
    <label for="subtitle">Subtitle:</label>
    <input type="text" id="subtitle" name="subtitle" value="<?= e($subtitle ?? '') ?>">
  </div>
  <div class="field-pair">
    <div class="field">
      <label for="category">Category:</label>
      <?php // AI [A6] — Claude Opus 5.5, 2026-11-11. Prompt (paraphrased): How do I keep the chosen category selected after an error? Guided: Claude suggested the selected check; I wrote it. ?>
      <select id="category" name="category" required>
        <option value="">Choose a category</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="servings">Servings (1 to 12):</label>
      <input type="number" id="servings" name="servings" value="<?= (int)$servings ?>" min="1" max="12" required>
    </div>
  </div>
  <?php // AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Make it clear there is a current image, then offer to replace or remove it. Written by Claude: the main image section. ?>
  <?php // Main photo: same layout as the step photos (current image first, then replace or remove) ?>
  <fieldset>
    <legend>Main Recipe Image</legend>
    <div class="image-field">
      <?php if ($current_image): ?>
        <figure class="current-image">
          <img src="<?= e($current_image) ?>" alt="Current photo of <?= e($title) ?>">
          <figcaption>Current image</figcaption>
        </figure>
      <?php endif; ?>
      <div class="image-options">
        <label for="main_image"><?= $current_image ? 'Replace with a new image:' : 'No image yet. Add one:' ?></label>
        <input type="file" id="main_image" name="main_image" accept="image/jpeg, image/png, image/webp">
        <?php if ($current_image): ?>
          <label class="checkbox" for="remove_image"><input type="checkbox" id="remove_image" name="remove_image" value="1"> Remove this image</label>
        <?php endif; ?>
      </div>
    </div>
  </fieldset>
  <fieldset>
    <legend>Ingredients</legend>
    <?php // AI [A9] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): Could the form have JavaScript Add + buttons for more ingredient rows? Guided: I wrote the ingredient rows and template from Claude's generic example. ?>
    <?php // Each row's inputs are named ingredients[i][...], so PHP receives one array per row ?>
    <div id="ingredient-rows">
      <?php foreach ($ingredient_rows as $i => $ingredient): ?>
        <div class="ingredient-row">
          <input type="text" name="ingredients[<?= (int)$i ?>][quantity]" value="<?= e($ingredient['quantity']) ?>" aria-label="Quantity" placeholder="Qty">
          <input type="text" name="ingredients[<?= (int)$i ?>][unit]" value="<?= e($ingredient['unit'] ?? '') ?>" aria-label="Unit" placeholder="Unit">
          <input type="text" name="ingredients[<?= (int)$i ?>][name]" value="<?= e($ingredient['name']) ?>" aria-label="Ingredient" placeholder="Ingredient">
        </div>
      <?php endforeach; ?>
    </div>
    <?php // Hidden blank row for the Add + button: js/edit-recipe.js copies it and swaps __INDEX__ for the next row number ?>
    <template id="ingredient-template">
      <div class="ingredient-row">
        <input type="text" name="ingredients[__INDEX__][quantity]" aria-label="Quantity" placeholder="Qty">
        <input type="text" name="ingredients[__INDEX__][unit]" aria-label="Unit" placeholder="Unit">
        <input type="text" name="ingredients[__INDEX__][name]" aria-label="Ingredient" placeholder="Ingredient">
      </div>
    </template>
    <button type="button" id="add-ingredient">Add Ingredient +</button>
  </fieldset>
  <fieldset>
    <legend>Steps</legend>
    <?php // AI [A12] — Claude Opus 5.5, 2026-11-28. Prompt (paraphrased): Help me add step editing with a title, instructions and an image per step. Guided: I wrote the step rows from Claude's markup examples. ?>
    <?php // Same row pattern as ingredients: steps[i][title] and steps[i][instructions] ?>
    <div id="step-rows">
      <?php foreach ($step_rows as $i => $step): ?>
        <div class="step-row">
          <h3>Step <?= (int)$i + 1 ?></h3>
          <input type="text" name="steps[<?= (int)$i ?>][title]" value="<?= e($step['title'] ?? '') ?>" aria-label="Step Title" placeholder="Step Title">
          <textarea name="steps[<?= (int)$i ?>][instructions]" rows="4" aria-label="Step Instructions" placeholder="Step Instructions"><?= e($step['instructions']) ?></textarea>
          <?php // AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Make it clear there is a current image, then offer to replace or remove it. Written by Claude: the .image-field layout. ?>
          <?php // Existing photo: a preview, its path in a hidden field (only trusted if it matches the DB on save), and a Remove box ?>
          <div class="image-field">
            <?php if ($step['image']): ?>
              <figure class="current-image">
                <img src="<?= e($step['image']) ?>" alt="Step <?= (int)$i + 1 ?>">
                <figcaption>Current image</figcaption>
              </figure>
              <input type="hidden" name="steps[<?= (int)$i ?>][current_image]" value="<?= e($step['image']) ?>">
            <?php endif; ?>
            <div class="image-options">
              <?php // File inputs land in $_FILES, so they get their own flat name, step_image[i] (read by uploaded_file_at()) ?>
              <label for="step-image-<?= (int)$i ?>"><?= $step['image'] ? 'Replace with a new image:' : 'No image yet. Add one:' ?></label>
              <input type="file" id="step-image-<?= (int)$i ?>" name="step_image[<?= (int)$i ?>]" accept="image/jpeg, image/png, image/webp">
              <?php if ($step['image']): ?>
                <label class="checkbox"><input type="checkbox" name="steps[<?= (int)$i ?>][remove_image]" value="1"> Remove this image</label>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php // Hidden blank step for the Add step + button (no image block: a new step has no photo yet) ?>
    <template id="step-template">
      <div class="step-row">
        <h3>New Step</h3>
        <input type="text" name="steps[__INDEX__][title]" aria-label="Step Title" placeholder="Step Title">
        <textarea name="steps[__INDEX__][instructions]" rows="4" aria-label="Step Instructions" placeholder="Step Instructions"></textarea>
        <div class="image-field">
          <div class="image-options">
            <label for="step-image-__INDEX__">No image yet. Add one:</label>
            <input type="file" id="step-image-__INDEX__" name="step_image[__INDEX__]" accept="image/jpeg, image/png, image/webp">
          </div>
        </div>
      </div>
    </template>
    <button type="button" id="add-step">Add Step +</button>
  </fieldset>
  <button type="submit" name="action" value="save"><?= e($submit_label) ?></button>
</form>
</div>
