(() => {
  "use strict";
  for (const map of document.querySelectorAll("[data-taxonomy-map]")) {
    const opener = map.querySelector("[data-taxonomy-map-open]");
    const dialog = map.querySelector("dialog");
    if (!opener || !dialog || typeof dialog.showModal !== "function") continue;
    opener.addEventListener("click", (event) => { event.preventDefault(); if (!dialog.open) dialog.showModal(); });
    dialog.addEventListener("click", (event) => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener("close", () => opener.focus());
  }
})();
