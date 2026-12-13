// Comment / Feedback box.
// Page par: <section id="comments" data-page="c11-u1"></section> + <script src="feedback.js"></script>
// (translation/ folder ke andar: data-base="../")
(function () {
  const box = document.getElementById("comments");
  if (!box) return;
  const page = box.dataset.page;
  const base = box.dataset.base || "";
  const KINDS = {
    mistake:    ["غلطی", "Mistake"],
    suggestion: ["مشورہ", "Suggestion"],
    question:   ["سوال", "Question"]
  };

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function date(d) {
    if (!d) return "";
    const t = new Date(d.replace(" ", "T"));
    return isNaN(t) ? "" : t.toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" });
  }

  const css = document.createElement("style");
  css.textContent =
    ".fb-box{margin:28px 0 10px;padding:18px 18px 8px;border:1.5px solid #d9cfb5;border-radius:14px;background:#fffdf6}" +
    ".fb-title{margin:0 0 6px}" +
    ".fb-ur{font-family:'Noto Nastaliq Urdu','Jameel Noori Nastaleeq',serif;font-size:18px;line-height:2.1;margin:0 0 10px}" +
    ".fb-kinds{display:flex;flex-wrap:wrap;gap:8px;margin:6px 0 10px}" +
    ".fb-box .fb-kind{display:inline-flex;flex-direction:row;align-items:center;gap:6px;width:auto;margin:0;padding:6px 12px;border:1.5px solid #ccc;border-radius:18px;cursor:pointer;font-size:15px;font-weight:400;background:#fff;white-space:nowrap}" +
    ".fb-box .fb-kind input{width:auto;height:auto;margin:0}" +
    ".fb-box .fb-kind:has(input:checked){border-color:#0f4d3a;background:#eef5f1}" +
    ".fb-box textarea{width:100%;box-sizing:border-box;min-height:110px;padding:10px;border:1.5px solid #ccc;border-radius:10px;font:inherit;font-size:16px}" +
    ".fb-box .fb-send{display:inline-block;width:auto;margin-top:8px;padding:10px 26px;border:0;border-radius:10px;background:#0f4d3a;color:#fff;font:inherit;font-size:16px;font-weight:700;cursor:pointer}" +
    ".fb-box .fb-send:disabled{opacity:.6}" +
    ".fb-note,.fb-who,.fb-wait,.fb-login{font-size:15px;color:#444}" +
    ".fb-box .fb-login a{display:inline;padding:0;margin:0;min-height:0;border:0;background:none;color:#1d3c8f;font-weight:700;text-decoration:underline}" +
    ".fb-list h3{margin:22px 0 8px;font-size:18px}" +
    ".fb-item{border-top:1px solid #e6dfcc;padding:10px 0}" +
    ".fb-meta{margin:0;font-size:14px;color:#555}" +
    ".fb-date{color:#888}" +
    ".fb-tag{display:inline-block;padding:0 9px;border-radius:10px;color:#fff;font-size:12px;font-weight:700;background:#0f4d3a}" +
    ".fb-tag.mistake{background:#b3261e}.fb-tag.question{background:#a0522d}" +
    ".fb-msg{margin:6px 0;white-space:pre-wrap}" +
    ".fb-like{margin:6px 0 0;padding:4px 12px;border:1.5px solid #ccc;border-radius:16px;background:#fff;cursor:pointer;font-size:14px;color:#444}" +
    ".fb-like.on{border-color:#0f4d3a;background:#eef5f1;color:#0f4d3a;font-weight:700}" +
    ".fb-like-note{font-size:13px;color:#a11}" +
    ".fb-reply{margin:4px 0 4px 14px;padding:8px 12px;border-left:4px solid #0f4d3a;background:#eef5f1;border-radius:0 8px 8px 0;font-size:15px}";
  document.head.appendChild(css);

  box.classList.add("fb-box");
  box.innerHTML =
    '<h2 class="fb-title">Comment / Feedback</h2>' +
    '<p class="fb-ur" lang="ur" dir="rtl">اگر آپ کو اس سبق میں کوئی غلطی نظر آئے، یا کوئی مشورہ یا سوال ہو، تو یہاں لکھیں۔ ہم پڑھ کر جواب دیں گے۔</p>' +
    '<div class="fb-form" id="fbForm"><p class="fb-wait">Loading…</p></div>' +
    '<div class="fb-list" id="fbList"></div>';

  const form = box.querySelector("#fbForm");
  const list = box.querySelector("#fbList");

  function showForm(name) {
    let k = "";
    for (const key in KINDS) {
      k += '<label class="fb-kind"><input type="radio" name="fbKind" value="' + key + '"' + (key === "mistake" ? " checked" : "") + '> ' +
           KINDS[key][1] + ' <span lang="ur">(' + KINDS[key][0] + ')</span>' + '</label>';
    }
    form.innerHTML =
      '<p class="fb-who">Writing as <b>' + esc(name) + '</b></p>' +
      '<div class="fb-kinds">' + k + '</div>' +
      '<textarea id="fbText" maxlength="1500" placeholder="Write here… e.g. In paragraph 3, the word … should be …"></textarea>' +
      '<button type="button" class="fb-send" id="fbSend">Send</button>' +
      '<p class="fb-note" id="fbNote"></p>';
    form.querySelector("#fbSend").addEventListener("click", send);
  }

  function showLogin() {
    const here = location.pathname.split("/").slice(-2);
    const back = here[0] === "translation" ? here.join("/") : here[1];
    form.innerHTML =
      '<p class="fb-login">Only members can write here. Please <a href="' + base + 'login.php?back=' + encodeURIComponent(back) + '">log in</a> ' +
      'or <a href="' + base + 'signup.php">sign up free</a> first.</p>';
  }

  function send() {
    const text = form.querySelector("#fbText").value.trim();
    const kind = (form.querySelector('input[name="fbKind"]:checked') || {}).value;
    const note = form.querySelector("#fbNote");
    if (text.length < 5) { note.textContent = "Please write a little more."; return; }
    const btn = form.querySelector("#fbSend");
    btn.disabled = true;
    note.textContent = "Sending…";
    fetch(base + "feedback.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ page: page, kind: kind, message: text })
    }).then(function (r) {
      if (r.ok) {
        form.querySelector("#fbText").value = "";
        note.innerHTML = '✓ Thank you! Your message has been sent. It will appear here after our team checks it.';
      } else if (r.status === 401) {
        showLogin();
      } else if (r.status === 429) {
        note.textContent = "You have sent many messages. Please try again after an hour.";
      } else {
        note.textContent = "Sorry, it could not be sent. Please try again.";
      }
      btn.disabled = false;
    }).catch(function () {
      note.textContent = "No internet? Please try again.";
      btn.disabled = false;
    });
  }

  function showItems(items) {
    if (!items.length) { list.innerHTML = ""; return; }
    list.innerHTML = '<h3>What readers said (' + items.length + ')</h3>' + items.map(function (it) {
      const kind = KINDS[it.kind] || ["", ""];
      return '<div class="fb-item">' +
        '<p class="fb-meta"><span class="fb-tag ' + esc(it.kind) + '">' + kind[1] + '</span> <b>' + esc(it.name) + '</b>' +
        (it.role === "teacher" ? ' (Teacher)' : '') + (it.city ? ', ' + esc(it.city) : '') +
        ' <span class="fb-date">· ' + date(it.approved_at) + '</span></p>' +
        '<p class="fb-msg">' + esc(it.message) + '</p>' +
        (it.reply ? '<div class="fb-reply"><b>Super-30:</b> ' + esc(it.reply) + '</div>' : '') +
        '<button type="button" class="fb-like' + (+it.mine ? ' on' : '') + '" data-id="' + (+it.id) + '" title="I agree">👍 Agree <span>' + (+it.likes || '') + '</span></button>' +
        '</div>';
    }).join("");
  }

  // 👍 Agree button
  let loggedIn = false;
  list.addEventListener("click", function (e) {
    const b = e.target.closest(".fb-like");
    if (!b) return;
    if (!loggedIn) {
      b.insertAdjacentHTML("afterend", '<span class="fb-like-note"> Please log in to agree.</span>');
      form.scrollIntoView({ behavior: "smooth" });
      return;
    }
    b.disabled = true;
    fetch(base + "feedback.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ like: +b.dataset.id })
    }).then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (d) {
          b.classList.toggle("on", d.liked);
          b.querySelector("span").textContent = d.likes || "";
        }
        b.disabled = false;
      }).catch(function () { b.disabled = false; });
  });

  fetch(base + "feedback.php?page=" + encodeURIComponent(page), { credentials: "same-origin" })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      loggedIn = !!d.in;
      if (d.in) showForm(d.name); else showLogin();
      showItems(d.items || []);
    })
    .catch(function () { form.innerHTML = '<p class="fb-wait">Comments could not load. Please refresh the page.</p>'; });
})();
