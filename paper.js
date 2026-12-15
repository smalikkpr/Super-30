// Paper Generator: the form, the paper, "Change" and print. The questions come from paper-api.php.
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var form = $("form"), cls = "11", chosen = {}, cur = null;
  function esc(t) { return String(t).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;"); }
  function mark(t) { return esc(t).replace(/\*(.+?)\*/g, "<u><b>$1</b></u>"); }
  function keep(k, v) { try { if (v === undefined) return localStorage.getItem("s30paper-" + k) || ""; localStorage.setItem("s30paper-" + k, v); } catch (e) { return ""; } }

  // ---------- the form ----------
  var PARTS = {
    "11": [["punct", "Punctuation", "5 marks"], ["passage", "Translation of a passage into Urdu", "15 marks"], ["letter", "Letter or application", "10 marks"], ["story", "Story", "10 marks"], ["pair", "Pair of words (any 5 of 8)", "5 marks"], ["essay", "Essay (English medium; choice of the translation)", "15 marks"]],
    "12": [["essay", "Essay (any one topic)", "15 marks"], ["idiom", "Idioms (any 5 of 8)", "10 marks"], ["urdu", "Translation of a passage into English", "15 marks"]]
  };
  var MARKS = { punct: 5, passage: 15, letter: 10, story: 10, pair: 5, essay: 15, idiom: 10, urdu: 15 };
  function ticks(key) {           // ticked ids of one list; at first everything is ticked
    if (!chosen[cls + key]) { chosen[cls + key] = {}; (MENU[cls].lists[key] || []).forEach(function (x) { chosen[cls + key][x.id] = true; }); }
    return chosen[cls + key];
  }
  function tickedIds(key) { var c = ticks(key); return (MENU[cls].lists[key] || []).filter(function (x) { return c[x.id]; }).map(function (x) { return x.id; }); }
  function tick(key, x, label) { return '<label class="tk"><input type="checkbox" data-list="' + key + '" data-id="' + esc(x.id) + '"' + (ticks(key)[x.id] ? " checked" : "") + "><span>" + label + "</span></label>"; }
  function picker(key) {
    var L = MENU[cls].lists[key] || [], h = "", five = /^(idiom|pair)/.test(key);
    h += '<div class="chips">' + [5, 10, 15].filter(function (n) { return n < L.length; }).map(function (n) { return '<button type="button" class="chip" data-first="' + n + '" data-key="' + key + '">First ' + n + "</button>"; }).join("") +
      '<button type="button" class="chip" data-first="999" data-key="' + key + '">All ' + L.length + '</button><button type="button" class="chip" data-first="0" data-key="' + key + '">Clear</button></div>';
    h += '<p class="cnt" data-cnt="' + key + '"></p><div class="more' + (five || key === "urdu" ? "" : " cols") + '">';
    if (five) {
      for (var i = 0; i < L.length; i += 5) {
        var g = L.slice(i, i + 5);
        h += '<div class="grp5"><label class="tk g"><input type="checkbox" data-five="' + i + '" data-key="' + key + '"><span>' + (i + 1) + "–" + (i + g.length) + "</span></label>" + g.map(function (x) { return tick(key, x, esc(x.t)); }).join("") + "</div>";
      }
    } else if (key === "urdu") {
      h += L.map(function (x, i) { return '<div class="ps">' + tick(key, x, (i + 1) + ". " + esc(x.t)) + '<span class="urs" lang="ur" dir="rtl">' + esc(x.u) + " …</span></div>"; }).join("");
    } else if (key === "story") {
      h += L.map(function (x, i) { return tick(key, x, (i + 1) + '. <span class="st-m">“' + esc(x.m) + '” <small>(' + esc(x.t) + ')</small></span><span class="st-t" hidden>' + esc(x.t) + "</span>"); }).join("");
    } else h += L.map(function (x, i) { return tick(key, x, (i + 1) + ". " + esc(x.t)); }).join("");
    return h + "</div>";
  }
  function part(p) {
    var k = p[0], inner = "";
    if (k === "letter") inner = "<p><b>Applications</b></p>" + picker("application") + "<p><b>Letters</b></p>" + picker("letter") + '<p class="muted">The paper gives one letter and one application with “OR”. Clear one list to leave it out.</p>';
    else if (k === "story") inner = '<div class="row2"><label class="fld">In the paper, give the students<select id="by"><option value="moral">the moral lesson (as in the board paper)</option><option value="title">the title of the story</option></select></label></div><p class="muted" id="byEx"></p>' + picker("story");
    else if (k === "essay" && cls === "12") inner = '<div class="row2"><label class="fld">Topics in the paper<select id="topics"><option>4</option><option>3</option><option>2</option><option>1</option></select></label></div>' + picker("essay");
    else if (k === "idiom" || k === "pair") inner = '<div class="row2"><label class="fld">Take them from<select id="words">' + (MENU[cls].lists[k + "add"] ? '<option value="both">Both lists: 5 PECTAA + 3 additional</option>' : "") + '<option value="pectaa">PECTAA list only (8)</option>' + (MENU[cls].lists[k + "add"] ? '<option value="add">Additional list only (8)</option>' : "") + '</select></label></div><div data-from="pectaa"><p><b>PECTAA list</b></p>' + picker(k) + '</div><div data-from="add" hidden><p><b>Additional list</b></p>' + picker(k + "add") + "</div>";
    else if (MENU[cls].lists[k]) inner = picker(k);
    return '<div class="part"><label><input type="checkbox" data-on="' + k + '">' + p[1] + "<span>" + p[2] + "</span></label>" + (inner ? '<div class="pick" hidden>' + inner + "</div>" : "") + "</div>";
  }
  function build() {
    var M = MENU[cls];
    form.innerHTML =
      '<h2>1. Paper details</h2><div class="row2">' +
      '<label class="fld">Institute name<input id="institute" maxlength="80" value="' + esc(keep("institute")) + '" placeholder="Govt. Graduate College, Taxila"></label>' +
      '<label class="fld">Name of the test<input id="exam" maxlength="80" placeholder="Monthly Test"></label>' +
      '<label class="fld">Date<input id="date" type="date"></label>' +
      '<label class="fld">Time allowed<input id="time" maxlength="30" list="times" placeholder="Write any time"></label></div><datalist id="times"><option>20 minutes</option><option>30 minutes</option><option>40 minutes</option><option>45 minutes</option><option>1 hour</option><option>1 hour 30 minutes</option><option>2 hours</option><option>3 hours</option></datalist>' +
      '<h2>2. Class</h2><div class="chips">' + [["11", "1st Year"], ["12", "2nd Year"]].map(function (c) { return '<button type="button" class="chip" data-cls="' + c[0] + '" aria-pressed="' + (c[0] === cls) + '">' + c[1] + "</button>"; }).join("") + "</div>" +
      "<h2>3. Questions from the chapters</h2>" +
      (M.chapters.length ? M.chapters.map(function (c, i) { return '<label class="tk"><input type="checkbox" data-ch="' + c.n + '"' + (i === 0 ? " checked" : "") + "><span>Chapter " + c.n + ": " + esc(c.title) + "</span></label>"; }).join("") : '<p class="muted">No chapter is ready yet.</p>') +
      '<div class="chips" style="margin-top:12px"><button type="button" class="chip" data-set="mcq">MCQ test (20 marks)</button><button type="button" class="chip" data-set="ch">Chapter test (' + (cls === "11" ? 30 : 25) + ' marks)</button><button type="button" class="chip" data-set="none">Nothing from the chapters</button></div>' +
      [["ex", "Objectives from the textbook exercise"], ["", cls === "11" ? "Additional objectives (made by Super-30)" : "Objectives (made by Super-30; the textbook exercise has none of these)"]].map(function (g) {
        var L = M.mcq.filter(function (m) { return (m.key === "ex") === (g[0] === "ex"); });
        return L.length ? '<p class="sub">' + g[1] + "</p>" + L.map(function (m) { return '<label class="num"><span>' + esc(m.name) + ' <small>MCQs · 1 mark each · <i data-av="' + m.key + '"></i> in the bank</small></span><input type="number" min="0" max="40" value="5" data-mcq="' + m.key + '"></label>'; }).join("") : "";
      }).join("") + '<p class="sub">Short questions</p>' +
      '<label class="num"><span>Short questions <small>in the paper · <i data-av="sq"></i> in the bank</small></span><input type="number" min="0" max="20" value="0" id="sqGive"></label>' +
      '<label class="num"><span>Short questions <small>to attempt · 2 marks each</small></span><input type="number" min="0" max="20" value="0" id="sqDo"></label>' +
      '<div class="src"><p>Take the short questions from:</p>' + [["textbook", "Exercise"], ["pre-reading", "Pre-reading"], ["while-reading", "While-reading"], ["additional", "Additional"]].map(function (s) { return '<label class="tk"><input type="checkbox" data-src="' + s[0] + '" checked><span>' + s[1] + ' <small>(<i data-av="' + s[0] + '"></i>)</small></span></label>'; }).join("") + "</div>" +
      "<h2>4. Other questions</h2>" + PARTS[cls].map(part).join("") +
      '<p class="total">Total marks: <span id="tot"></span></p>';
    if (cls === "12") preset("mcq");
    sync();
  }
  function n(v) { v = parseInt(v, 10); return v > 0 ? v : 0; }
  function q(s) { return Array.prototype.slice.call(form.querySelectorAll(s)); }
  function preset(k) {
    var per = { "11": { syn: 5, info: 5, verbs: 5, ex: 5 }, "12": { syn: 10, prep: 5, corr: 5 } }[cls];
    var small = { "11": { syn: 5, info: 5, verbs: 5, ex: 0 }, "12": { syn: 5, prep: 5, corr: 5 } }[cls];
    q("[data-mcq]").forEach(function (i) { i.value = k === "none" ? 0 : (k === "ch" ? small : per)[i.dataset.mcq]; });
    $("sqGive").value = k === "ch" ? 8 : 0; $("sqDo").value = k === "ch" ? 5 : 0;
    if (cls === "11") { var p = form.querySelector('[data-on="punct"]'); p.checked = k === "ch"; var t = form.querySelector('[data-on="passage"]'); t.checked = false; if (k === "ch") { $("sqDo").value = 5; } }
  }
  function sync() {
    var t = 0, srcs = q("[data-src]:checked").map(function (c) { return c.dataset.src; }), chs = q("[data-ch]:checked").map(function (c) { return +c.dataset.ch; });
    q("[data-av]").forEach(function (i) { i.textContent = MENU[cls].chapters.filter(function (c) { return chs.indexOf(c.n) > -1; }).reduce(function (s, c) { var k = i.dataset.av; return s + (k === "sq" ? srcs.reduce(function (t, x) { return t + (c.count[x] || 0); }, 0) : c.count[k] || 0); }, 0); });
    var by = $("by"); if (by) {
      q(".st-m").forEach(function (s) { s.hidden = by.value === "title"; }); q(".st-t").forEach(function (s) { s.hidden = by.value !== "title"; });
      var ex = MENU[cls].lists.story[0]; $("byEx").textContent = "Example in the paper: " + (by.value === "title" ? "Write a story with the title: “" + ex.t + "”" : "Write a story with the moral lesson: “" + ex.m + "”");
    }
    var w = $("words"); if (w) q("[data-from]").forEach(function (b) { b.hidden = w.value !== "both" && w.value !== b.dataset.from; });
    q("[data-mcq]").forEach(function (i) { t += n(i.value); });
    t += 2 * Math.min(n($("sqGive").value), n($("sqDo").value) || 99);
    q("[data-on]").forEach(function (i) { var b = i.closest(".part").querySelector(".pick"); if (b) b.hidden = !i.checked; if (i.checked) t += MARKS[i.dataset.on]; });
    if (cls === "11" && form.querySelector('[data-on="passage"]').checked && form.querySelector('[data-on="essay"]').checked) t -= 15;   // essay = choice of the translation
    q("[data-cnt]").forEach(function (c) { c.textContent = tickedIds(c.dataset.cnt).length + " ticked. The questions come only from these."; });
    q("[data-five]").forEach(function (g) { var L = MENU[cls].lists[g.dataset.key].slice(+g.dataset.five, +g.dataset.five + 5), k = L.filter(function (x) { return ticks(g.dataset.key)[x.id]; }).length; g.checked = k === L.length; g.indeterminate = k > 0 && k < L.length; });
    $("tot").textContent = t;
  }
  function showTicks(key) { q('[data-list="' + key + '"]').forEach(function (i) { i.checked = !!ticks(key)[i.dataset.id]; }); }
  form.addEventListener("change", function (e) {
    var d = e.target.dataset;
    if (d.list) ticks(d.list)[d.id] = e.target.checked;
    if (d.five) { MENU[cls].lists[d.key].slice(+d.five, +d.five + 5).forEach(function (x) { ticks(d.key)[x.id] = e.target.checked; }); showTicks(d.key); }
    sync();
  });
  form.addEventListener("input", function (e) { if (e.target.type !== "checkbox") sync(); });
  form.addEventListener("click", function (e) {
    var b = e.target.closest("button"); if (!b) return; var d = b.dataset;
    if (d.cls && d.cls !== cls) { var v = ["institute", "exam", "date", "time"].map(function (i) { return $(i).value; }); cls = d.cls; build(); ["institute", "exam", "date", "time"].forEach(function (i, k) { $(i).value = v[k]; }); }
    if (d.first !== undefined) { MENU[cls].lists[d.key].forEach(function (x, i) { ticks(d.key)[x.id] = i < +d.first; }); showTicks(d.key); sync(); }
    if (d.set) { preset(d.set); sync(); }
  });

  // ---------- server ----------
  function api(body, err, ok, btn) {
    err.textContent = ""; if (btn) btn.disabled = true;
    fetch("paper-api.php", { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (btn) btn.disabled = false; if (d.error) { err.textContent = d.error; return; } ok(d); })
      .catch(function () { if (btn) btn.disabled = false; err.textContent = "Something went wrong. Check your internet and try again."; });
  }
  $("makeBtn").addEventListener("click", function () {
    keep("institute", $("institute").value);
    var dt = $("date").value, b = { do: "make", class: cls, institute: $("institute").value, exam: $("exam").value, time: $("time").value, date: dt ? dt.split("-").reverse().join("-") : "", chapters: q("[data-ch]:checked").map(function (c) { return +c.dataset.ch; }), mcq: {}, on: {}, ticks: {}, sq: { give: n($("sqGive").value), attempt: n($("sqDo").value), from: q("[data-src]:checked").map(function (c) { return c.dataset.src; }) }, words: $("words") ? $("words").value : "both" };
    q("[data-mcq]").forEach(function (i) { b.mcq[i.dataset.mcq] = n(i.value); });
    q("[data-on]:checked").forEach(function (i) { b.on[i.dataset.on] = 1; (i.dataset.on === "letter" ? ["letter", "application"] : [i.dataset.on, i.dataset.on + "add"]).forEach(function (k) { if (MENU[cls].lists[k]) b.ticks[k] = tickedIds(k); }); });
    if ($("by")) b.by = $("by").value;
    if ($("topics")) b.topics = +$("topics").value;
    api(b, $("err"), function (d) {
      $("left").textContent = d.left;
      var li = document.createElement("li"); li.innerHTML = '<button type="button" data-id="' + d.paper.id + '"><b>' + esc(d.title) + "</b><span>" + d.paper.marks + " marks · " + esc(d.paper.date) + "</span></button>";
      $("oldList").prepend(li); $("oldBox").hidden = false;
      show(d.paper);
    }, this);
  });
  $("oldList").addEventListener("click", function (e) { var b = e.target.closest("button"); if (b) api({ do: "open", id: +b.dataset.id }, $("err"), function (d) { show(d.paper); }, b); });
  $("backBtn").addEventListener("click", function () { $("paperView").hidden = true; $("formView").hidden = false; document.title = "Make a Paper | Super-30"; window.scrollTo(0, 0); });
  $("printBtn").addEventListener("click", function () { window.print(); });
  // print options are remembered on this device
  [["savePaper", "save"], ["newPage", "newpage"]].forEach(function (o) {
    var b = $(o[0]), f = function () { document.body.classList.toggle(o[1], b.checked); keep(o[1], b.checked ? "1" : ""); };
    b.checked = keep(o[1]) === "1"; f(); b.addEventListener("change", f);
  });
  // logo: made small and kept only on this device, never sent to the server
  function logoBtn() { $("noLogo").hidden = !keep("logo"); }
  $("logo").addEventListener("change", function () {
    var f = this.files[0], u, im = new Image(); this.value = ""; if (!f) return;
    u = URL.createObjectURL(f); $("err2").textContent = "";
    im.onload = function () {
      var k = Math.min(1, 260 / Math.max(im.width, im.height)), c = document.createElement("canvas");
      c.width = Math.max(1, Math.round(im.width * k)); c.height = Math.max(1, Math.round(im.height * k));
      c.getContext("2d").drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(u); keep("logo", c.toDataURL("image/png")); draw(); logoBtn();
      if (!keep("logo")) $("err2").textContent = "The logo could not be saved on this device.";
    };
    im.onerror = function () { URL.revokeObjectURL(u); $("err2").textContent = "This file is not a picture. Choose a JPG or PNG."; };
    im.src = u;
  });
  $("noLogo").addEventListener("click", function () { keep("logo", ""); draw(); logoBtn(); });
  logoBtn();
  $("withKey").addEventListener("change", function () { document.body.classList.toggle("nokey", !this.checked); });
  $("paper").addEventListener("click", function (e) {
    var b = e.target.closest(".chg"); if (!b) return; var p = +b.dataset.p, i = +b.dataset.i;
    api({ do: "change", id: cur.id, part: p, item: i }, $("err2"), function (d) { cur.parts[p].items[i] = d.item; draw(); }, b);
  });

  // ---------- the paper ----------
  function show(p) { cur = p; $("err2").textContent = ""; draw(); $("formView").hidden = true; $("paperView").hidden = false; document.title = [p.info.exam || "Test", p.class === "11" ? "1st Year" : "2nd Year", "English"].join(" - "); window.scrollTo({ top: 0, behavior: "instant" }); }
  function draw() { $("paper").innerHTML = window.paperHtml(cur, true); $("withKey").parentNode.hidden = !$("key"); }
  window.paperHtml = function (P, change) {
    var rom = ["i", "ii", "iii", "iv", "v", "vi", "vii", "viii", "ix", "x", "xi", "xii", "xiii", "xiv", "xv", "xvi", "xvii", "xviii", "xix", "xx"];
    var chg = function (p, i) { return change ? '<button type="button" class="chg" data-p="' + p + '" data-i="' + i + '">Change</button>' : ""; };
    var row = function (no, body, p, i) { return '<div class="it"><span class="n">' + no + '</span><div class="b">' + body + "</div>" + chg(p, i) + "</div>"; };
    var ur = function (t) { return '<p class="ur" lang="ur" dir="rtl">' + esc(t) + "</p>"; };
    var qn = 0, subj = false, newpage = false, h = "", key = "", mcq = P.parts.filter(function (p) { return p.kind === "mcq"; }), idx = function (p) { return P.parts.indexOf(p); };
    var head = function (text, m) { qn++; h += '<div class="qh' + (subj && newpage ? " np" : "") + '"><p><b>' + qn + "</b>" + text + "</p><span>" + m + "</span></div>"; if (subj) newpage = false; return qn; };
    var I = P.info;
    var lg = keep("logo");
    h += '<div class="ph">' + (/^data:image\/png;base64,[A-Za-z0-9+\/=]+$/.test(lg) ? '<img src="' + lg + '" alt="">' : "") + '<div class="pl"><b class="in">' + esc(I.institute || "English Test") + "</b><p>" + (I.exam ? esc(I.exam) + " · " : "") + "English · " + (P.class === "11" ? "1st Year" : "2nd Year") + '</p></div><div class="pr"><b class="in">' + P.marks + " marks</b><p>" + esc(I.time || "") + "</p></div></div>" +
      '<div class="pi"><span class="w2">Name</span><span>Roll No</span><span' + (I.date ? ' class="no">Date: ' + esc(I.date) : ">Date") + '</span><span>Marks obtained</span></div>';
    if (mcq.length) {
      var tot = mcq.reduce(function (s, p) { return s + p.marks; }, 0), no = 0, kt = "";
      head("Choose the correct option.", "(" + tot + " × 1 = " + tot + ")");
      h += '<div class="mc">';
      mcq.forEach(function (p) {
        h += '<p class="ql">' + esc(p.line) + "</p>";
        p.items.forEach(function (x, i) {
          no++; var L = Math.max.apply(null, x.o.map(function (o) { return o.length; }));
          h += row(no + ".", (x.q === "Which sentence is correct?" ? "" : "<p>" + mark(x.q) + "</p>") + '<div class="op ' + (L > 38 ? "one" : L > 17 ? "two" : "") + '">' + x.o.map(function (o, k) { return "<span><b>" + "ABCD"[k] + "</b> " + esc(o) + "</span>"; }).join("") + "</div>", idx(p), i);
          kt += "<span>" + no + ". <b>" + "ABCD"[x.a] + "</b> " + (L > 38 ? "" : esc(x.o[x.a])) + "</span>";
        });
      });
      h += "</div>";
      key += '<div class="kt">' + kt + "</div>";
    }
    subj = true; newpage = mcq.length > 0;
    P.parts.forEach(function (p, pi) {
      var k = p.kind, N = p.items.length, m = p.attempt > 1 || k === "sq" ? "(" + p.attempt + " × " + p.each + " = " + p.marks + ")" : "(" + p.marks + ")";
      var any = p.attempt < N ? "any " + ["", "one", "two", "three", "four", "five", "six", "seven", "eight", "nine", "ten", "eleven", "twelve", "thirteen", "fourteen", "fifteen", "sixteen", "seventeen", "eighteen", "nineteen"][p.attempt].toUpperCase() + " of " : "";
      if (k === "mcq") return;
      if (k === "sq") { head("Write short answers to " + (any || "") + "these questions.", m); p.items.forEach(function (x, i) { h += row("(" + rom[i] + ")", "<p>" + esc(x.q) + "</p>", pi, i); }); }
      if (k === "punct") { head("Punctuate the following lines.", m); p.items.forEach(function (x, i) { h += row("", "<p>" + esc(x.q) + "</p>", pi, i); }); }
      if (k === "passage") { head("Translate the following passage into Urdu.", m); p.items.forEach(function (x, i) { h += row("", "<p>" + esc(x.q) + "</p>", pi, i); }); }
      if (k === "urdu") { head("Translate the following passage into English.", m); p.items.forEach(function (x, i) { h += row("", ur(x.q), pi, i); }); }
      if (k === "letter") { head(N > 1 ? "Attempt any ONE." : "Attempt the following.", m); p.items.forEach(function (x, i) { h += (i ? '<p class="or">OR</p>' : "") + row("", "<p>" + esc(x.q) + "</p>", pi, i); }); }
      if (k === "story") { head(p.by === "title" ? "Write a story with the title:" : "Write a story with the moral lesson:", m); p.items.forEach(function (x, i) { h += (i ? '<p class="or">OR</p>' : "") + row("", "<p>“" + esc(x.q) + "”</p>", pi, i); }); }
      if (k === "essay" && p.alt) { h += '<p class="or">OR (English medium students only)</p>'; p.items.forEach(function (x, i) { h += row("", "<p>Write an essay on: <b>" + esc(x.q) + "</b></p>", pi, i); }); return; }
      if (k === "essay") { head(N > 1 ? "Write an essay on any ONE of these topics." : "Write an essay on this topic.", m); p.items.forEach(function (x, i) { h += row(N > 1 ? "(" + rom[i] + ")" : "", "<p>" + esc(x.q) + "</p>", pi, i); }); }
      if (k === "idiom" || k === "pair") {
        head("Use " + (any || "") + (k === "idiom" ? "these idioms" : "these pairs of words") + " in your own sentences.", m); h += '<div class="wl">';
        p.items.forEach(function (x, i) {
          h += row("(" + rom[i] + ")", "<p>" + esc(x.q) + "</p>", pi, i);
        }); h += "</div>";
      }
    });
    h += '<p class="foot">Made with Super-30 · super30.pk</p>';
    if (key) h += '<section id="key"><h3>Answer key: objectives</h3><p class="kn">' + esc([I.institute, I.exam, P.class === "11" ? "1st Year" : "2nd Year", I.date].filter(Boolean).join(" · ")) + "</p>" + key + "</section>";
    return h;
  };
  build();
})();
