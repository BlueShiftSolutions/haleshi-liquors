const list = document.querySelector("[data-about-sections]");
const template = document.querySelector("[data-about-section-template]");
const add = document.querySelector("[data-about-add]");
let nextIndex = list.children.length;

function refreshSections() {
  const count = list.children.length;
  add.disabled = count >= 16;
  Array.from(list.children).forEach((row, index) => {
    row.querySelector("[data-about-section-title]").textContent = `Section ${index + 1}`;
    row.querySelector('[data-about-action="up"]').disabled = index === 0;
    row.querySelector('[data-about-action="down"]').disabled = index === count - 1;
  });
}

add.addEventListener("click", () => {
  if (add.disabled) return;
  const fragment = template.content.cloneNode(true);
  for (const field of fragment.querySelectorAll("[name]")) {
    field.name = field.name.replace("__index__", nextIndex);
  }
  nextIndex++;
  list.append(fragment);
  refreshSections();
  list.lastElementChild.querySelector('input[name$="[title]"]').focus();
});

list.addEventListener("click", (event) => {
  const button = event.target.closest("[data-about-action]");
  if (!button) return;
  const row = button.closest("[data-about-section]");
  if (button.dataset.aboutAction === "remove") {
    row.remove();
    add.focus();
  } else {
    if (button.dataset.aboutAction === "up") row.previousElementSibling?.before(row);
    else row.nextElementSibling?.after(row);
  }
  refreshSections();
  if (button.isConnected) {
    const focus = button.disabled
      ? row.querySelector("[data-about-action]:not([disabled])")
      : button;
    focus.focus();
  }
});

refreshSections();
