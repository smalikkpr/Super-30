// ============================================================
// THE TEST ENGINE: used by every chapter test page.
// The page first loads its data file (const UNIT = {...}),
// then this file. This file makes the three screens:
//   1. categories (Synonyms, Translation ...)
//   2. the tests of one category (Test 1, Test 2 ...)
//   3. the quiz, and then the result
// ============================================================

// 1. FIND THE PARTS OF THE PAGE
const el = function (id) { return document.getElementById(id); };
const screens = ["homeScreen", "listScreen", "quizScreen", "resultScreen"];
const LETTERS = ["A", "B", "C", "D"];

let cat = null;       // the open category
let testNo = 0;       // the open test (0 = Test 1)
let questions = [];   // the questions of the open test
let qNo = 0;          // the question on screen
let score = 0;

function show(id) {
  screens.forEach(function (s) { el(s).classList.toggle("hidden", s !== id); });
  // Feedback box (Paper B pages): only under the lists, not during a test
  const fb = el("comments");
  if (fb) fb.classList.toggle("hidden", id === "quizScreen" || id === "resultScreen");
  window.scrollTo(0, 0);
}

// Where is the Comment/Feedback box for this test?
// Same page (Paper B), or the chapter notes / additional list page.
function feedbackLink() {
  if (el("comments")) return "#comments";
  const page = location.pathname.split("/").pop();
  if (/unit\d+-tests\.html$/.test(page)) return page.replace("-tests.html", "-notes.html#comments");
  return page.replace("-tests.html", ".html#comments");
}

// Make text safe, then turn *word* into a bold, underlined word
function format(text) {
  const safe = text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
  return safe.replace(/\*(.+?)\*/g, "<strong>$1</strong>");
}

function testName(c, n) {
  return c.testNames ? c.testNames[n] : "Test " + (n + 1);
}

// Best scores are kept in this browser only
function getBest(key) {
  try { return localStorage.getItem(key); } catch (e) { return null; }
}
function setBest(key, value) {
  try {
    const old = Number(localStorage.getItem(key) || -1);
    if (value > old) localStorage.setItem(key, value);
  } catch (e) { /* storage not allowed: no problem */ }
}
function bestKey(c, n) { return "s30-" + UNIT.id + "-" + c.id + "-" + n; }

// 2. SCREEN 1: THE CATEGORIES
el("unitTag").textContent = UNIT.cls + " · " + UNIT.subject + " · " + UNIT.unit;
el("unitTitle").textContent = UNIT.title;
document.title = UNIT.unit + " Tests: " + UNIT.short + " | Super-30";

UNIT.categories.forEach(function (c, i) {
  const total = c.tests.reduce(function (sum, t) { return sum + t.length; }, 0);
  const btn = document.createElement("button");
  btn.className = "card-btn";
  btn.innerHTML = '<span class="num">' + (i + 1) + '</span><span class="name">' + c.name + "</span>" +
                  '<span class="info">' + c.tests.length + (c.tests.length === 1 ? " test" : " tests") +
                  " · " + total + " MCQs →</span>";
  btn.addEventListener("click", function () { openCategory(c); });
  el("categoryList").appendChild(btn);
});

// 3. SCREEN 2: THE TESTS OF ONE CATEGORY
function openCategory(c) {
  cat = c;
  el("listTitle").textContent = c.name;
  el("listIntro").textContent = c.note || "Choose a test. Each test has 10 questions.";
  const list = el("testList");
  list.innerHTML = "";
  c.tests.forEach(function (t, n) {
    const best = getBest(bestKey(c, n));
    const btn = document.createElement("button");
    btn.className = "card-btn";
    btn.innerHTML = '<span class="name">' + testName(c, n) + "</span>" +
      (best !== null ? '<span class="done">Best: ' + best + "/" + t.length + "</span>"
                     : '<span class="info">' + t.length + " MCQs →</span>");
    btn.addEventListener("click", function () { startTest(c, n); });
    list.appendChild(btn);
  });
  // Locked tests (need login + access code)
  for (let k = 0; k < (c.locked || 0); k++) {
    const a = document.createElement("a");
    a.className = "card-btn locked";
    a.href = UNIT.lockedLink || "account.php";
    a.innerHTML = '<span class="name">🔒 ' + testName(c, c.tests.length + k) + "</span>" +
                  '<span class="info">' + (UNIT.lockedInfo || "Access code needed") + "</span>";
    list.appendChild(a);
  }
  if (c.locked) {
    const p = document.createElement("p");
    p.className = "locked-note";
    p.textContent = c.lockedNote || "Log in and add your access code to open these tests.";
    list.appendChild(p);
  }
  list.classList.toggle("two", c.tests.length + (c.locked || 0) > 4 && !c.testNames);
  history.replaceState(null, "", "#" + c.id);
  show("listScreen");
}

