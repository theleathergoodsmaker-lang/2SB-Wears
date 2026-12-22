/* 2SB Wears – homepage interactions */
(function () {
  "use strict";

  /* ---------- sticky header shadow ---------- */
  var header = document.getElementById("siteHeader");
  function onScroll() {
    if (!header) return;
    header.classList.toggle("scrolled", window.scrollY > 8);
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  /* ---------- mobile nav ---------- */
  var navToggle = document.getElementById("navToggle");
  var mainNav = document.getElementById("mainNav");
  var body = document.body;

  function closeNav() {
    if (!mainNav) return;
    mainNav.classList.remove("open");
    body.classList.remove("nav-open", "nav-locked");
    if (navToggle) navToggle.setAttribute("aria-expanded", "false");
  }

  if (navToggle && mainNav) {
    navToggle.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = mainNav.classList.toggle("open");
      body.classList.toggle("nav-open", open);
      body.classList.toggle("nav-locked", open);
      navToggle.setAttribute("aria-expanded", open ? "true" : "false");
    });

    mainNav.addEventListener("click", function (e) {
      if (e.target.closest("a")) closeNav();
    });

    document.addEventListener("click", function (e) {
      if (!mainNav.contains(e.target) && !navToggle.contains(e.target)) closeNav();
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") closeNav();
    });

    window.addEventListener("resize", function () {
      if (window.innerWidth > 1024) closeNav();
    });
  }

  /* ---------- manufacturing process carousel (infinite loop) ---------- */
  var mfgViewport = document.getElementById("mfgViewport");
  if (mfgViewport) {
    var mfgTrack = mfgViewport.querySelector(".mfg-track");
    var mfgPrev = document.querySelector(".mfg-prev");
    var mfgNext = document.querySelector(".mfg-next");
    var mfgDots = document.querySelector(".mfg-dots");
    var mfgOriginals = mfgTrack
      ? Array.prototype.slice.call(mfgTrack.querySelectorAll(".mfg-card"))
      : [];
    var mfgCount = mfgOriginals.length;
    var dotEls = [];
    var settleTimer = null;
    var jumping = false;
    var currentIndex = 0;

    function mfgStep() {
      if (!mfgCount) return 1;
      var gap = parseFloat(window.getComputedStyle(mfgTrack).columnGap) || 0;
      return mfgOriginals[0].offsetWidth + gap;
    }

    /* scroll offset of the first real (non-clone) card inside the track */
    function mfgStart() {
      var first = mfgTrack.children[mfgCount];
      if (!first) return 0;
      return first.offsetLeft - mfgTrack.offsetLeft;
    }

    function mfgWrap(idx) {
      return ((idx % mfgCount) + mfgCount) % mfgCount;
    }

    function mfgCenteredCard() {
      var cards = mfgTrack ? mfgTrack.querySelectorAll(".mfg-card") : [];
      if (!cards.length) return null;
      var vp = mfgViewport.getBoundingClientRect();
      var center = vp.left + vp.width / 2;
      var best = null;
      var bestDist = Infinity;
      for (var i = 0; i < cards.length; i++) {
        var r = cards[i].getBoundingClientRect();
        var c = r.left + r.width / 2;
        var d = Math.abs(c - center);
        if (d < bestDist) { bestDist = d; best = cards[i]; }
      }
      return best;
    }

    var mfgLastCentered = null;

    function mfgSyncVideos(force) {
      var centered = mfgCenteredCard();
      if (!force && centered === mfgLastCentered) return;
      mfgLastCentered = centered;
      var cards = mfgTrack ? mfgTrack.querySelectorAll(".mfg-card") : [];
      for (var i = 0; i < cards.length; i++) {
        var isCenter = centered === cards[i];
        var wasCenter = cards[i].classList.contains("is-center");
        if (isCenter !== wasCenter) cards[i].classList.toggle("is-center", isCenter);
        var vids = cards[i].querySelectorAll("video");
        for (var v = 0; v < vids.length; v++) {
          var vid = vids[v];
          if (isCenter) {
            if (vid.paused) {
              var p = vid.play();
              if (p && typeof p.catch === "function") p.catch(function () {});
            }
          } else {
            if (!vid.paused) {
              try { vid.pause(); } catch (err) {}
            }
          }
        }
      }
    }

    function mfgSetActive(idx) {
      if (typeof idx !== "number") {
        var step = mfgStep();
        idx = step ? Math.round((mfgViewport.scrollLeft - mfgStart()) / step) : 0;
        idx = mfgWrap(idx);
      }
      currentIndex = idx;
      for (var i = 0; i < dotEls.length; i++) {
        dotEls[i].classList.toggle("is-active", i === idx);
      }
      if (mfgPrev) {
        mfgPrev.disabled = false;
        mfgPrev.setAttribute("aria-disabled", "false");
      }
      if (mfgNext) {
        mfgNext.disabled = false;
        mfgNext.setAttribute("aria-disabled", "false");
      }
      mfgSyncVideos(idx);
    }

    /* after a scroll settles, silently jump out of the cloned buffer */
    function mfgNormalize() {
      if (!mfgCount || jumping) return;
      var step = mfgStep();
      var start = mfgStart();
      var idx = Math.round((mfgViewport.scrollLeft - start) / step);
      var wrapped = mfgWrap(idx);
      if (idx !== wrapped) {
        jumping = true;
        mfgViewport.scrollLeft = start + wrapped * step;
        window.requestAnimationFrame(function () {
          jumping = false;
        });
      }
      mfgSetActive(wrapped);
    }

    function mfgGo(dir) {
      var step = mfgStep();
      var start = mfgStart();
      var idx = Math.round((mfgViewport.scrollLeft - start) / step);
      var wrapped = mfgWrap(idx);

      if (idx !== wrapped) {
        jumping = true;
        mfgViewport.scrollLeft = start + wrapped * step;
        window.requestAnimationFrame(function () {
          jumping = false;
          mfgViewport.scrollBy({ left: dir * step, behavior: "smooth" });
        });
      } else {
        mfgViewport.scrollBy({ left: dir * step, behavior: "smooth" });
      }
    }

    function mfgGoTo(target) {
      var step = mfgStep();
      var start = mfgStart();
      var idx = Math.round((mfgViewport.scrollLeft - start) / step);
      var wrapped = mfgWrap(idx);
      jumping = true;
      mfgViewport.scrollLeft = start + wrapped * step;
      window.requestAnimationFrame(function () {
        jumping = false;
        mfgViewport.scrollTo({ left: start + target * step, behavior: "smooth" });
      });
    }

    function mfgBuildDots() {
      if (!mfgDots) return;
      mfgDots.innerHTML = "";
      dotEls = [];
      for (var i = 0; i < mfgCount; i++) {
        var dot = document.createElement("button");
        dot.type = "button";
        dot.className = "mfg-dot";
        dot.setAttribute("aria-label", "Go to step " + (i + 1));
        dot.addEventListener(
          "click",
          (function (idx) {
            return function () {
              mfgGoTo(idx);
            };
          })(i)
        );
        mfgDots.appendChild(dot);
        dotEls.push(dot);
      }
      mfgSetActive(currentIndex);
    }

    function mfgClone(card, idx) {
      var copy = card.cloneNode(true);
      copy.setAttribute("aria-hidden", "true");
      copy.classList.add("is-clone");
      copy.setAttribute("data-mfg-index", String(idx));
      var imgs = copy.querySelectorAll("img");
      for (var k = 0; k < imgs.length; k++) {
        imgs[k].loading = "eager";
        imgs[k].alt = "";
      }
      var vids = copy.querySelectorAll("video");
      for (var v = 0; v < vids.length; v++) {
        vids[v].removeAttribute("autoplay");
        vids[v].preload = "metadata";
        try { vids[v].pause(); } catch (err) {}
      }
      var links = copy.querySelectorAll("a, button");
      for (var j = 0; j < links.length; j++) links[j].tabIndex = -1;
      return copy;
    }

    if (mfgTrack && mfgCount) {
      for (var o = 0; o < mfgOriginals.length; o++) {
        mfgOriginals[o].setAttribute("data-mfg-index", String(o));
      }
      var fragBefore = document.createDocumentFragment();
      var fragAfter = document.createDocumentFragment();
      for (var c = 0; c < mfgCount; c++) {
        fragBefore.appendChild(mfgClone(mfgOriginals[c], c));
        fragAfter.appendChild(mfgClone(mfgOriginals[c], c));
      }
      mfgTrack.insertBefore(fragBefore, mfgTrack.firstChild);
      mfgTrack.appendChild(fragAfter);

      mfgBuildDots();

      jumping = true;
      mfgViewport.scrollLeft = mfgStart();
      window.requestAnimationFrame(function () {
        jumping = false;
        mfgTrack.classList.add("mfg-ready");
        mfgSetActive(0);
      });

      if (mfgPrev) {
        mfgPrev.addEventListener("click", function () {
          mfgGo(-1);
        });
      }

      if (mfgNext) {
        mfgNext.addEventListener("click", function () {
          mfgGo(1);
        });
      }

      function mfgMiddleOffset() {
        var step = mfgStep();
        if (!step) return 0;
        var visible = Math.round(mfgViewport.clientWidth / step);
        return Math.floor((Math.max(1, visible) - 1) / 2);
      }

      var mfgPointerDown = null;
      mfgViewport.addEventListener("pointerdown", function (e) {
        mfgPointerDown = { x: e.clientX, y: e.clientY };
      }, { passive: true });
      mfgViewport.addEventListener("pointerup", function (e) {
        if (mfgPointerDown) {
          mfgPointerDown.moved = Math.abs(e.clientX - mfgPointerDown.x) > 8 || Math.abs(e.clientY - mfgPointerDown.y) > 8;
        }
      }, { passive: true });

      mfgTrack.addEventListener("click", function (e) {
        if (mfgPointerDown && mfgPointerDown.moved) return;
        if (e.target.closest("a, button, input, select, textarea, label")) return;
        var card = e.target.closest(".mfg-card");
        if (!card || !mfgTrack.contains(card)) return;
        var centered = mfgCenteredCard();
        if (centered === card) return;
        var idx = parseInt(card.getAttribute("data-mfg-index") || "-1", 10);
        if (idx < 0 || !mfgCount) return;
        var targetLeft = mfgWrap(idx - mfgMiddleOffset());
        mfgGoTo(targetLeft);
      });

      mfgViewport.addEventListener(
        "scroll",
        function () {
          if (jumping) return;
          mfgSetActive();
          window.clearTimeout(settleTimer);
          settleTimer = window.setTimeout(mfgNormalize, 140);
        },
        { passive: true }
      );

      var mfgResizeTimer = null;
      window.addEventListener("resize", function () {
        window.clearTimeout(mfgResizeTimer);
        mfgResizeTimer = window.setTimeout(function () {
          var index = currentIndex;
          var start = mfgStart();
          jumping = true;
          mfgViewport.scrollLeft = start + index * mfgStep();
          window.requestAnimationFrame(function () {
            jumping = false;
            mfgSetActive(index);
          });
        }, 120);
      });
    }
  }

  /* ---------- newsletter ---------- */
  var form = document.getElementById("newsletterForm");
  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var input = form.querySelector("input");
      if (!input || !input.value.trim()) return;

      var note = document.createElement("p");
      note.className = "newsletter-note";
      note.textContent = "Thanks for subscribing — talk soon!";
      form.parentNode.appendChild(note);

      input.value = "";
      input.placeholder = "Subscribed ✓";

      window.setTimeout(function () {
        if (note.parentNode) note.parentNode.removeChild(note);
        input.placeholder = "Your Email Address";
      }, 3800);
    });
  }
})();

