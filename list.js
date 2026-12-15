// Learn-first lists: Idioms (2nd year) and Pair of Words (1st year).
// The first 3 groups are in the page data file. The rest comes from locked.php (class code needed).
// Page sets LIST = { u, type, cls, page, test, cat, free:[groups], total, groups }.
(function () {
  var box = document.getElementById("addList"), search = document.getElementById("addSearch"), count = document.getElementById("addCount");
  var pairs = LIST.type === "pairs", groups = LIST.free.slice(), lock = "";
  function esc(t) { return String(t).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;"); }
  function btn(href, label, ghost) { return '<a class="add-btn' + (ghost ? " ghost" : "") + '" href="' + href + '">' + label + "</a>"; }
  function lockBox(title, text, links) {
    return '<div class="add-lock" id="locked"><h3>🔒 ' + title + "</h3><p>" + text + '</p><div class="add-btns">' + links + "</div></div>";
  }
  function word(x) {
    return '<div class="add-w"><p class="add-h"><b>' + esc(x.w) + '</b> <span class="add-ur" lang="ur" dir="rtl">' + esc(x.ur) + '</span></p><p class="add-m">' +
      esc(x.m) + '</p><p class="add-s">' + esc(x.s) + '</p><p class="add-su" lang="ur" dir="rtl">' + esc(x.su) + "</p></div>";
  }
  function items(it) { return pairs ? it : [it]; }
  function text(it) { return items(it).map(function (x) { return x.w + " " + x.m + " " + x.ur; }).join(" ").toLowerCase().replace(/[’‘]/g, "'"); }
  function show() {
    var q = (search.value || "").trim().toLowerCase().replace(/[’‘]/g, "'"), out = "", n = 0, shown = 0;
    groups.forEach(function (g, i) {
      var part = "", first = n + 1;
      g.forEach(function (it) { n++; if (q && text(it).indexOf(q) === -1) return; shown++; part += '<div class="add-card"><span class="add-no">' + n + "</span>" + items(it).map(word).join("") + "</div>"; });
      if (!part) return;
      out += '<h2 class="grp" id="g' + (i + 1) + '">' + first + " – " + n + "</h2>" + part;
      if (!q) out += '<a class="add-btn take" href="' + LIST.test + "#" + LIST.cat + "-" + (i + 1) + '">📝 Take Test ' + (i + 1) + " (" + first + " – " + n + ") →</a>";
    });
    box.innerHTML = (out || '<p class="add-none">Nothing found' + (lock ? " in the open part." : ".") + "</p>") + lock;
    count.textContent = q ? shown + " found" : (lock ? n + " of " + LIST.total + " open" : LIST.total + (pairs ? " pairs" : " idioms"));
  }
  function go() { var h = /^#g\d+$/.test(location.hash) && document.getElementById(location.hash.slice(1)); if (h) h.scrollIntoView(); }
  search.addEventListener("input", show);
  show(); go();
  fetch("locked.php?u=" + LIST.u, { credentials: "same-origin", cache: "no-store" })
    .then(function (r) {
      if (r.ok) return r.json().then(function (d) { groups = LIST.free.concat(d.groups); lock = ""; show(); go(); });
      if (r.status === 401) lock = lockBox("The rest of the list is locked", "Log in and add your " + LIST.cls + " access code to open all " + LIST.total + ".", btn("login.php?back=" + encodeURIComponent(LIST.page), "Log in") + btn("signup.php", "Sign up", true));
      else if (r.status === 403) lock = lockBox("Access code needed", "You are logged in, but your account has no " + LIST.cls + " access code yet.", btn("account.php", "Add access code"));
      else lock = lockBox("Could not load the rest of the list", "Please refresh the page. If it still does not open, contact us.", "");
      show(); go();
    })
    .catch(function () { lock = lockBox("Could not load the rest of the list", "Please check your internet and refresh the page.", ""); show(); });
})();
