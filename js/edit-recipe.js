// AI [A9] — Claude Opus 5.5, 2026-11-27. Prompt (paraphrased): Could the form have JavaScript Add + buttons for more rows?
// Guided: Claude explained the <template> + __INDEX__ pattern with a generic example; I wrote setupAddButton().
// Lets the recipe form grow: each "Add" button adds a blank row (an ingredient or a step).
// setupAddButton() wires one button to one list. Each list has a hidden <template> holding one
// blank row whose input names use the placeholder __INDEX__. Each click copies the template,
// swaps __INDEX__ for the next unused row number (so every row gets unique names), and appends it.
// The server skips blank rows, so added rows that are left empty are harmless.

function setupAddButton(containerSelector, templateSelector, buttonSelector) {
  const rows = document.querySelector(containerSelector);
  const template = document.querySelector(templateSelector);
  let next = rows.children.length;

  document.querySelector(buttonSelector).addEventListener("click", () => {
    rows.insertAdjacentHTML(
      "beforeend",
      template.innerHTML.replaceAll("__INDEX__", next),
    );
    next++;
  });
}

setupAddButton("#ingredient-rows", "#ingredient-template", "#add-ingredient");
setupAddButton("#step-rows", "#step-template", "#add-step");

// AI [A16] — Claude Opus 5.5, 2026-11-29. Prompt (paraphrased): Make the step text boxes tall enough to show all their text.
// Written by Claude.
// Grows each step's instructions box to fit all of its text when the page loads, so long steps
// aren't cut off behind a scrollbar. scrollHeight is the full height of the text; the 4 extra
// pixels cover the 2px top and bottom borders. Boxes never shrink below their rows="4" height.
function fitTextarea(textarea) {
  if (textarea.scrollHeight > textarea.clientHeight) {
    textarea.style.height = textarea.scrollHeight + 4 + "px";
  }
}

// Runs after the web fonts finish loading: the site font wraps text differently from the
// fallback font, so measuring any earlier could leave a box one or two lines short.
document.fonts.ready.then(() => {
  document.querySelectorAll(".recipe-form textarea").forEach(fitTextarea);
});