// 4. SCREEN 3: THE QUIZ
function startTest(c, n) {
  cat = c;
  testNo = n;
  questions = c.tests[n];
  qNo = 0;
  score = 0;
  el("testName").textContent = c.name + " · " + testName(c, n);
  history.replaceState(null, "", "#" + c.id + "-" + (n + 1));
  showQuestion();
  show("quizScreen");
}

function showQuestion() {
  const item = questions[qNo];
  el("counter").textContent = "Question " + (qNo + 1) + " of " + questions.length;
  el("scoreNow").textContent = "Score: " + score;
  el("bar").style.width = (qNo / questions.length * 100) + "%";

  const instruction = item.i || (cat.testInstructions ? cat.testInstructions[testNo] : cat.instruction);
  el("instruction").textContent = instruction;

  const q = el("question");
  q.innerHTML = format(item.q);
  q.className = "question" + (item.urduQ ? " urdu" : "") + (cat.urdu ? " passage" : "");
  q.classList.toggle("hidden", item.q === "");

  // Board-paper tag and a small hint under the question (chapter tests)
  let extra = el("qExtra");
  if (!extra) { extra = document.createElement("div"); extra.id = "qExtra"; q.after(extra); }
  extra.innerHTML = (item.tag ? '<p class="q-tag">\u25B8 Came in board paper: ' + esc(item.tag) + "</p>" : "") +
                    (item.hint ? '<p class="q-hint">' + esc(item.hint) + "</p>" : "");

  const box = el("options");
  box.innerHTML = "";
  item.options.forEach(function (text, i) {
    const b = document.createElement("button");
    b.className = "option" + (cat.urdu ? " urdu" : "");
    b.innerHTML = '<span class="letter">' + LETTERS[i] + ")</span><span>" + format(text) + "</span>";
    b.addEventListener("click", function () { choose(i); });
    box.appendChild(b);
  });

  el("feedback").textContent = "";
  el("feedback").className = "feedback";
  meaningsBox().classList.add("hidden");
  el("nextBtn").classList.add("hidden");
}

function choose(i) {
  const item = questions[qNo];
  const buttons = el("options").querySelectorAll(".option");
  buttons.forEach(function (b) { b.disabled = true; });
  buttons[item.answer].classList.add("right");

  const fb = el("feedback");
  if (i === item.answer) {
    score++;
    fb.textContent = "✓ Correct!";
    fb.className = "feedback right";
  } else {
    buttons[i].classList.add("wrong");
    fb.textContent = "✗ Wrong. The correct answer is " + LETTERS[item.answer] + ".";
    fb.className = "feedback wrong";
  }
  el("scoreNow").textContent = "Score: " + score;
  showMeanings(item);
  el("nextBtn").textContent = qNo + 1 < questions.length ? "Next Question" : "See Result";
  el("nextBtn").classList.remove("hidden");
  el("nextBtn").focus({ preventScroll: true });
}

// Urdu meanings of both words (Pair of Words): shown after every answer
function meaningsBox() {
  let box = el("meanings");
  if (!box) {
    box = document.createElement("div");
    box.id = "meanings";
    box.className = "meanings hidden";
    el("feedback").after(box);
  }
  return box;
}
function showMeanings(item) {
  const box = meaningsBox();
  if (item.idm) { showIdiom(box, item.idm); return; }
  if (item.syn) { showSyn(box, item.syn); return; }
  if (item.why) { showWhy(box, item.why); return; }
  if (item.prep) { showPrep(box, item.prep); return; }
  if (!item.m) return;
  let html = item.m.map(function (x) {
    return '<div class="pair' + (x.ok ? " ok" : "") + '"><span class="w">' + x.w + "</span>" +
           '<span class="ur" lang="ur">' + x.ur + "</span></div>";
  }).join("");
  const withEx = item.m.filter(function (x) { return x.ex; });
  if (withEx.length) {
    html += '<button type="button" class="more-btn" aria-expanded="false">See more example sentences ▾</button>' +
      '<div class="more hidden">' + withEx.map(function (x) {
        return '<p class="ex-word' + (x.ok ? " ok" : "") + '">' + x.w + ' <span class="ex-ur" lang="ur">(' + x.ur + ')</span></p><ul class="ex">' +
          x.ex.map(function (e) { return "<li>" + e.s + "</li>"; }).join("") + "</ul>";
      }).join("") + "</div>";
  }
  box.innerHTML = html;
  const btn = box.querySelector(".more-btn");
  if (btn) btn.addEventListener("click", function () {
    const more = box.querySelector(".more");
    const open = more.classList.toggle("hidden") === false;
    btn.setAttribute("aria-expanded", open);
    btn.textContent = open ? "Hide example sentences ▴" : "See more example sentences ▾";
  });
  box.classList.remove("hidden");
}

