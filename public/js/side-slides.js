const desktop = matchMedia("(min-width: 1536px)");
const reduced = matchMedia("(prefers-reduced-motion: reduce)");

for (const panel of document.querySelectorAll("[data-side-slideshow]")) {
  const slides = [...panel.querySelectorAll("template")].map((item) => item.dataset);
  const control = panel.querySelector("[data-slideshow-control]");
  let current = null;
  let index = 0;
  let paused = false;
  let hovered = false;
  let timer;
  let pending = false;
  let outgoing = null;
  let initialAttempts = 0;

  function schedule() {
    clearTimeout(timer);
    if (desktop.matches && (current || initialAttempts < slides.length) && control && !reduced.matches && !paused && !hovered &&
        !panel.contains(document.activeElement) && !document.hidden && !pending) {
      timer = setTimeout(() => show((index + 1) % slides.length), 5000);
    }
  }

  function show(next, manual = false) {
    if (!desktop.matches || pending) return;
    pending = true;
    const slide = slides[next];
    const photo = new Image(160, 400);
    photo.alt = "";
    photo.decoding = "async";
    photo.fetchPriority = "low";
    photo.src = slide.photo;
    photo.decode().then(() => {
      if (!desktop.matches || (!manual && current && (reduced.matches || paused || hovered ||
          panel.contains(document.activeElement) || document.hidden))) return;
      const link = document.createElement("a");
      link.href = slide.product;
      link.setAttribute("aria-label", slide.label);
      link.append(photo);
      panel.prepend(link);
      if (outgoing) outgoing.remove();
      if (current) {
        outgoing = current;
        const old = outgoing;
        old.tabIndex = -1;
        old.setAttribute("aria-hidden", "true");
        old.classList.remove("slide-visible");
        setTimeout(() => old.remove(), 320);
      }
      current = link;
      index = next;
      requestAnimationFrame(() => link.classList.add("slide-visible"));
    }).catch(() => {
      index = next;
      if (!current) initialAttempts++;
    }).finally(() => {
      pending = false;
      schedule();
    });
  }

  function sync() {
    if (control) {
      control.textContent = reduced.matches ? "Next photo" : paused ? "Resume slideshow" : "Pause slideshow";
    }
    if (desktop.matches && !current) show(index);
    schedule();
  }

  panel.addEventListener("pointerenter", () => { hovered = true; schedule(); });
  panel.addEventListener("pointerleave", () => { hovered = false; schedule(); });
  panel.addEventListener("focusin", schedule);
  panel.addEventListener("focusout", () => setTimeout(schedule, 0));
  document.addEventListener("visibilitychange", schedule);
  desktop.addEventListener("change", sync);
  reduced.addEventListener("change", sync);
  control?.addEventListener("click", () => {
    if (reduced.matches) show((index + 1) % slides.length, true);
    else paused = !paused;
    sync();
  });
  sync();
}
