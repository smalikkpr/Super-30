// "Practise Again" button for the translation sets (1–65).
// It appears when the student has written something in the set.
// It clears only this set's saved answers in this browser and reloads the page.
// The "set complete" record in My Account stays safe on the server.
(function () {
  var m = location.pathname.match(/translation-set-(\d+)/);
  var prog = document.querySelector(".prog");
  var cards = document.getElementById("cards");
  if (!m || !prog || !cards) return;
  var prefix = "s30tr" + m[1] + "-";

  function boxes() { return Array.prototype.slice.call(cards.querySelectorAll("textarea")); }

  var b = document.createElement("button");
  b.type = "button";
  b.className = "ghost";
  b.textContent = "🔄 Practise Again";
  b.style.display = "none";
  prog.appendChild(b);

  function update() {
    var used = boxes().some(function (t) { return t.value.trim() !== ""; });
    b.style.display = used ? "" : "none";
  }

  b.addEventListener("click", function () {
    if (!confirm("Start this set again? Your written answers in this set will be cleared.")) return;
    try {
      Object.keys(localStorage).forEach(function (k) {
        if (k.indexOf(prefix) === 0) localStorage.removeItem(k);
      });
    } catch (e) {}
    boxes().forEach(function (t) { t.value = ""; });
    location.replace(location.pathname + location.search);
  });

  cards.addEventListener("input", update);
  new MutationObserver(update).observe(cards, { childList: true });
  update();
})();