// Synonyms: the word, its Urdu and English meaning, and 3 more synonyms
function showSyn(box, d) {
  box.innerHTML = '<div class="pair ok"><span class="w">' + esc(d.w) + "</span>" +
    (d.ur ? '<span class="ur" lang="ur">' + esc(d.ur) + "</span>" : "") + "</div>" +
    (d.d ? '<p class="syn-d">' + esc(d.d) + "</p>" : "") +
    (d.also ? '<p class="syn-also"><b>More synonyms:</b> ' + esc(d.also) + "</p>" : "");
  box.classList.remove("hidden");
}

// Verbs: the rule, why the other options are wrong, and an Urdu line
function showWhy(box, d) {
  box.innerHTML = (d.en ? '<p class="why-en"><b>Why:</b> ' + esc(d.en) + "</p>" : "") +
    (d.not ? '<p class="why-not"><b>Why not the others:</b> ' + esc(d.not) + "</p>" : "") +
    (d.ur ? '<p class="why-ur" lang="ur" dir="rtl">' + esc(d.ur) + "</p>" : "");
  box.classList.remove("hidden");
}

// Prepositions: the phrase + Urdu, the rule, then related phrases (no table: easy on mobile)
function showPrep(box, d) {
  let html = '<div class="pair ok"><span class="w">' + esc(d.h) + "</span>" +
    (d.ur ? '<span class="ur" lang="ur">' + esc(d.ur) + "</span>" : "") + "</div>" +
    (d.rule ? '<p class="why-en"><b>Rule:</b> ' + esc(d.rule) + "</p>" : "");
  const more = (d.rows || []).map(function (r) {
    return '<div class="pp-row"><p class="pp-h">' + esc(r.p) + ' <span class="ex-ur" lang="ur" dir="rtl">' + esc(r.ur) + "</span></p>" +
      '<p class="pp-m">' + esc(r.m) + "</p>" + (r.ex ? '<p class="pp-ex">' + esc(r.ex) + "</p>" : "") + "</div>";
  }).join("") + (d.extra || []).map(function (e) {
    const ur = /[\u0600-\u06FF]/.test(e.x);
    return '<p class="pp-extra"' + (ur ? ' lang="ur" dir="rtl"' : "") + "><b>" + esc(e.t) + ":</b> " + esc(e.x) + "</p>";
  }).join("");
  if (more) {
    html += '<button type="button" class="more-btn" aria-expanded="false">Related phrases ▾</button><div class="more hidden">' + more + "</div>";
  }
  box.innerHTML = html;
  const btn = box.querySelector(".more-btn");
  if (btn) btn.addEventListener("click", function () {
    const m = box.querySelector(".more");
    const open = m.classList.toggle("hidden") === false;
    btn.setAttribute("aria-expanded", open);
    btn.textContent = open ? "Hide related phrases ▴" : "Related phrases ▾";
  });
  box.classList.remove("hidden");
}

// Idioms: meaning + first sentence; story and more sentences behind a button
function esc(t) {
  return String(t).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}
function showIdiom(box, d) {
  const sent = function (e) {
    return '<li>' + esc(e.s) + '<span class="ex-ur" lang="ur" dir="rtl">' + esc(e.ur) + "</span></li>";
  };
  let html = '<div class="pair ok"><span class="w">' + esc(d.w) + "</span>" +
             '<span class="ur" lang="ur">' + esc(d.ur) + "</span></div>" +
             '<ul class="ex idm-ex">' + sent(d.ex[0]) + "</ul>";
  if (d.note || d.ex.length > 1) {
    html += '<button type="button" class="more-btn" aria-expanded="false">More examples ▾</button>' +
      '<div class="more hidden">' +
      (d.note ? '<p class="idm-note" lang="ur" dir="rtl"><strong>' + esc(d.note.t) + ":</strong> " + esc(d.note.x) + "</p>" : "") +
      '<ul class="ex idm-ex">' + d.ex.slice(1).map(sent).join("") + "</ul></div>";
  }
  box.innerHTML = html;
  const btn = box.querySelector(".more-btn");
  if (btn) btn.addEventListener("click", function () {
    const more = box.querySelector(".more");
    const open = more.classList.toggle("hidden") === false;
    btn.setAttribute("aria-expanded", open);
    btn.textContent = open ? "Hide examples ▴" : "More examples ▾";
  });
  box.classList.remove("hidden");
}

el("nextBtn").addEventListener("click", function () {
  qNo++;
  if (qNo < questions.length) showQuestion();
  else showResult();
});

