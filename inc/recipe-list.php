<?php
declare(strict_types=1);

// AI [A3, A4, A16] — Claude Opus 5.5, 2026-10-20 to 2026-11-29. Prompt (paraphrased): Share the recipe list between pages; later, make each whole card clickable with servings and category at the bottom.
// Written by Claude; I reviewed and tested it.
// Shared recipe grid. The page that requires this sets $recipes first.
// The whole card is one link, so a click anywhere on it opens the recipe.
// The footer (servings on the left, category tag on the right) is pushed to the bottom of the card by the CSS,
// so it lines up across a row even when the subtitles are different lengths.
?>
<ul class="recipe-grid">
  <?php foreach ($recipes as $recipe): ?>
    <li class="recipe-card">
      <a href="recipe.php?id=<?= (int) $recipe['id'] ?>">
        <?php if ($recipe['main_image'] !== null): ?>
          <img src="<?= e($recipe['main_image']) ?>" alt="">
        <?php endif; ?>
        <h2><?= e($recipe['title']) ?></h2>
        <p><?= e($recipe['subtitle'] ?? '') ?></p>
        <span class="card-footer">
          <span class="servings">Serves <?= (int) $recipe['servings'] ?></span>
          <span class="tag"><?= e($recipe['category']) ?></span>
        </span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>