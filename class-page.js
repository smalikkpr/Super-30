// Class page actions: open/close Paper A and Paper B (and the two parts inside Paper A), and the "coming soon" message.
document.querySelectorAll(".paper, .sub-btn").forEach(function (btn) {
  btn.addEventListener("click", function () {
    const panel = document.getElementById(btn.getAttribute("aria-controls"));
    const open = panel.classList.toggle("open");
    btn.setAttribute("aria-expanded", open);
  });
});
const soonMsg = document.getElementById("soonMsg");
document.querySelectorAll(".soon-btn").forEach(function (btn) {
  btn.addEventListener("click", function () {
    const name = btn.getAttribute("data-name") || "This";
    soonMsg.textContent = btn.hasAttribute("data-alp")
      ? "This chapter is excluded in the ALP (Smart Syllabus) 2026-27. No question will come from it in the board exam."
      : name + " — being prepared. It will be available here soon. Stay connected. Thank you.";
    soonMsg.classList.remove("hidden");
    clearTimeout(window._soonT);
    window._soonT = setTimeout(function () { soonMsg.classList.add("hidden"); }, 3500);
  });
});