el("leaveBtn").addEventListener("click", function () { openCategory(cat); });

// 5. SCREEN 4: THE RESULT
function showResult() {
  setBest(bestKey(cat, testNo), score);
  el("resultName").textContent = cat.name + " · " + testName(cat, testNo);
  el("finalScore").textContent = score + " / " + questions.length;
  const p = score / questions.length;
  el("message").textContent =
    p === 1 ? "Excellent! Full marks." :
    p >= 0.8 ? "Very good! Keep it up." :
    p >= 0.5 ? "Good effort. Read the chapter again and try once more." :
               "Read the chapter carefully and try again. You can do it.";
  el("nextTestBtn").classList.toggle("hidden", testNo + 1 >= cat.tests.length);
  let fbl = el("fbLink");
  if (!fbl) {
    fbl = document.createElement("p");
    fbl.id = "fbLink";
    fbl.className = "save-note";
    el("resultScreen").appendChild(fbl);
    fbl.addEventListener("click", function (e) {
      const a = e.target.closest("a");
      if (!a || a.getAttribute("href") !== "#comments") return;
      e.preventDefault();
      openCategory(cat);
      el("comments").scrollIntoView({ behavior: "smooth" });
    });
  }
  fbl.innerHTML = 'Care to share your experience or feedback? <a href="' + feedbackLink() + '">Click here</a>';
  show("resultScreen");
  saveScore(cat, testNo, score, questions.length);
}

// Score save karna (sirf login wale student ka). Login nahi to ek line dikhao.
function saveScore(c, n, sc, total) {
  let note = el("saveNote");
  if (!note) {
    note = document.createElement("p");
    note.id = "saveNote";
    note.className = "save-note";
    el("message").after(note);
  }
  note.textContent = "";
  fetch("save.php", {
    method: "POST",
    credentials: "same-origin",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ unit: UNIT.id, cat: c.id, test: n + 1, score: sc, total: total })
  }).then(function (r) {
    if (r.ok) {
      note.innerHTML = '✓ Score saved. <a href="account.php">See my progress →</a>';
    } else if (r.status === 401) {
      const back = encodeURIComponent(location.pathname.split("/").pop());
      note.innerHTML = '<a href="login.php?back=' + back + '">Log in</a> to save your score and see your progress.';
    }
  }).catch(function () { /* no server: nothing to do */ });
}

el("restartBtn").addEventListener("click", function () { startTest(cat, testNo); });
el("nextTestBtn").addEventListener("click", function () { startTest(cat, testNo + 1); });
el("listBtn").addEventListener("click", function () { openCategory(cat); });
// A page with only one type of test (e.g. Pair of Words) opens its test list at once
const single = UNIT.categories.length === 1;
const backPage = UNIT.back || "tests.html";
if (single) el("backHome").textContent = UNIT.backLabel || (UNIT.back ? "← English-I page" : "← All subjects");
el("backHome").addEventListener("click", function () {
  if (single) { location.href = backPage; return; }
  history.replaceState(null, "", location.pathname);
  show("homeScreen");
});

// 6. OPEN A TEST FROM THE LINK, e.g. page.html#synonyms-2
function route() {
  const m = location.hash.match(/^#([a-z]+)(?:-(\d+))?$/);
  if (!m) { if (single) openCategory(UNIT.categories[0]); return; }
  const c = UNIT.categories.find(function (x) { return x.id === m[1]; });
  if (!c) return;
  const n = m[2] ? Number(m[2]) - 1 : -1;
  if (n >= 0 && n < c.tests.length) startTest(c, n);
  else openCategory(c);
}

// 7. LOCKED TESTS: ask the server (locked.php). It sends them only to a
//    logged-in student who has a valid code for this class.
if (UNIT.lockedUnit) {
  const here = location.pathname.split("/").pop();
  fetch("locked.php?u=" + encodeURIComponent(UNIT.lockedUnit), { credentials: "same-origin", cache: "no-store" })
    .then(function (r) {
      return r.json().then(function (data) { return { ok: r.ok, data: data }; });
    })
    .then(function (res) {
      if (res.ok) {
        UNIT.categories.forEach(function (c) {
          if (res.data[c.id]) { c.tests = c.tests.concat(res.data[c.id]); c.locked = 0; }
        });
      } else if (res.data.need === "login") {
        UNIT.lockedLink = "login.php?back=" + encodeURIComponent(here);
        UNIT.lockedInfo = "Log in to open";
      } else {
        UNIT.lockedLink = "account.php";
        UNIT.lockedInfo = "Access code needed";
      }
    })
    .catch(function () { /* no server: keep tests locked */ })
    .then(route);
} else {
  route();
}