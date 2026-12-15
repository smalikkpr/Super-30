// Notes of Chapter 2 onward: open for every logged-in member (free account, no code).
// Page needs:  <div id="gate"></div>  and  <div id="memberPart" hidden> … </div>
(function () {
  var gate = document.getElementById("gate");
  var part = document.getElementById("memberPart");
  if (!gate || !part) return;
  var page = location.pathname.split("/").pop() || "";

  function goToHash() {
    if (location.hash.length < 2) return;
    var t = document.getElementById(location.hash.slice(1));
    if (t) t.scrollIntoView();
  }
  function open() {
    gate.innerHTML = "";
    part.hidden = false;
    goToHash();
  }
  function box(title, text, buttons) {
    gate.innerHTML = '<section class="gate-box"><h2>' + title + "</h2><p>" + text + "</p>" + buttons + "</section>";
    // links of the Contents list to hidden parts bring the reader here
    document.querySelectorAll('.toc a[href^="#"]').forEach(function (a) {
      var t = document.getElementById(a.getAttribute("href").slice(1));
      if (t && part.contains(t)) {
        a.addEventListener("click", function (e) {
          if (!part.hidden) return;
          e.preventDefault();
          gate.scrollIntoView({ behavior: "smooth", block: "center" });
        });
      }
    });
  }

  fetch("me.php", { credentials: "same-origin", cache: "no-store" })
    .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
    .then(function (d) {
      if (d.in) return open();
      box("🔒 Log in to read the full solution",
        "It is free. You only need an account. No access code is needed.",
        '<div class="test-links"><a class="big-btn" href="login.php?back=' + encodeURIComponent(page) + '">Log in</a>' +
        '<a class="big-btn" href="signup.php">Make a free account</a></div>');
    })
    .catch(function () {
      box("The page could not load", "Please check your internet and refresh the page.", "");
    });
})();
