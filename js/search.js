// AI [A19] — Claude Opus 5.5, 2026-12-01. Prompt (paraphrased): Walk me through filtering the search by category, one step at a time.
// Guided: I wrote this file from Claude's general example; Claude wrote the first comment line below.
// When the category dropdown changes, rerun the search right away (the Search button still works without JavaScript).
const categorySelect = document.querySelector("#category-select");
const searchInput = document.querySelector("#search-input");
categorySelect.addEventListener("change", () => {
  if (searchInput.value.trim() === "" && categorySelect.value === "0") {
    return;
  }
  categorySelect.form.submit();
});
