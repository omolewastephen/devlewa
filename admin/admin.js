/* devlewa admin: repeating groups, previews, unsaved-change guard, confirmations. */
(() => {
  const form = document.querySelector("[data-dirty-guard]");
  let dirty = false;
  const markDirty = () => { if (!dirty) { dirty = true; document.body.classList.add("dirty"); } };
  if (form) {
    form.addEventListener("input", markDirty);
    form.addEventListener("change", markDirty);
    form.addEventListener("submit", () => { dirty = false; });
    addEventListener("beforeunload", (e) => { if (dirty) { e.preventDefault(); e.returnValue = ""; } });
  }

  // Number the items in a list and keep the add button honest about the limit
  const renumber = (ol) => {
    [...ol.children].forEach((li, i) => { const n = li.querySelector(":scope > details > summary .no"); if (n) n.textContent = i + 1; });
    const add = ol.parentElement.querySelector(":scope > [data-add]");
    if (add && add.dataset.max) add.disabled = ol.children.length >= +add.dataset.max;
  };
  document.querySelectorAll("ol.items").forEach(renumber);

  let uid = Date.now();
  document.addEventListener("click", (e) => {
    const add = e.target.closest("[data-add]");
    if (add) {
      const box = add.closest("fieldset.list");
      const ol = box.querySelector(":scope > ol.items");
      const tpl = box.querySelector(":scope > template");
      const ph = ol.dataset.ph;
      const wrap = document.createElement("div");
      wrap.innerHTML = tpl.innerHTML.split(ph).join(String(uid++));
      const li = wrap.firstElementChild;
      ol.append(li);
      renumber(ol);
      markDirty();
      li.querySelector("input, textarea, select")?.focus();
      return;
    }
    const rm = e.target.closest("[data-remove]");
    if (rm) {
      e.preventDefault();
      const li = rm.closest("li.item"), ol = li.parentElement;
      li.remove(); renumber(ol); markDirty();
      return;
    }
    const mv = e.target.closest("[data-move]");
    if (mv) {
      e.preventDefault();
      const li = mv.closest("li.item"), ol = li.parentElement;
      if (+mv.dataset.move < 0 && li.previousElementSibling) ol.insertBefore(li, li.previousElementSibling);
      if (+mv.dataset.move > 0 && li.nextElementSibling) ol.insertBefore(li.nextElementSibling, li);
      renumber(ol); markDirty(); mv.focus();
    }
  });

  // Live previews: image thumbnails, icons, colour swatches, item titles
  document.addEventListener("change", (e) => {
    const t = e.target;
    if (t.matches("[data-thumb]")) t.closest(".img-pick").querySelector(".thumb").src = "../" + t.value;
    if (t.matches("[data-icon]")) t.parentElement.querySelector("use").setAttribute("href", "#i-" + t.value);
    if (t.matches("[data-swatch]")) t.parentElement.querySelector(".swatch").dataset.k = t.value;
  });
  document.addEventListener("input", (e) => {
    const body = e.target.closest(".item-body");
    if (!body || e.target !== body.querySelector(":scope > .fld input, :scope > .fld textarea")) return;
    const s = body.parentElement.querySelector(":scope > summary .sum-t");
    if (s) s.textContent = e.target.value.replace(/[*]/g, "").slice(0, 70) || "New item";
  });

  // Ask before destructive actions
  document.querySelectorAll("form[data-confirm]").forEach((f) =>
    f.addEventListener("submit", (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
})();
