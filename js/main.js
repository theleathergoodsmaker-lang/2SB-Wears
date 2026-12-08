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
      return mfgOriginals[0].getBoundingClientRect().width + gap;
    }

    /* scroll offset of the first real (non-clone) card inside the track */
    function mfgStart() {
      var first = mfgTrack.children[mfgCount];
      if (!first) return 0;
      return first.getBoundingClientRect().left - mfgTrack.getBoundingClientRect().left;
    }

    function mfgWrap(idx) {
      return ((idx % mfgCount) + mfgCount) % mfgCount;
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

    function mfgClone(card) {
      var copy = card.cloneNode(true);
      copy.setAttribute("aria-hidden", "true");
      copy.classList.add("is-clone");
      var imgs = copy.querySelectorAll("img");
      for (var k = 0; k < imgs.length; k++) {
        imgs[k].loading = "eager";
        imgs[k].alt = "";
      }
      var links = copy.querySelectorAll("a, button");
      for (var j = 0; j < links.length; j++) links[j].tabIndex = -1;
      return copy;
    }

    if (mfgTrack && mfgCount) {
      var fragBefore = document.createDocumentFragment();
      var fragAfter = document.createDocumentFragment();
      for (var c = 0; c < mfgCount; c++) {
        fragBefore.appendChild(mfgClone(mfgOriginals[c]));
        fragAfter.appendChild(mfgClone(mfgOriginals[c]));
      }
      mfgTrack.insertBefore(fragBefore, mfgTrack.firstChild);
      mfgTrack.appendChild(fragAfter);

      mfgBuildDots();

      jumping = true;
      mfgViewport.scrollLeft = mfgStart();
      window.requestAnimationFrame(function () {
        jumping = false;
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
