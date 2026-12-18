// Lesson tools: "How to use this lesson" box, Save (bookmark) and Like.
// Page needs: <nav class="toc" id="top"> and <section id="comments" data-page="c11-u1">.
// Add after feedback.js:  <script src="lesson.js?v=1"></script>
(function () {
  const box = document.getElementById("comments");
  const toc = document.getElementById("top");
  if (!box || !toc) return;
  const page = box.dataset.page;
  const base = box.dataset.base || "";
  let st = { in: false, saved: false, liked: false, likes: null };

  const css = document.createElement("style");
  css.textContent =
    ".ls-help{margin:18px 0;border:2px solid #d9a441;border-radius:14px;background:#fdf3dc;color:#412402}" +
    ".ls-help summary{cursor:pointer;padding:12px 16px;font-weight:700;font-size:18px;list-style:none}" +
    ".ls-help summary::-webkit-details-marker{display:none}" +
    ".ls-help summary .ls-arrow{float:right;font-size:14px;color:#854f0b}" +
    ".ls-help[open] summary .ls-arrow{transform:rotate(180deg)}" +
    ".ls-help ol{margin:0;padding:0 16px 12px;list-style:none}" +
    ".ls-help li{padding:8px 0;border-top:1px solid #f0d49a;font-size:16px;line-height:1.5}" +
    ".ls-help li b{color:#633806}" +
    ".ls-ur{display:block;direction:rtl;text-align:right;font-family:'Noto Nastaliq Urdu',serif;font-size:15px;line-height:2.1;color:#633806;font-weight:400}" +
    ".ls-help .ls-last{font-size:14px;color:#633806}" +
    ".ls-bar{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}" +
    ".ls-bar button,.ls-bar a{flex:1;min-width:90px;min-height:44px;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;border:2px solid #d9a441;border-radius:10px;background:#d9a441;color:#0f2b22;font:inherit;font-size:16px;font-weight:700;text-decoration:none;cursor:pointer;box-sizing:border-box}" +
    ".ls-bar .on{background:#fff;border-color:#fff;color:#0f4d3a}" +
    ".ls-end{margin:28px 0 0;padding:16px 18px;border:2px solid #d9a441;border-radius:14px;background:#fdf3dc;text-align:center}" +
    ".ls-end h2{margin:0;font-size:20px;color:#0f4d3a;border:0}" +
    ".ls-end .ls-ur{text-align:center}" +
    ".ls-end .ls-bar button{background:#0f4d3a;border-color:#0f4d3a;color:#fff}" +
    ".ls-end .ls-bar .on{background:#e6f4ea;border-color:#0f4d3a;color:#0f4d3a}" +
    ".ls-msg{margin:10px 0 0;font-size:15px;color:#0f4d3a;min-height:1em}" +
    ".toc .ls-msg{color:#fff}" +
    ".ls-msg a{color:inherit;font-weight:700;text-decoration:underline}";
  document.head.appendChild(css);

  // 1. "How to use this lesson" (folded)
  const rows = [
    ["Contents:", "Tap any heading to go straight to that part.", "فہرست میں کسی عنوان کو دبائیں، وہ حصہ کھل جائے گا۔"],
    ["Read:", "Read the English sentence first. Then check the Urdu.", "پہلے انگریزی جملہ پڑھیں، پھر اردو ترجمہ دیکھیں۔"],
    ["Vocabulary:", "Open “📖 Vocabulary” under each paragraph.", "ہر پیراگراف کے نیچے “📖 Vocabulary” کھول کر الفاظ کے معانی دیکھیں۔"],
    ["Exercises:", "Try the answer yourself first. Then tap “Show answer”.", "پہلے خود جواب سوچیں، پھر “Show answer” دبائیں۔"],
    ["Online Tests:", "Take the tests after reading the lesson.", "سبق پڑھنے کے بعد آن لائن ٹیسٹ دیں۔"],
    ["🔖 Save:", "Save this lesson to read it again later.", "یہ سبق محفوظ کر لیں تاکہ بعد میں دوبارہ دیکھ سکیں۔"],
    ["👍 Like and 💬 Comment:", "Like the lesson if it helped you. Found a mistake? Tell us in a comment.", "سبق پسند آئے تو لائک کریں۔ غلطی نظر آئے تو کمنٹ میں بتائیں۔"]
  ];
  const help = document.createElement("details");
  help.className = "ls-help";
  help.innerHTML =
    '<summary>📖 How to use this lesson <span class="ls-arrow">▼</span>' +
    '<span class="ls-ur">اس سبق سے فائدہ کیسے اٹھائیں</span></summary><ol>' +
    rows.map(function (r, i) {
      return "<li>" + (i + 1) + ". <b>" + r[0] + "</b> " + r[1] + '<span class="ls-ur">' + r[2] + "</span></li>";
    }).join("") +
    '<li class="ls-last"><i>Log in (free) to save, like, comment and keep your test scores.</i>' +
    '<span class="ls-ur">محفوظ کرنے، لائک، کمنٹ اور ٹیسٹ کے نمبر سنبھالنے کے لیے (مفت) لاگ اِن کریں۔</span></li></ol>';
  toc.parentNode.insertBefore(help, toc);

  // 2. Buttons at the end of Contents
  const top = document.createElement("div");
  top.innerHTML =
    '<div class="ls-bar">' +
    '<button type="button" data-act="save">🔖 Save</button>' +
    '<a href="#ls-end">👍 Like</a>' +
    '<a href="#comments">💬 Comment</a></div><p class="ls-msg"></p>';
  toc.appendChild(top);

  // 3. Box at the end of the lesson, just before the comments
  const end = document.createElement("div");
  end.className = "ls-end";
  end.id = "ls-end";
  end.innerHTML =
    "<h2>Did this lesson help you?</h2>" +
    '<span class="ls-ur">کیا یہ سبق آپ کے کام آیا؟</span>' +
    '<div class="ls-bar"><button type="button" data-act="like">👍 Like</button>' +
    '<button type="button" data-act="save">🔖 Save</button></div><p class="ls-msg"></p>';
  box.parentNode.insertBefore(end, box);

  const msgs = [top.querySelector(".ls-msg"), end.querySelector(".ls-msg")];
  function say(html, where) {
    msgs.forEach(function (m) { m.innerHTML = ""; });
    where.innerHTML = html;
  }

  function draw() {
    document.querySelectorAll('.ls-bar [data-act="save"]').forEach(function (b) {
      b.textContent = st.saved ? "✓ Saved" : "🔖 Save";
      b.classList.toggle("on", st.saved);
    });
    document.querySelectorAll('.ls-bar [data-act="like"]').forEach(function (b) {
      b.textContent = (st.liked ? "✓ Liked" : "👍 Like") + (st.likes ? " · " + st.likes : "");
      b.classList.toggle("on", st.liked);
    });
  }

  function loginLink() {
    const here = location.pathname.split("/").pop();
    return '<a href="' + base + "login.php?back=" + encodeURIComponent(here) + '">Log in</a> or <a href="' +
      base + 'signup.php">sign up free</a> to save and like lessons.';
  }

  function press(btn) {
    const act = btn.dataset.act;
    const where = btn.closest(".ls-bar").nextElementSibling;
    if (!st.in) { say(loginLink(), where); return; }
    btn.disabled = true;
    fetch(base + "lesson.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ page: page, act: act })
    }).then(function (r) {
      if (r.status === 401) { st.in = false; say(loginLink(), where); throw 0; }
      if (!r.ok) throw 1;
      return r.json();
    }).then(function (d) {
      st = d;
      draw();
      if (act === "save") {
        say(st.saved ? '✓ Saved. See it in <a href="' + base + 'saved.php">My Saved Lessons</a>.' : "Removed from your saved lessons.", where);
      } else {
        say(st.liked ? "Thank you! 👍" : "", where);
      }
    }).catch(function (e) {
      if (e !== 0) say("Something went wrong. Please try again.", where);
    }).then(function () { btn.disabled = false; });
  }

  document.querySelectorAll(".ls-bar button").forEach(function (b) {
    b.addEventListener("click", function () { press(b); });
  });

  fetch(base + "lesson.php?page=" + encodeURIComponent(page), { credentials: "same-origin" })
    .then(function (r) { return r.ok ? r.json() : null; })
    .then(function (d) { if (d) { st = d; draw(); } })
    .catch(function () {});
})();
