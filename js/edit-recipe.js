// AI use: "Add +" row pattern suggested by Claude (Anthropic), built and tested by me.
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
