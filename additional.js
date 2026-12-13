// Additional Idioms / Pair of Words (locked lists, no tests).
// The list comes from the server (locked.php) only for a logged-in student
// with an access code of that class. Page sets ADD = { u, type, cls, page, back }.
(function () {
  var box = document.getElementById("addList");
  var search = document.getElementById("addSearch");
  var count = document.getElementById("addCount");
  var data = [];

  function esc(t) {
    return String(t).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
  }
  function lockBox(title, text, links) {
    search.parentNode.classList.add("hidden");
    box.innerHTML = '<div class="add-lock"><h3>🔒 ' + title + "</h3><p>" + text + '</p><div class="add-btns">' + links + "</div></div>";
  }
  function btn(href, label, ghost) {
    return '<a class="add-btn' + (ghost ? " ghost" : "") + '" href="' + href + '">' + label + "</a>";
  }

  function word(x) {
    return '<div class="add-w"><p class="add-h"><b>' + esc(x.w) + '</b> <span class="add-ur" lang="ur" dir="rtl">' + esc(x.ur) + "</span></p>" +
      '<p class="add-m">' + esc(x.m) + "</p>" +
      '<p class="add-s">' + esc(x.s) + "</p>" +
      '<p class="add-su" lang="ur" dir="rtl">' + esc(x.su) + "</p></div>";
  }
  function card(item, n) {
    var inner = ADD.type === "pairs" ? item.map(word).join("") : word(item);
    return '<div class="add-card"><span class="add-no">' + n + "</span>" + inner + "</div>";
  }
  function text(item) {
    var list = ADD.type === "pairs" ? item : [item];
    return list.map(function (x) { return x.w + " " + x.m + " " + x.ur; }).join(" ").toLowerCase();
  }
  function show() {
    var q = (search.value || "").trim().toLowerCase();
    var html = "", shown = 0;
    data.forEach(function (item, i) {
      if (q && text(item).indexOf(q) === -1) return;
      shown++;
      html += card(item, i + 1);
    });
    box.innerHTML = html || '<p class="add-none">Nothing found.</p>';
    count.textContent = q ? shown + " of " + data.length : data.length + (ADD.type === "pairs" ? " sets" : " idioms");
  }

  box.innerHTML = '<p class="add-none">Loading…</p>';
  fetch("locked.php?u=" + ADD.u, { credentials: "same-origin", cache: "no-store" })
    .then(function (r) {
      if (r.ok) return r.json().then(function (d) { data = d; show(); search.addEventListener("input", show); });
      var what = ADD.type === "pairs" ? "Additional Pair of Words" : "Additional Idioms";
      if (r.status === 401) {
        lockBox(what + " is locked", "Please log in and add your " + ADD.cls + " access code to open this list.",
          btn("login.php?back=" + encodeURIComponent(ADD.page), "Log in") + btn("signup.php", "Sign up", true) + btn(ADD.back, "Back", true));
      } else if (r.status === 403) {
        lockBox("Access code needed", "You are logged in, but your account has no " + ADD.cls + " access code yet.",
          btn("account.php", "Add access code") + btn(ADD.back, "Back", true));
      } else {
        lockBox("Could not load the list", "Please refresh the page. If it still does not open, contact us.", btn(ADD.back, "Back", true));
      }
    })
    .catch(function () {
      lockBox("Could not load the list", "Please check your internet and refresh the page.", btn(ADD.back, "Back", true));
    });
})();