/* ---------- live product search ---------- */
(function () {
  var form = document.querySelector(".nav-search");
  if (!form) return;
  var input = form.querySelector('input[name="q"]');
  if (!input) return;
  var endpoint = form.getAttribute("data-suggest") || "/search-suggest.php";
  var panel = document.createElement("div");
  panel.className = "search-sug";
  panel.id = "searchSuggest";
  panel.setAttribute("role", "listbox");
  panel.setAttribute("aria-label", "Product suggestions");
  form.appendChild(panel);
  input.setAttribute("role", "combobox");
  input.setAttribute("aria-autocomplete", "list");
  input.setAttribute("aria-controls", "searchSuggest");
  input.setAttribute("aria-expanded", "false");

  var timer = null, ctrl = null, nodes = [], active = -1, currentQ = "";

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function highlight(name, q) {
    var safe = esc(name);
    q.trim().split(/\s+/).filter(function (t) { return t.length >= 2; }).forEach(function (t) {
      var re = new RegExp("(" + t.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + ")", "ig");
      safe = safe.replace(re, "<mark>$1</mark>");
    });
    return safe;
  }
  function openPanel() {
    panel.classList.add("open");
    input.setAttribute("aria-expanded", "true");
  }
  function closePanel() {
    panel.classList.remove("open");
    input.setAttribute("aria-expanded", "false");
    input.removeAttribute("aria-activedescendant");
    active = -1;
    nodes = [];
  }
  function productItem(it, idx, q) {
    var thumb = it.img
      ? '<img class="search-sug-thumb" src="' + esc(it.img) + '" alt="" decoding="async" />'
      : '<span class="search-sug-thumb" aria-hidden="true">2SB</span>';
    return '<a class="search-sug-item" role="option" id="searchSug' + idx + '" href="' + esc(it.url) + '">' + thumb +
      '<span class="search-sug-body"><span class="search-sug-name">' + highlight(it.name, q) + '</span>' +
      '<span class="search-sug-meta">' + esc(it.category || "Product") + (it.moq ? " &middot; MOQ " + esc(it.moq) : "") + '</span></span></a>';
  }
  function render(data) {
    nodes = [];
    active = -1;
    var q = (data && data.q) || currentQ;
    var items = (data && data.items) || [];
    var cats = (data && data.cats) || [];
    var popular = (data && data.popular) || [];
    var allUrl = esc((data && data.all) || "/categories/");

    if (items.length) {
      var html = items.map(function (it, i) { return productItem(it, i, q); }).join("");
      html += '<a class="search-sug-all" href="' + allUrl + '">' +
        (data.total > items.length ? "View all " + data.total + " results" : "View all results") + ' &rarr;</a>';
      panel.innerHTML = html;
    } else {
      var empty = q !== ''
        ? '<div class="search-sug-empty">No products found for <strong>' + esc(q) + '</strong>.</div>'
        : '';
      if (cats.length) {
        empty += '<div class="search-sug-head">Matching categories</div>' + cats.map(function (c) {
          return '<a class="search-sug-cat" href="' + esc(c.url) + '"><span class="search-sug-cat-name">' + esc(c.name) +
            '</span><span class="search-sug-cat-meta">' + (c.count > 0 ? c.count + " product" + (c.count === 1 ? "" : "s") : "Coming soon") +
            '</span><span class="search-sug-cat-arrow" aria-hidden="true">&rarr;</span></a>';
        }).join("");
      }
      if (popular.length) {
        empty += '<div class="search-sug-head">Popular products</div>' + popular.map(function (it, i) {
          return productItem(it, i, q);
        }).join("");
      }
      empty += '<a class="search-sug-all" href="' + allUrl + '">Browse all products &rarr;</a>';
      panel.innerHTML = empty;
    }
    nodes = Array.prototype.slice.call(panel.querySelectorAll(".search-sug-item"));
    openPanel();
  }
  function fetchSuggest() {
    var q = input.value.trim();
    currentQ = q;
    nodes = [];
    active = -1;
    input.removeAttribute("aria-activedescendant");
    if (q.length < 2) {
      panel.innerHTML = "";
      closePanel();
      return;
    }
    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    fetch(endpoint + "?q=" + encodeURIComponent(q), { signal: ctrl.signal, headers: { Accept: "application/json" } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) { if (input.value.trim() === q) render(data); })
      .catch(function () {});
  }

  function fetchPopular() {
    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    fetch(endpoint, { signal: ctrl.signal, headers: { Accept: "application/json" } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) { if (input.value.trim() === "") render(data); })
      .catch(function () {});
  }

  input.addEventListener("input", function () {
    clearTimeout(timer);
    timer = setTimeout(fetchSuggest, 220);
  });
  input.addEventListener("focus", function () {
    if (input.value.trim().length === 0) { clearTimeout(timer); fetchPopular(); return; }
    if (input.value.trim().length >= 2 && panel.innerHTML) openPanel();
  });
  input.addEventListener("keydown", function (e) {
    if (e.key === "Escape") { closePanel(); return; }
    if (!panel.classList.contains("open")) return;
    if (e.key === "ArrowDown" || e.key === "ArrowUp") {
      if (!nodes.length) return;
      e.preventDefault();
      active = e.key === "ArrowDown" ? (active + 1) % nodes.length : (active - 1 + nodes.length) % nodes.length;
      nodes.forEach(function (n, i) { n.classList.toggle("active", i === active); });
      nodes[active].scrollIntoView({ block: "nearest" });
      input.setAttribute("aria-activedescendant", nodes[active].id);
    } else if (e.key === "Enter" && active >= 0 && nodes[active]) {
      e.preventDefault();
      window.location.href = nodes[active].getAttribute("href");
    }
  });
  document.addEventListener("click", function (e) { if (!form.contains(e.target)) closePanel(); });
  form.addEventListener("submit", function () { closePanel(); });
})();