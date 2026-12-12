// Locked translation sets (4–65).
// The set's data comes from the server (locked.php) only for a logged-in
// student who has a 2nd-year access code. Otherwise a message is shown.
function s30open(n, run) {
  var cards = document.getElementById("cards");
  var para = document.getElementById("para");
  var here = "translation/translation-set-" + n + ".html";

  function box(title, text, links) {
    para.textContent = "🔒";
    cards.innerHTML =
      '<div style="background:var(--paper);border:2px solid var(--red);border-radius:12px;padding:22px;text-align:center;max-width:620px;margin:0 auto">' +
      '<h3 style="margin:0 0 8px;font-size:22px">' + title + "</h3>" +
      '<p style="margin:0 0 16px;color:var(--soft)">' + text + "</p>" +
      '<div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">' + links + "</div></div>";
  }
  function btn(href, label, ghost) {
    return '<a href="' + href + '" style="display:inline-flex;align-items:center;min-height:44px;padding:0 18px;border-radius:8px;border:2px solid var(--blue);font-weight:600;text-decoration:none;' +
      (ghost ? "color:var(--blue)" : "background:var(--blue);color:var(--paper)") + '">' + label + "</a>";
  }
  var list = btn("translation-sets.html", "All sets", true);

  document.title = "Translation Set " + n;
  cards.innerHTML = '<p style="text-align:center;color:var(--soft)">Loading Set ' + n + "…</p>";

  fetch("../locked.php?u=c12-translation&n=" + n, { credentials: "same-origin", cache: "no-store" })
    .then(function (r) {
      if (r.ok) return r.json().then(run);
      if (r.status === 401) {
        box("Set " + n + " is locked",
          "Sets 1–3 are free. To open Sets 4–65, please log in and add your 2nd-year access code.",
          btn("../login.php?back=" + encodeURIComponent(here), "Log in") + btn("../signup.php", "Sign up", true) + list);
      } else if (r.status === 403) {
        box("Access code needed",
          "You are logged in, but your account has no 2nd-year access code yet.",
          btn("../account.php", "Add access code") + list);
      } else {
        box("Could not load this set", "Please refresh the page. If it still does not open, contact us.", list);
      }
    })
    .catch(function () {
      box("Could not load this set", "Please check your internet and refresh the page.", list);
    });
}
