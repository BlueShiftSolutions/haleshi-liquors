const reduced = matchMedia("(prefers-reduced-motion: reduce)");

const panels = document.querySelectorAll("[data-side-slideshow]");

if (panels.length) {
  const main = panels[0].parentElement;
  let frame = null;
  let opacity = 1;

  function setOpacity(value) {
    if (value === opacity) return;
    main.style.setProperty("--side-slideshow-opacity", value);
    main.classList.toggle("side-slides-transparent", value === 0);
    opacity = value;
  }

  function updateFade() {
    frame = null;
    const scroll = Math.max(0, window.scrollY);
    // Use the document scroll distance to the end of main, before the footer enters view.
    const mainBottom = main.getBoundingClientRect().bottom + window.scrollY;
    const distance = mainBottom - window.innerHeight;
    setOpacity(distance > 0 ? 1 - Math.min(scroll / distance, 1) : 1);
  }

  function requestFade() {
    if (frame === null) frame = requestAnimationFrame(updateFade);
  }

  function syncFade() {
    if (!reduced.matches && panels[0].getClientRects().length) {
      window.addEventListener("scroll", requestFade, { passive: true });
      if (frame !== null) cancelAnimationFrame(frame);
      updateFade();
    } else {
      window.removeEventListener("scroll", requestFade);
      if (frame !== null) cancelAnimationFrame(frame);
      frame = null;
      setOpacity(1);
    }
  }

  const fadeLayout = new ResizeObserver(syncFade);
  fadeLayout.observe(main);
  fadeLayout.observe(panels[0]);
  window.addEventListener("resize", syncFade);
  window.addEventListener("pageshow", syncFade);
  reduced.addEventListener("change", syncFade);
  syncFade();
}

for (const panel of panels) {
  const first = panel.querySelector(".slide-visible");
  const firstPhoto = first.querySelector("img");
  const slides = [
    { photo: first.querySelector("source").srcset, product: first.href, label: first.getAttribute("aria-label") },
    ...Array.from(panel.querySelectorAll("template"), (item) => item.dataset),
  ];
  const control = panel.querySelector("[data-slideshow-control]");
  let current = first;
  let index = 0;
  let paused = false;
  let hovered = false;
  let timer;
  let pending = false;
  let outgoing = null;

  function isVisible() {
    return panel.getClientRects().length > 0;
  }

  function schedule() {
    clearTimeout(timer);
    const ready = current !== first || firstPhoto.complete;
    if (isVisible() && ready && control && !reduced.matches && !paused && !hovered &&
        !panel.contains(document.activeElement) && !document.hidden && !pending) {
      timer = setTimeout(() => show((index + 1) % slides.length), 5000);
    }
  }

  function show(next, manual = false) {
    if (!isVisible() || pending) return;
    pending = true;
    const slide = slides[next];
    const photo = new Image(160, 400);
    photo.alt = "";
    photo.decoding = "async";
    photo.fetchPriority = "low";
    photo.src = slide.photo;
    photo.decode().then(() => {
      if (!isVisible() || (!manual && (reduced.matches || paused || hovered ||
          panel.contains(document.activeElement) || document.hidden))) return;
      const link = document.createElement("a");
      link.href = slide.product;
      link.setAttribute("aria-label", slide.label);
      link.append(photo);
      panel.prepend(link);
      if (outgoing) outgoing.remove();
      outgoing = current;
      const old = outgoing;
      old.tabIndex = -1;
      old.setAttribute("aria-hidden", "true");
      old.classList.remove("slide-visible");
      setTimeout(() => old.remove(), 320);
      current = link;
      index = next;
      requestAnimationFrame(() => link.classList.add("slide-visible"));
    }).catch(() => {
      index = next;
    }).finally(() => {
      pending = false;
      schedule();
    });
  }

  function sync() {
    if (control) {
      control.textContent = reduced.matches ? "Next photo" : paused ? "Resume slideshow" : "Pause slideshow";
    }
    schedule();
  }

  function recoverFirstPhoto() {
    if (current === first && control && firstPhoto.currentSrc && !firstPhoto.naturalWidth) {
      show(1, true);
    }
  }

  firstPhoto.addEventListener("load", schedule);
  firstPhoto.addEventListener("error", recoverFirstPhoto);
  if (firstPhoto.complete) recoverFirstPhoto();
  panel.addEventListener("pointerenter", () => { hovered = true; schedule(); });
  panel.addEventListener("pointerleave", () => { hovered = false; schedule(); });
  panel.addEventListener("focusin", schedule);
  panel.addEventListener("focusout", () => setTimeout(schedule, 0));
  document.addEventListener("visibilitychange", schedule);
  new ResizeObserver(sync).observe(panel);
  reduced.addEventListener("change", sync);
  control?.addEventListener("click", () => {
    if (reduced.matches) show((index + 1) % slides.length, true);
    else paused = !paused;
    sync();
  });
  sync();
}
