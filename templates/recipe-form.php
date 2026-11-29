<?php
declare(strict_types=1);

// AI use: shared-form partial approach suggested by Claude (Anthropic), built and tested by me.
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
<?php if ($errors): ?>
  <ul class="error">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<form action="<?= e($form_action) ?>" method="post" enctype="multipart/form-data">
  <label for="title">Title:</label>
  <input type="text" id="title" name="title" value="<?= e($title) ?>" required>
  <label for="subtitle">Subtitle:</label>
  <input type="text" id="subtitle" name="subtitle" value="<?= e($subtitle ?? '') ?>">
  <label for="category">Category:</label>
  <?php // AI use: category dropdown with selected option drafted by Claude (Anthropic), reviewed and tested by me ?>
  <select id="category" name="category" required>
    <option value="">Choose a category</option>
    <?php foreach ($categories as $cat): ?>
      <option value="<?= (int)$cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label for="servings">Servings (1 to 12):</label>
  <input type="number" id="servings" name="servings" value="<?= (int)$servings ?>" min="1" max="12" required>
  <fieldset>
    <legend>Ingredients</legend>
    <div id="ingredient-rows">
      <?php foreach ($ingredient_rows as $i => $ingredient): ?>
        <div class="ingredient-row">
          <input type="text" name="ingredients[<?= (int)$i ?>][quantity]" value="<?= e($ingredient['quantity']) ?>" aria-label="Quantity" placeholder="Qty">
          <input type="text" name="ingredients[<?= (int)$i ?>][unit]" value="<?= e($ingredient['unit'] ?? '') ?>" aria-label="Unit" placeholder="Unit">
          <input type="text" name="ingredients[<?= (int)$i ?>][name]" value="<?= e($ingredient['name']) ?>" aria-label="Ingredient" placeholder="Ingredient">
        </div>
      <?php endforeach; ?>
    </div>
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
    <div id="step-rows">
      <?php foreach ($step_rows as $i => $step): ?>
        <div class="step-row">
          <h3>Step <?= (int)$i + 1 ?></h3>
          <input type="text" name="steps[<?= (int)$i ?>][title]" value="<?= e($step['title'] ?? '') ?>" aria-label="Step Title" placeholder="Step Title">
          <textarea name="steps[<?= (int)$i ?>][instructions]" rows="4" aria-label="Step Instructions" placeholder="Step Instructions"><?= e($step['instructions']) ?></textarea>
          <?php if ($step['image']): ?>
            <img src="<?= e($step['image']) ?>" alt="Step <?= (int)$i + 1 ?>" style="max-width: 200px;">
            <input type="hidden" name="steps[<?= (int)$i ?>][current_image]" value="<?= e($step['image']) ?>">
            <label><input type="checkbox" name="steps[<?= (int)$i ?>][remove_image]" value="1"> Remove image</label>
          <?php endif; ?>
          <input type="file" name="step_image[<?= (int)$i ?>]" accept="image/jpeg, image/png, image/webp" aria-label="Step Image">
        </div>
      <?php endforeach; ?>
    </div>
    <template id="step-template">
      <div class="step-row">
        <input type="text" name="steps[__INDEX__][title]" aria-label="Step Title" placeholder="Step Title">
        <textarea name="steps[__INDEX__][instructions]" rows="4" aria-label="Step Instructions" placeholder="Step Instructions"></textarea>
        <input type="file" name="step_image[__INDEX__]" accept="image/jpeg, image/png, image/webp" aria-label="Step Image">
      </div>
    </template>
    <button type="button" id="add-step">Add Step +</button>
  </fieldset>
  <label for="main_image">Main Recipe Image:</label>
  <input type="file" id="main_image" name="main_image" accept="image/jpeg, image/png, image/webp">
  <?php if ($current_image): ?>
    <img src="<?= e($current_image) ?>" alt="Current photo of <?= e($title) ?>" style="max-width: 200px;">
    <label for="remove_image"><input type="checkbox" id="remove_image" name="remove_image" value="1">Remove current image</label>
  <?php endif; ?>
  <button type="submit" name="action" value="save"><?= e($submit_label) ?></button>
</form>
