// AI use: "Add +" row pattern suggested by Claude (Anthropic), built and tested by me.
// Adds a blank ingredient row each time the Add + button is clicked.
// The hidden <template> holds one row whose input names use the placeholder __INDEX__;
// each click copies it, swaps __INDEX__ for the next unused row number, and appends it.
// The server skips blank rows, so unused added rows are harmless.

const rows = document.querySelector("#ingredient-rows"); // the container
const template = document.querySelector("#ingredient-template"); // the hidden row
let next = rows.children.length; // rows PHP already printed, so the next index

document.querySelector("#add-ingredient").addEventListener("click", () => {
  const html = template.innerHTML.replaceAll("__INDEX__", next);
  rows.insertAdjacentHTML("beforeend", html); // add the new row at the end
  next++;
});
