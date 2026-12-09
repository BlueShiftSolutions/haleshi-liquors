document.addEventListener("submit", (event) => {
  const message = event.target.dataset.confirm;
  if (message && !window.confirm(message)) {
    event.preventDefault();
    return;
  }

  const form = event.target;
  if (form.hasAttribute("data-single-submit")) {
    if (form.dataset.saving) {
      event.preventDefault();
      return;
    }
    form.dataset.saving = "true";
    const button = form.querySelector(".admin-panel-footer button");
    if (button) {
      button.disabled = true;
    }
  }
});

window.addEventListener("pageshow", () => {
  for (const form of document.querySelectorAll("[data-single-submit][data-saving]")) {
    delete form.dataset.saving;
    const button = form.querySelector(".admin-panel-footer button");
    if (button) {
      button.disabled = false;
    }
  }
});

document.addEventListener("change", (event) => {
  const field = event.target;
  if (field.checked && field.dataset.confirmChange && !window.confirm(field.dataset.confirmChange)) {
    field.checked = false;
  }
});

for (const section of document.querySelectorAll("[data-repeat]")) {
  const rows = section.querySelector("[data-rows]");
  const template = section.querySelector("template");
  const add = section.querySelector("[data-add]");
  add.addEventListener("click", () => {
    const row = template.content.cloneNode(true);
    const firstField = row.querySelector("input, select");
    const index = Number(rows.dataset.next);
    for (const field of row.querySelectorAll("[name]")) {
      field.name = field.name.replace("__INDEX__", index);
    }
    rows.dataset.next = String(index + 1);
    rows.append(row);
    firstField.focus();
  });

  rows.addEventListener("click", (event) => {
    const button = event.target.closest("[data-remove]");
    if (button && window.confirm(button.dataset.remove)) {
      button.closest("[data-row]").remove();
      add.focus();
    }
  });
}

for (const source of document.querySelectorAll("[data-slug-source]")) {
  const slug = source.form.querySelector("[data-slug-target]");
  let custom = Boolean(slug.value);
  slug.addEventListener("input", () => {
    custom = Boolean(slug.value);
  });
  source.addEventListener("input", () => {
    if (!custom) {
      slug.value = source.value.normalize("NFKD").toLowerCase().replace(/\p{Mark}/gu, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
    }
  });
}

for (const form of document.querySelectorAll("[data-slide-form]")) {
  const search = form.querySelector("[data-slide-search]");
  const select = form.querySelector("select");
  search.addEventListener("input", () => {
    const term = search.value.trim().toLocaleLowerCase();
    for (const option of select.options) {
      option.hidden = Boolean(option.value && !option.selected && !option.text.toLocaleLowerCase().includes(term));
    }
  });
  const input = form.querySelector("[data-slide-file]");
  const preview = form.querySelector("[data-slide-preview]");
  let objectUrl;
  input.addEventListener("change", () => {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    const file = input.files[0];
    preview.hidden = !file || !["image/jpeg", "image/png", "image/webp"].includes(file.type);
    if (preview.hidden) {
      preview.removeAttribute("src");
    } else {
      objectUrl = URL.createObjectURL(file);
      preview.src = objectUrl;
    }
  });
}

const deletion = document.querySelector("[data-product-delete]");
if (deletion) {
  const form = deletion.querySelector("[data-delete-form]");
  const input = form.elements.confirmation_name;
  const submit = form.querySelector("[data-confirm-delete]");
  let sending = false;
  document.querySelector("[data-open-product-delete]").addEventListener("click", () => {
    form.reset();
    submit.disabled = true;
    deletion.showModal();
  });
  deletion.querySelector("[data-cancel-delete]").addEventListener("click", () => deletion.close());
  deletion.addEventListener("cancel", (event) => { if (sending) event.preventDefault(); });
  input.addEventListener("input", () => { submit.disabled = sending || input.value !== form.dataset.productName; });
  form.addEventListener("submit", (event) => {
    if (sending || input.value !== form.dataset.productName) {
      event.preventDefault();
      return;
    }
    sending = true;
    submit.disabled = true;
    deletion.querySelector("[data-cancel-delete]").disabled = true;
  });
}

const homepageEditor = document.querySelector("[data-homepage-editor]");
const homepagePreview = document.querySelector("[data-homepage-preview]");
if (homepageEditor && homepagePreview) {
  homepageEditor.addEventListener("input", ({ target }) => {
    const preview = homepagePreview.querySelector(`[data-copy="${target.name}"]`);
    if (!preview) return;
    if (preview instanceof HTMLInputElement) preview.placeholder = target.value;
    else preview.textContent = target.value;
  });
}
