// Open and close the menu on mobile phones.
// This file is used by every page.
const menuBtn = document.getElementById("menuBtn");
const menu = document.getElementById("menu");

menuBtn.addEventListener("click", function () {
  menu.classList.toggle("open");
});

menu.querySelectorAll("a").forEach(function (link) {
  link.addEventListener("click", function () {
    menu.classList.remove("open");
  });
});

// Login ho to menu mein "Login" ki jagah "My Account"
fetch("me.php", { credentials: "same-origin", cache: "no-store" })
  .then(function (r) { return r.json(); })
  .then(function (d) {
    if (!d.in) return;
    menu.querySelectorAll('a[href="login.php"]').forEach(function (a) {
      a.href = "account.php";
      a.textContent = "My Account";
    });
  })
  .catch(function () { /* no server: keep "Login" */ });