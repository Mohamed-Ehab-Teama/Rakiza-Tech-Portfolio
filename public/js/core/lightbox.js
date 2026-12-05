/* ==========================================================================
   lightbox.js — shows gallery images large, on top of the page.

   Links marked  <a href="big.jpg" data-lightbox="group" data-caption="…">
   open in a <dialog> instead of a new page. Links with the same group name
   form a set: ← / → (or the buttons, or a swipe) go to the previous / next
   one; Esc, the × button or a click on the dark backdrop closes it.
   Without JavaScript the links simply open the image.

   Contract: ES module exporting initLightbox(); called once by main.js.
   ========================================================================== */

import { t } from "./utils.js";

export function initLightbox() {
  const links = Array.from(document.querySelectorAll("a[data-lightbox]"));
  if (!links.length || typeof HTMLDialogElement === "undefined") return;

  const dialog = document.createElement("dialog");
  dialog.className = "lightbox";
  dialog.setAttribute("aria-label", t("Image viewer"));
  dialog.innerHTML =
    '<figure class="lightbox__figure">' +
    '  <img class="lightbox__img" alt="" />' +
    '  <figcaption class="lightbox__caption mono"></figcaption>' +
    "</figure>" +
    '<p class="lightbox__count mono" aria-live="polite"></p>' +
    '<button type="button" class="lightbox__btn lightbox__close" aria-label="' + t("Close") + '">&times;</button>' +
    '<button type="button" class="lightbox__btn lightbox__prev" aria-label="' + t("Previous image") + '">&larr;</button>' +
    '<button type="button" class="lightbox__btn lightbox__next" aria-label="' + t("Next image") + '">&rarr;</button>';
  document.body.appendChild(dialog);

  const img = dialog.querySelector(".lightbox__img");
  const caption = dialog.querySelector(".lightbox__caption");
  const count = dialog.querySelector(".lightbox__count");
  const prevBtn = dialog.querySelector(".lightbox__prev");
  const nextBtn = dialog.querySelector(".lightbox__next");

  let set = [];
  let index = 0;

  function show(i) {
    index = (i + set.length) % set.length;
    const link = set[index];
    const text = link.getAttribute("data-caption") || "";
    img.src = link.href;
    img.alt = text || (link.querySelector("img") && link.querySelector("img").alt) || "";
    caption.textContent = text;
    caption.hidden = !text;
    count.textContent = set.length > 1 ? `${index + 1} / ${set.length}` : "";
    prevBtn.hidden = nextBtn.hidden = set.length < 2;
  }

  function open(link) {
    const group = link.getAttribute("data-lightbox");
    set = links.filter((l) => l.getAttribute("data-lightbox") === group);
    show(set.indexOf(link));
    dialog.showModal();
    if (window.app && window.app.stopScroll) window.app.stopScroll();
  }

  dialog.addEventListener("close", () => {
    img.removeAttribute("src");
    if (window.app && window.app.startScroll) window.app.startScroll();
    // Back to the image that was opened (keyboard users keep their place).
    if (set[index]) set[index].focus();
  });

  links.forEach((link) =>
    link.addEventListener("click", (e) => {
      if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return; // new tab etc.
      e.preventDefault();
      open(link);
    })
  );

  dialog.querySelector(".lightbox__close").addEventListener("click", () => dialog.close());
  prevBtn.addEventListener("click", () => show(index - 1));
  nextBtn.addEventListener("click", () => show(index + 1));

  // A click on the backdrop (the dialog itself, not its content) closes it.
  dialog.addEventListener("click", (e) => { if (e.target === dialog) dialog.close(); });

  dialog.addEventListener("keydown", (e) => {
    if (set.length < 2) return;
    if (e.key === "ArrowLeft") { e.preventDefault(); show(index - 1); }
    if (e.key === "ArrowRight") { e.preventDefault(); show(index + 1); }
  });

  // Swipe left / right on touch screens.
  let startX = null;
  dialog.addEventListener("touchstart", (e) => { startX = e.touches[0].clientX; }, { passive: true });
  dialog.addEventListener("touchend", (e) => {
    if (startX === null || set.length < 2) return;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
    startX = null;
  });
}
