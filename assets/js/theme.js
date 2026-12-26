/* The Alpha — no dependencies, deferred.
   Theme toggle · mobile nav · scroll-spy · progress · reveal · quote rotator ·
   copy buttons · Terms/Subscribe drawer. */
(function () {
  "use strict";

  var root = document.documentElement;
  var body = document.body;
  var reduceMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
  ).matches;

  /* ---- Page loader: reveal as soon as the LCP hero image has decoded — so it
     is actually painted (no pop-in), not waiting on every below-fold image and
     font the way window.load does. Pages without a hero (posts, archives)
     reveal immediately. At reveal we flip body.is-ready so the layout + footer
     cross-fade up into view (CSS handles the transition). A 3-second cap keeps
     a stuck/oversized request from trapping the user behind the overlay.
     (Previously gated on window.load, which delayed LCP by ~2.3s — the hero was
     downloaded early via fetchpriority but held at opacity:0 until full load.) */
  var loader = document.querySelector(".page-loader");
  var revealed = false;
  var revealPage = function () {
    if (revealed) return;
    revealed = true;
    body.classList.add("is-ready");
    if (loader) {
      loader.classList.add("is-hidden");
      // Remove after the transition so it's gone from the a11y tree.
      setTimeout(function () {
        if (loader && loader.parentNode) loader.parentNode.removeChild(loader);
      }, 700);
    }
  };
  var heroImg = document.querySelector(".hero__bg img");
  // Paper hides the hero, so there is nothing to wait for.
  if (heroImg && !heroImg.complete && heroImg.decode && root.getAttribute("data-look") !== "paper") {
    heroImg.decode().then(revealPage).catch(revealPage);
  } else {
    revealPage();
  }
  setTimeout(revealPage, 3000); // safety net.

  /* ---- Colour theme: tri-state System / Light / Dark ---------------------
     (the no-FOUC script already set data-theme + data-theme-mode). All three
     modes sit in the control as icons; a click selects that mode directly.
     System follows the OS — live too, via the change listener below; an
     explicit Light/Dark pick pins that palette until the next pick. The
     selected highlight is pure CSS off data-theme-mode; JS only maintains
     aria-pressed. */
  var toggleOpts = Array.prototype.slice.call(
    document.querySelectorAll(".theme-toggle__opt")
  );
  var MODES = ["system", "light", "dark", "paper"]; // paper: the Paper theme
  var osLightMq = window.matchMedia
    ? window.matchMedia("(prefers-color-scheme: light)")
    : null;

  function osScheme() {
    return osLightMq && osLightMq.matches ? "light" : "dark";
  }

  function currentMode() {
    var m = root.getAttribute("data-theme-mode");
    return MODES.indexOf(m) !== -1 ? m : "system";
  }

  function syncToggle() {
    var mode = currentMode();
    toggleOpts.forEach(function (opt) {
      opt.setAttribute(
        "aria-pressed",
        String(opt.getAttribute("data-mode") === mode)
      );
    });
  }
  syncToggle();

  /* The palette a mode paints with. Paper never gets here: moving into or
     out of the Paper theme loads the page again (below). */
  function paletteOf(mode) {
    return mode === "system" ? osScheme() : mode;
  }
  function repaints(mode) {
    return root.getAttribute("data-theme") !== paletteOf(mode);
  }

  function applyMode(mode, persist) {
    var changed = repaints(mode);
    root.setAttribute("data-theme-mode", mode);
    root.setAttribute("data-theme", paletteOf(mode));
    if (persist) {
      try {
        localStorage.setItem("the-alpha-theme", mode);
      } catch (e) {}
    }
    syncToggle();
    if (changed) syncDisqus();
  }

  /* Keep the Disqus thread in sync with the colour theme. Disqus samples the
     page background to pick its light/dark scheme ONCE, when its embed loads, so
     toggling the theme afterwards leaves the comment iframe on the old scheme
     until a full page reload. When Disqus is present (it's lazy-loaded on scroll,
     so often it isn't), reset({reload:true}) rebuilds the thread, which re-runs
     that detection against the new background. `config` re-applies the page's
     identity (the global the plugin's embed defines). Deferred a beat so the new
     background is painted before Disqus samples it, and debounced so a flurry of
     toggles only triggers one reload. */
  var disqusSyncTimer = null;
  function syncDisqus() {
    if (!window.DISQUS || typeof window.DISQUS.reset !== "function") return;
    if (disqusSyncTimer) clearTimeout(disqusSyncTimer);
    disqusSyncTimer = setTimeout(function () {
      try {
        window.DISQUS.reset({ reload: true, config: window.disqus_config });
      } catch (e) {}
    }, 350);
  }

  // Crossfade the whole page between light/dark via the View Transitions
  // API (CSS tunes the timing). Falls back to an instant switch where it's
  // unsupported or when the user prefers reduced motion. Shared by the toggle
  // and the OS-flip listener below, so both switch the same way.
  function withThemeFade(fn) {
    if (reduceMotion || typeof document.startViewTransition !== "function") {
      fn();
      return;
    }
    var vt = document.startViewTransition(fn);
    // `ready` rejects when the browser skips the animation (e.g. automation
    // tooling racing the snapshot); the switch still lands, so keep the
    // rejection out of the console.
    vt.ready.catch(function () {});
  }

  /* Paper is a theme of its own, with its own pages and links, so moving
     between it and the Classic theme loads the page again (his call), the
     same page where both have it: a post stays the post. Home keeps its
     #about/#contact, which Paper's head script turns into /about/ and
     /contact/. Save the choice and let the next page's head script paint it. */
  function loadIn(mode, url) {
    try {
      localStorage.setItem("the-alpha-theme", mode);
    } catch (e) {}
    // The same address with a #part only scrolls; load it for real.
    if (url === location.pathname + location.search + location.hash) location.reload();
    else location.href = url;
  }
  function samePage() {
    var url = location.pathname + location.search;
    return body.classList.contains("home") ? url + location.hash : url;
  }

  toggleOpts.forEach(function (opt) {
    opt.addEventListener("click", function () {
      var mode = opt.getAttribute("data-mode");
      if (MODES.indexOf(mode) === -1 || mode === "paper" || mode === currentMode()) return;
      // Crossfade only when the palette actually changes — picking e.g.
      // System while the OS is already dark repaints nothing worth animating.
      if (repaints(mode)) {
        withThemeFade(function () {
          applyMode(mode, true);
        });
      } else {
        applyMode(mode, true);
      }
    });
  });

  document.querySelectorAll('.theme-switch[data-to="paper"]').forEach(function (b) {
    b.addEventListener("click", function () {
      if (currentMode() === "paper") return;
      // The colour Paper was opened from, so "Classic theme" can return to it.
      try {
        localStorage.setItem("the-alpha-main-theme", currentMode());
      } catch (e) {}
      loadIn("paper", samePage());
    });
  });

  document.querySelectorAll(".paperbar__classic").forEach(function (classicBtn) {
    classicBtn.addEventListener("click", function () {
      var main = null;
      try {
        main = localStorage.getItem("the-alpha-main-theme");
      } catch (e) {}
      if (main !== "system" && main !== "light" && main !== "dark") {
        main = classicBtn.getAttribute("data-mode");
      }
      loadIn(main, classicBtn.getAttribute("data-main") || samePage());
    });
  });

  /* Back after switching: the browser may hand over the old page still in the
     theme just left. Load it again in the one now chosen. */
  window.addEventListener("pageshow", function (e) {
    if (!e.persisted) return;
    try {
      var saved = localStorage.getItem("the-alpha-theme");
      if (saved && (saved === "paper") !== (currentMode() === "paper")) location.reload();
    } catch (err) {}
  });

  /* System mode follows the OS while a page is open (macOS/iOS switch
     automatically at sunrise/sunset); explicit Light/Dark picks are pinned
     and ignore the flip. Applies without persisting: nothing the visitor
     didn't choose is written, and the no-FOUC script re-resolves to the same
     answer on the next load anyway. */
  if (osLightMq) {
    var onOsFlip = function () {
      if (currentMode() !== "system") return;
      if (root.getAttribute("data-theme") === osScheme()) return;
      withThemeFade(function () {
        applyMode("system", false);
      });
    };
    if (osLightMq.addEventListener) {
      osLightMq.addEventListener("change", onOsFlip);
    } else if (osLightMq.addListener) {
      osLightMq.addListener(onOsFlip); // Safari < 14
    }
  }

  /* ---- Paper: full-screen search ------------------------------------------
     A native <dialog>, so focus trapping and Esc come with it. "/" opens it
     too, but only while the Paper look is on. */
  var paperSearch = document.getElementById("paper-search");
  if (paperSearch && typeof paperSearch.showModal === "function") {
    var psInput = paperSearch.querySelector("input");
    var psForm = paperSearch.querySelector("form");
    var psCount = paperSearch.querySelector(".paper-search__count");
    var psHint = psCount.textContent;
    var psTabs = Array.prototype.slice.call(paperSearch.querySelectorAll("[data-tab]"));
    var psPanel = {};
    paperSearch.querySelectorAll("[data-panel]").forEach(function (p) {
      psPanel[p.getAttribute("data-panel")] = p;
    });
    var psRest = paperSearch.getAttribute("data-rest");
    // Works for both address styles: /wp-json/wp/v2/ and ?rest_route=/wp/v2/.
    var psGet = function (path, args) {
      return fetch(psRest + path + (psRest.indexOf("?") === -1 ? "?" : "&") + args);
    };
    var psTab = "posts";
    var psPicked = -1;
    var psTags = null; // null: not asked for yet
    var psTimer = null;
    var psRun = 0; // answers that arrive late, for older words, are dropped

    var psLinks = function () {
      return Array.prototype.filter.call(
        psPanel[psTab].querySelectorAll("a"),
        function (a) { return !a.parentNode.hidden; }
      );
    };
    var psPick = function (i, scroll) {
      var all = psLinks();
      psPicked = all.length ? (i + all.length) % all.length : -1;
      paperSearch.querySelectorAll(".is-picked").forEach(function (a) {
        a.classList.remove("is-picked");
      });
      if (psPicked < 0) return;
      all[psPicked].classList.add("is-picked");
      if (scroll) all[psPicked].scrollIntoView({ block: "nearest" });
    };
    var psRow = function (href, parts) {
      var li = document.createElement("li");
      var a = document.createElement("a");
      a.href = href;
      parts.forEach(function (p) {
        var el = document.createElement(p[0]);
        el.textContent = p[1];
        a.appendChild(el);
      });
      li.appendChild(a);
      return li;
    };
    // REST titles carry entities (&#8217;); read them as text, never as HTML.
    var psText = function (html) {
      return new DOMParser().parseFromString(html, "text/html").body.textContent;
    };
    var psSay = function (text, href, label) {
      psCount.textContent = text;
      if (!href) return;
      var a = document.createElement("a");
      a.href = href;
      a.textContent = label;
      psCount.appendChild(document.createTextNode(" "));
      psCount.appendChild(a);
    };
    var psNumber = function (tab, n) {
      psTabs.forEach(function (b) {
        if (b.getAttribute("data-tab") === tab) b.querySelector("span").textContent = n;
      });
    };

    // Tags and categories: filter the names by what starts a word.
    var psFilter = function (tab, one, many) {
      var words = psInput.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
      var n = 0;
      psPanel[tab].querySelectorAll("li").forEach(function (li) {
        var name = " " + li.querySelector("span").textContent.toLowerCase();
        li.hidden = !words.every(function (w) {
          return name.indexOf(" " + w) !== -1;
        });
        if (!li.hidden) n++;
      });
      psNumber(tab, n);
      if (psTab !== tab) return;
      psSay(
        !n ? "No " + one + " by that name."
          : words.length ? n + " " + (n > 1 ? many + " match" : one + " matches")
          : "All " + n + " " + many + ", A to Z"
      );
      if (words.length) psPick(0);
      else psPick0();
    };
    var psPick0 = function () {
      psPicked = -1;
      paperSearch.querySelectorAll(".is-picked").forEach(function (a) {
        a.classList.remove("is-picked");
      });
    };

    var psLoadTags = function () {
      if (psTags) return;
      psTags = [];
      var args = "per_page=100&hide_empty=true&orderby=name&_fields=name,link,count&page=";
      psGet("tags", args + 1)
        .then(function (r) {
          if (!r.ok) throw new Error("tags");
          var pages = +r.headers.get("X-WP-TotalPages") || 1;
          var all = [r.json()];
          for (var p = 2; p <= pages; p++) {
            all.push(psGet("tags", args + p).then(function (x) { return x.json(); }));
          }
          return Promise.all(all);
        })
        .then(function (pages) {
          var here = location.href.split(/[?#]/)[0];
          pages.forEach(function (list) {
            list.forEach(function (t) {
              var li = psRow(t.link, [["span", psText(t.name)], ["small", t.count]]);
              if (t.link === here) li.firstChild.setAttribute("aria-current", "page");
              psPanel.tags.appendChild(li);
            });
          });
          psFilter("tags", "tag", "tags");
        })
        .catch(function () {
          psTags = null; // the next visit to the tab tries again
          if (psTab === "tags") psSay("Could not load the tags.");
        });
    };

    var psPosts = function () {
      var words = psInput.value.trim();
      var run = ++psRun;
      clearTimeout(psTimer);
      if (words.length < 2) {
        psPanel.posts.textContent = "";
        psNumber("posts", "");
        if (psTab === "posts") psSay(psHint);
        return;
      }
      psTimer = setTimeout(function () {
        psGet(
          "posts",
          "per_page=20&orderby=relevance&_fields=title,link,date,categories&search=" +
            encodeURIComponent(words)
        )
          .then(function (r) {
            if (!r.ok) throw new Error("search");
            var total = +r.headers.get("X-WP-Total") || 0;
            return r.json().then(function (list) {
              if (run !== psRun) return;
              psPanel.posts.textContent = "";
              list.forEach(function (p) {
                var cat = psPanel.categories.querySelector('[data-id="' + p.categories[0] + '"] span');
                psPanel.posts.appendChild(
                  psRow(p.link, [
                    ["time", p.date.slice(0, 4)],
                    ["span", psText(p.title.rendered)],
                    ["small", cat ? cat.textContent : ""],
                  ])
                );
              });
              psNumber("posts", total);
              if (psTab !== "posts") return;
              if (!total) psSay("Nothing found. Try another word.");
              else if (total > list.length) {
                psSay(
                  total + " posts found, showing the best " + list.length + ".",
                  psForm.action + "?s=" + encodeURIComponent(words),
                  "See all"
                );
              } else psSay(total + (total > 1 ? " posts found" : " post found"));
              psPick(0);
            });
          })
          .catch(function () {
            if (run === psRun && psTab === "posts") {
              psSay("Search is not answering. Press Enter to try the results page.");
            }
          });
      }, 180);
    };

    var psRefresh = function () {
      psPosts();
      psFilter("categories", "category", "categories");
      if (psPanel.tags.firstChild) psFilter("tags", "tag", "tags");
      else if (psTab === "tags") {
        psSay("Loading…");
        psLoadTags();
      }
    };
    var psShow = function (tab) {
      psTab = psPanel[tab] ? tab : "posts";
      psTabs.forEach(function (b) {
        b.setAttribute("aria-pressed", String(b.getAttribute("data-tab") === psTab));
      });
      Object.keys(psPanel).forEach(function (k) {
        psPanel[k].hidden = k !== psTab;
      });
      psPick0();
      psRefresh();
    };
    var openPaperSearch = function (tab) {
      if (paperSearch.open) return;
      paperSearch.showModal();
      psShow(tab);
    };
    document.querySelectorAll("[data-paper-search]").forEach(function (b) {
      b.addEventListener("click", function () {
        openPaperSearch(b.getAttribute("data-paper-search"));
      });
    });
    psTabs.forEach(function (b) {
      b.addEventListener("click", function () {
        psShow(b.getAttribute("data-tab"));
        psInput.focus();
      });
    });
    psInput.addEventListener("input", psRefresh);
    psInput.addEventListener("keydown", function (e) {
      if (e.key !== "ArrowDown" && e.key !== "ArrowUp") return;
      e.preventDefault();
      psPick(psPicked < 0 && e.key === "ArrowUp" ? -1 : psPicked + (e.key === "ArrowDown" ? 1 : -1), true);
    });
    // Enter opens the marked result; with none marked, the results page.
    psForm.addEventListener("submit", function (e) {
      var a = psPicked > -1 && psLinks()[psPicked];
      if (!a) return;
      e.preventDefault();
      location.href = a.href;
    });
    // The mouse moves the same highlight the arrow keys do, so there is only
    // ever one. mousemove, not mouseover: a list changing under a resting
    // mouse must not steal the highlight.
    paperSearch.addEventListener("mousemove", function (e) {
      var a = e.target.closest("[data-panel] a");
      if (!a || a.classList.contains("is-picked")) return;
      var i = psLinks().indexOf(a);
      if (i !== -1) psPick(i);
    });
    paperSearch.addEventListener("close", function () {
      psInput.value = "";
      psRun++;
    });
    paperSearch.addEventListener("click", function (e) {
      // The blank paper around the column, or the esc key cap.
      if (e.target === paperSearch || e.target.closest(".paper-search__close")) {
        paperSearch.close();
      }
    });
    // Chrome spends the first Esc on emptying a search field; close right away.
    paperSearch.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        e.preventDefault();
        paperSearch.close();
      }
    });
    document.addEventListener("keydown", function (e) {
      if (e.key !== "/" || e.metaKey || e.ctrlKey || e.altKey) return;
      if (root.getAttribute("data-look") !== "paper") return;
      if (/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.target.isContentEditable) return;
      e.preventDefault();
      openPaperSearch("posts");
    });
  }

  /* ---- Mobile navigation -------------------------------------------------- */
  var navToggle = document.querySelector(".nav-toggle");
  var closers = document.querySelectorAll("[data-close-nav]");

  function setNav(open) {
    body.classList.toggle("nav-open", open);
    if (navToggle) navToggle.setAttribute("aria-expanded", String(open));
  }
  if (navToggle) {
    navToggle.addEventListener("click", function () {
      setNav(!body.classList.contains("nav-open"));
    });
  }
  closers.forEach(function (el) {
    el.addEventListener("click", function () {
      setNav(false);
    });
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      setNav(false);
      setSearch(false);
    }
  });

  /* ---- Topbar search (mobile) -------------------------------------------- */
  var searchToggle = document.querySelector(".topbar__search-toggle");
  var searchPanel = document.getElementById("topbar-search");
  var searchInput = searchPanel ? searchPanel.querySelector('input[type="search"]') : null;

  function setSearch(open) {
    if (!searchToggle || !searchPanel) return;
    body.classList.toggle("search-open", open);
    searchToggle.setAttribute("aria-expanded", String(open));
    if (open) {
      searchPanel.removeAttribute("hidden");
      if (searchInput) {
        // Defer focus so the panel is rendered before the input grabs focus.
        requestAnimationFrame(function () { searchInput.focus(); });
      }
    } else {
      searchPanel.setAttribute("hidden", "");
    }
  }
  if (searchToggle) {
    searchToggle.addEventListener("click", function () {
      setSearch(!body.classList.contains("search-open"));
    });
  }

  /* ---- Footer height -> --footer-h ---------------------------------------
     #contact is sized (desktop only) to fill the viewport MINUS the footer, so
     the two read as the page's last screen: the seam landing below then puts
     contact's top at the viewport top with the whole footer under it. That only
     holds if the CSS subtracts the footer's REAL height, and the footer's
     height is content-dependent — the machine-links line is absent whenever
     the_alpha_machine_links() comes back empty (plugin inactive), which alone
     moves it by a line. Measure and publish it; main.css carries 14.5rem, the
     measured desktop height today, as the no-JS fallback. offsetHeight, not
     getBoundingClientRect, so the pre-.is-ready translateY can't skew it. */
  var siteFooter = document.querySelector(".site-footer");
  if (siteFooter) {
    var syncFooterHeight = function () {
      root.style.setProperty("--footer-h", siteFooter.offsetHeight + "px");
    };
    syncFooterHeight();
    // Resizing #contact can't resize the footer, so this can't feed back.
    if ("ResizeObserver" in window) {
      new ResizeObserver(syncFooterHeight).observe(siteFooter);
    } else {
      window.addEventListener("resize", syncFooterHeight, { passive: true });
    }
  }

  /* ---- Contact + footer on one screen, 13 and 14-inch laptops -----------
     ⭐ HIS CALL, 2026-12-27: landing on Contact shows the whole footer, as it
     always has on a 16-inch screen. Where the two run past the bottom, the
     spacing in both closes up by just what is missing: --contact-fit goes from
     0 (as designed) to 1 (tightest), see .contact-fit in main.css. Text sizes,
     the seal and the landing position never change. Very short windows still
     scroll a little. Only while the two cards sit side by side. */
  var contactBand = document.getElementById("contact");
  var contactGrid = contactBand && contactBand.querySelector(".contact__grid");
  if (contactGrid && siteFooter) {
    var fitContact = function () {
      root.classList.remove("contact-fit");
      root.style.removeProperty("--contact-fit");
      syncFooterHeight();
      var over = function () {
        return contactBand.offsetHeight + siteFooter.offsetHeight - window.innerHeight;
      };
      if (
        window.innerWidth <= 1024 ||
        !contactGrid.offsetWidth ||
        getComputedStyle(contactGrid).gridTemplateColumns.split(" ").length < 2 ||
        over() <= 0
      ) return;
      var set = function (t) {
        root.style.setProperty("--contact-fit", t);
        syncFooterHeight();
      };
      root.classList.add("contact-fit");
      var lo = 0;
      var hi = 1;
      set(1);
      if (over() > 0) return;
      // Loosest spacing that still fits.
      for (var i = 0; i < 6; i++) {
        var mid = (lo + hi) / 2;
        set(mid);
        if (over() > 0) lo = mid;
        else hi = mid;
      }
      set(hi);
    };
    var contactTimer = null;
    var contactWidth = -1;
    window.addEventListener("resize", function () {
      clearTimeout(contactTimer);
      contactTimer = setTimeout(fitContact, 120);
    });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitContact);
    // Width only: also catches the band appearing when the reader leaves Paper.
    if ("ResizeObserver" in window) {
      new ResizeObserver(function () {
        if (contactGrid.offsetWidth === contactWidth) return;
        contactWidth = contactGrid.offsetWidth;
        fitContact();
      }).observe(contactGrid);
    }
    fitContact();
  }

  /* ---- Scroll-spy + close menu on section link click --------------------- */
  var links = Array.prototype.slice.call(
    document.querySelectorAll(".nav__link[data-section]")
  );
  var sections = links
    .map(function (l) {
      return document.getElementById(l.getAttribute("data-section"));
    })
    .filter(Boolean);

  links.forEach(function (l) {
    l.addEventListener("click", function () {
      if (window.innerWidth <= 1024) setNav(false);
    });
  });

  /* ---- Section glide ------------------------------------------------------
     Chrome's own smooth scroll rushes (≈45px a frame on an 877px hop, which
     strobes) and then creeps the last pixels for over half a second — it read
     as shaky. Links to a front-page section (nav, hero buttons, scroll dot)
     glide instead on an ease-in-out curve whose length grows with distance:
     calm start, well under Chrome's top speed, a clean stop. Any wheel,
     touch or key from the reader hands control straight back. */
  var glideRaf = 0;
  function stopGlide() {
    if (glideRaf) cancelAnimationFrame(glideRaf);
    glideRaf = 0;
  }
  ["wheel", "touchstart", "keydown", "mousedown"].forEach(function (t) {
    window.addEventListener(t, stopGlide, { passive: true });
  });
  function glideTo(y) {
    stopGlide();
    var max = document.documentElement.scrollHeight - window.innerHeight;
    var from = window.pageYOffset;
    var to = Math.max(0, Math.min(max, Math.round(y)));
    var dist = to - from;
    if (reduceMotion || Math.abs(dist) < 2) {
      window.scrollTo({ top: to, behavior: "instant" });
      return;
    }
    var dur = Math.min(1500, Math.max(700, 500 + Math.abs(dist) * 0.35));
    var start = null;
    var ease = function (t) {
      return (1 - Math.cos(Math.PI * t)) / 2; // ease-in-out sine: softest peak
    };
    var step = function (now) {
      if (start === null) start = now;
      var t = Math.min(1, (now - start) / dur);
      // "instant" bypasses html { scroll-behavior: smooth }, which would
      // otherwise animate every frame's jump on top of ours.
      window.scrollTo({ top: from + dist * ease(t), behavior: "instant" });
      glideRaf = t < 1 ? requestAnimationFrame(step) : 0;
    };
    glideRaf = requestAnimationFrame(step);
  }
  function glideTarget(el) {
    // Contact is the last section on the front page. On DESKTOP it's sized to
    // sit with the footer in one viewport, so landing on its top seam also
    // brings the whole footer into view. Aim at the SEAM, not the document
    // bottom: on a viewport too short to hold contact + footer the document
    // bottom overshoots and cuts the section's own top off. Everything else
    // honours the CSS scroll-margin-top (clears the sticky topbar on mobile).
    if (el.id === "contact" && window.innerWidth > 1024) return sectionTop(el);
    var margin = parseFloat(getComputedStyle(el).scrollMarginTop) || 0;
    return sectionTop(el) - margin;
  }
  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest("a[href*='#']");
    if (!a || a.target === "_blank") return;
    var url = new URL(a.href, location.href);
    if (url.origin !== location.origin || url.pathname !== location.pathname || url.search !== location.search) return;
    var id = decodeURIComponent(url.hash.slice(1));
    var el = id && document.getElementById(id);
    // Only the front page's own sections; skip-link, drawers etc. keep their
    // native behaviour.
    if (!el || !(el.id === "home" || el.classList.contains("section")) || el.tagName !== "SECTION") return;
    e.preventDefault();
    if (history.replaceState) history.replaceState(null, "", "#" + id);
    glideTo(glideTarget(el));
  });

  /* Deep-link to #contact (e.g. coming from a post page) — land on the
     section's top seam, which on desktop also brings the footer fully into
     view (contact is sized to the viewport minus --footer-h). */
  function sectionTop(el) {
    return Math.round(el.getBoundingClientRect().top + window.pageYOffset);
  }
  function alignContact() {
    // Desktop only — mirrors the click handler above. On mobile/tablet the
    // native hash scroll (offset by .section scroll-margin-top) already lands
    // at the contact section's start.
    var el = document.getElementById("contact");
    if (location.hash === "#contact" && el && window.innerWidth > 1024) {
      requestAnimationFrame(function () {
        window.scrollTo(0, sectionTop(el));
      });
    }
  }
  alignContact();
  window.addEventListener("load", alignContact);
  window.addEventListener("hashchange", alignContact);

  if (sections.length && "IntersectionObserver" in window) {
    var spy = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var id = entry.target.id;
          links.forEach(function (l) {
            l.classList.toggle(
              "is-active",
              l.getAttribute("data-section") === id
            );
          });
          // Mirror the active section into the URL hash without
          // polluting browser history (replaceState, not pushState).
          // Skip while a drawer is open so a deep-link hash (e.g. #terms)
          // isn't clobbered by the section behind the overlay.
          if (
            history.replaceState &&
            location.hash !== "#" + id &&
            !body.classList.contains("drawer-open")
          ) {
            history.replaceState(null, "", "#" + id);
          }
        });
      },
      { rootMargin: "-45% 0px -45% 0px", threshold: 0 }
    );
    sections.forEach(function (s) {
      spy.observe(s);
    });
  }

  /* ---- Reveal on scroll (never leaves content stuck hidden) -------------- */
  var reveals = Array.prototype.slice.call(
    document.querySelectorAll(".reveal")
  );

  function show(el, delay) {
    if (delay) el.style.setProperty("--reveal-delay", delay + "s");
    el.classList.add("in");
  }
  // Once the slide finishes, let go of the GPU layer so text renders crisp.
  reveals.forEach(function (el) {
    el.addEventListener("transitionend", function (e) {
      if (e.target === el && e.propertyName === "transform") {
        el.classList.add("is-settled");
        el.style.removeProperty("--reveal-delay");
      }
    });
  });

  if (reduceMotion || !("IntersectionObserver" in window)) {
    reveals.forEach(show);
  } else {
    var revObs = new IntersectionObserver(
      function (entries, obs) {
        // Blocks entering in the same frame follow each other in a short,
        // even cascade instead of popping in at once.
        var n = 0;
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            show(entry.target, Math.min(n, 3) * 0.12);
            n++;
            obs.unobserve(entry.target);
          }
        });
      },
      { rootMargin: "0px 0px -8% 0px", threshold: 0.06 }
    );
    reveals.forEach(function (el) {
      revObs.observe(el);
    });

    // Safety net: anything in/above the viewport (e.g. deep-link to #about,
    // or IO not re-firing after a programmatic hash jump) shows at once.
    var sweep = function () {
      var vh = window.innerHeight || document.documentElement.clientHeight;
      reveals.forEach(function (el) {
        if (el.classList.contains("in")) return;
        if (el.getBoundingClientRect().top < vh * 0.92) {
          show(el);
          revObs.unobserve(el);
        }
      });
    };
    sweep();
    window.addEventListener("load", sweep);
    window.addEventListener("hashchange", function () {
      setTimeout(sweep, 60);
    });
  }

  /* ---- Portrait scanner sweep trigger -----------------------------------
     The scan + AUTHORIZED is its own trigger, NOT the generic .reveal `.in`
     class: that class is also applied by the safety-net sweep() above to
     anything already scrolled past, which would burn the animation off-screen.
     We want the sweep to play only when you actually LAND on About — arriving
     there and stopping, from any direction (scrolling down, scrolling up, or a
     nav-anchor click) — NOT while merely passing through it on the way to
     Contact. So instead of firing the instant the frame crosses a visibility
     threshold, we wait for scrolling to SETTLE and then check whether the
     portrait is parked in the viewport (straddling its vertical middle, or
     mostly on screen). ONCE-PER-LOAD: after it plays we stop listening; a
     refresh / new page load arms it again. */
  var aboutGrid = document.querySelector(".about__grid");
  if (aboutGrid) {
    var portrait = aboutGrid.querySelector(".portrait") || aboutGrid;

    // Arm the soft-focus immediately so the portrait is already blurred when it
    // scrolls into view; the scan (on landing) resolves it to sharp. CSS gates
    // the blur to no-reduced-motion, and no-JS never arms it — both stay crisp.
    aboutGrid.classList.add("scan-armed");

    var landed = function () {
      var r = portrait.getBoundingClientRect();
      var vh = window.innerHeight || document.documentElement.clientHeight;
      if (r.height === 0) return false;
      var mid = vh / 2;
      // Parked here if the portrait straddles the viewport's middle, or at
      // least half of it (capped to viewport height) is on screen.
      var onScreen = Math.min(r.bottom, vh) - Math.max(r.top, 0);
      var ratio = onScreen / Math.min(r.height, vh);
      return (r.top <= mid && r.bottom >= mid) || ratio >= 0.5;
    };

    var fire = function () {
      aboutGrid.classList.add("scanned");
      window.removeEventListener("scroll", onScanScroll);
      window.removeEventListener("resize", onScanScroll);
      // Lock the scan in after it has played once, so the focus blur never
      // re-fires — switching theme swaps the per-theme photo via display, which
      // would otherwise restart the CSS focus animation on the newly shown <img>.
      setTimeout(function () {
        aboutGrid.classList.add("scan-complete");
        aboutGrid.classList.remove("scan-armed");
      }, 5200);
    };

    var settleTimer = null;
    var onScanScroll = function () {
      if (settleTimer) clearTimeout(settleTimer);
      // Fire only after scrolling has paused (~200ms) AND we ended up on About,
      // so a smooth-scroll/flick that passes through About never burns it.
      settleTimer = setTimeout(function () {
        if (landed()) fire();
      }, 200);
    };

    window.addEventListener("scroll", onScanScroll, { passive: true });
    window.addEventListener("resize", onScanScroll, { passive: true });
    // Cover the case where the page loads already parked on About (refresh
    // mid-page, or a #about deep link) — no scroll event would fire otherwise.
    onScanScroll();
  }

  /* ---- Home Blog band: fit "View all posts" on short screens -----------
     ⭐ HIS CALL, 2026-11-26: landing on the Blog section should show the
     button without scrolling. When the two cards sit side by side and the
     band would run past the bottom of the screen, trim the card images
     (never below 110px) by exactly the overflow. Tall screens keep 16:10.
     2026-12-15: the fit now runs to the bottom of the whole CTA block (the
     Technology / Perfumery links under the button), and also covers STACKED
     cards (iPad Pro 13 upright, sidebar showing, 557px column): there the
     overflow is shared between the cards, and nothing is trimmed unless each
     photo can stay at least 180px tall — so phones are still left alone. */
  var blogBand = document.getElementById("blog");
  var blogCards = blogBand && blogBand.querySelector(".cards");
  var blogBtn = blogBand && blogBand.querySelector(".section__cta");
  if (blogCards && blogBtn) {
    /* Cards loaded into the sliding row must not make it taller than the
       cards the page opened with, or the button would move while reading.
       One with a longer title drops excerpt lines until it fits. */
    var clampRail = function () {
      if (!blogBand.classList.contains("is-rail")) return;
      var cards = Array.prototype.slice.call(blogCards.querySelectorAll(".card:not(.card--end)"));
      var first = parseInt(getComputedStyle(blogCards).getPropertyValue("--rail-n"), 10) || 3;
      cards.forEach(function (c) {
        c.querySelector(".card__excerpt").style.removeProperty("--lines");
      });
      blogCards.classList.add("is-measuring");
      var row = Math.max.apply(null, cards.slice(0, first).map(function (c) { return c.offsetHeight; }));
      cards.slice(first).forEach(function (c) {
        var text = c.querySelector(".card__excerpt");
        for (var n = 4; n > 0 && c.offsetHeight > row; n--) text.style.setProperty("--lines", n);
      });
      blogCards.classList.remove("is-measuring");
    };
    var fitBlog = function () {
      blogBand.classList.remove("is-fitted");
      clampRail();
      var media = blogCards.querySelector(".card__media");
      if (!media) return;
      var cols = getComputedStyle(blogCards).gridTemplateColumns.split(" ").length;
      var shown = Array.prototype.filter.call(blogCards.children, function (c) {
        return c.offsetParent !== null;
      }).length;
      var rows = blogBand.classList.contains("is-rail") ? 1 : Math.max(1, Math.ceil(shown / cols));
      var floor = rows > 1 ? 180 : 110;
      var bar = document.querySelector(".topbar");
      var barH = bar && getComputedStyle(bar).display !== "none" ? bar.offsetHeight : 0;
      var room = window.innerHeight - barH;
      var overflow = function () {
        // 24px breathing room under the button.
        return blogBtn.getBoundingClientRect().bottom - blogBand.getBoundingClientRect().top + 24 - room;
      };
      if (overflow() <= 0) return;
      // Fitted mode also tightens the heading gap (CSS); measure again with it
      // on and the images still at full height, then trim by what is left.
      var natural = media.offsetHeight;
      // Stacked cards: only fit when every photo can keep the floor height.
      if (rows > 1 && natural - Math.ceil(overflow() / rows) < floor) return;
      blogBand.style.setProperty("--card-media-h", natural + "px");
      blogBand.classList.add("is-fitted");
      var over = overflow();
      if (over <= 0) return;
      blogBand.style.setProperty("--card-media-h", Math.max(floor, Math.floor(natural - Math.ceil(over / rows) - 1)) + "px");
    };
    var fitTimer = null;
    window.addEventListener("resize", function () {
      clearTimeout(fitTimer);
      fitTimer = setTimeout(fitBlog, 120);
    });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitBlog);
    fitBlog();

    /* ---- The sliding row (wherever cards sit side by side) --------------
       Arrows, trackpad swipe, or the arrow keys on a focused card. Cards come
       three at a time from inc/blog-rail.php, always one screenful ahead. It
       never moves by itself. */
    var railTotal = parseInt(blogCards.getAttribute("data-total"), 10) || 0;
    var railPrev = blogBand.querySelector("[data-rail='prev']");
    var railNext = blogBand.querySelector("[data-rail='next']");
    var printed = blogCards.children.length;
    if (railTotal > printed && railPrev && railNext && window.fetch && window.ResizeObserver && window.IntersectionObserver) {
      var railPage = 1;
      var railSeen = false;    // the band has been near the screen
      var railDone = false;    // every post is in, end card added
      var railLoading = null;
      var railRaf = 0;
      var railGoal = 0;

      var isRail = function () { return blogBand.classList.contains("is-rail"); };
      var railCols = function () {
        return parseInt(getComputedStyle(blogCards).getPropertyValue("--rail-n"), 10) || 3;
      };
      var railStep = function () {
        return blogCards.children[1].offsetLeft - blogCards.children[0].offsetLeft;
      };
      var railMax = function () { return blogCards.scrollWidth - blogCards.clientWidth; };

      var addCards = function (nodes) {
        nodes.forEach(function (n) {
          n.setAttribute("data-rail-added", "");
          blogCards.appendChild(n);
        });
      };
      var railEnd = function () {
        railDone = true;
        addCards([document.getElementById("blog-rail-end").content.firstElementChild.cloneNode(true)]);
      };
      var railLoad = function () {
        if (railDone) return Promise.resolve();
        if (railLoading) return railLoading;
        var url = new URL(blogCards.getAttribute("data-src"), location.href);
        url.searchParams.set("page", railPage + 1);
        railLoading = fetch(url)
          .then(function (r) {
            if (!r.ok) throw new Error(r.status);
            return r.json();
          })
          .then(function (data) {
            var box = document.createElement("template");
            box.innerHTML = data.html;
            railPage++;
            // A post published since this page was cached shifts the batches
            // by one; skip any card that is already here.
            addCards(Array.prototype.filter.call(box.content.children, function (n) {
              var id = /\bpost-\d+\b/.exec(n.className);
              return !id || !blogCards.querySelector("." + id[0]);
            }));
            if (railPage * printed >= railTotal) railEnd();
          })
          // Failed: end the row here; the end card leads to the Blog page.
          .catch(railEnd)
          .then(function () {
            railLoading = null;
            fitBlog();
            railSync();
          });
        return railLoading;
      };

      var railSync = function () {
        if (!isRail()) return;
        var left = blogCards.scrollLeft;
        railPrev.setAttribute("aria-disabled", String(left < 2));
        railNext.setAttribute("aria-disabled", String(railDone && left > railMax() - 2));
        // Keep one screenful ready beyond what is showing.
        if (railSeen && !railDone && railMax() - left < railCols() * railStep() - 2) railLoad();
      };

      var railStop = function () {
        if (!railRaf) return;
        cancelAnimationFrame(railRaf);
        railRaf = 0;
        blogCards.classList.remove("is-gliding");
      };
      var railGlide = function (to) {
        var from = blogCards.scrollLeft;
        railStop();
        railGoal = to = Math.max(0, Math.min(railMax(), to));
        if (reduceMotion || Math.abs(to - from) < 2) {
          blogCards.scrollLeft = to;
          return;
        }
        // Same soft curve as the section glide above; snapping waits.
        var start = null;
        blogCards.classList.add("is-gliding");
        var tick = function (now) {
          if (start === null) start = now;
          var t = Math.min(1, (now - start) / 700);
          blogCards.scrollLeft = from + (to - from) * (1 - Math.cos(Math.PI * t)) / 2;
          if (t < 1) railRaf = requestAnimationFrame(tick);
          else railStop();
        };
        railRaf = requestAnimationFrame(tick);
      };
      var railGo = function (dir) {
        var step = railStep();
        var base = railRaf ? railGoal : blogCards.scrollLeft;
        var to = (Math.round(base / step) + dir * railCols()) * step;
        if (dir > 0 && !railDone && to > railMax() + 2) {
          railLoad().then(function () { if (isRail()) railGlide(to); });
        } else {
          railGlide(to);
        }
      };

      railPrev.addEventListener("click", function () { railGo(-1); });
      railNext.addEventListener("click", function () { railGo(1); });
      blogCards.addEventListener("keydown", function (e) {
        if (!isRail() || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
        if (e.key !== "ArrowLeft" && e.key !== "ArrowRight") return;
        e.preventDefault();
        railGo(e.key === "ArrowRight" ? 1 : -1);
      });
      ["wheel", "touchstart"].forEach(function (t) {
        blogCards.addEventListener(t, railStop, { passive: true });
      });
      var railTick = 0;
      blogCards.addEventListener("scroll", function () {
        if (railTick) return;
        railTick = requestAnimationFrame(function () { railTick = 0; railSync(); });
      }, { passive: true });

      var railWidth = -1;
      new ResizeObserver(function () {
        var w = blogCards.clientWidth - (isRail() ? 2 : 0); // its 1px side padding
        if (w === railWidth) return;   // height changes are our own doing
        railWidth = w;
        railStop();
        blogBand.classList.toggle("is-rail", w >= 584);
        fitBlog();
        railSync();
      }).observe(blogCards);

      new IntersectionObserver(function (entries, obs) {
        if (!entries[0].isIntersecting) return;
        obs.disconnect();
        railSeen = true;
        railSync();
      }, { rootMargin: "200px 0px" }).observe(blogCards);
    }
  }

  /* ---- Footer seal: first-view glow flourish ----------------------------
     The seal is always visible at its resting glow. The first time it's dwelt
     on — in view, mostly on screen, for ~1s of settled attention — its glow
     swells smoothly to a bright sci-fi bloom and eases back down to rest. The
     observer then disconnects so it plays just once this load (a refresh
     re-arms it). Purely additive: no fade-in, no hidden state — the seal sits
     at rest before and after, so it can never be left invisible. Skipped for
     reduced-motion and no-JS (both just see the resting seal).
     ⭐ HIS CALL, 2026-11-26: landing page only (body.home). Every other page
     shows the seal at rest; the hover word swap below is unaffected. */
  var seal = document.querySelector(".site-footer__seal");
  if (seal && !reduceMotion && document.body.classList.contains("home") && "IntersectionObserver" in window) {
    var sealDwell = null;
    var sealObs = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting && entry.intersectionRatio >= 0.55) {
            // On screen — wait out a ~1s dwell before swelling the glow.
            if (!sealDwell) {
              sealDwell = setTimeout(function () {
                seal.classList.add("site-footer__seal--lit");
                sealObs.disconnect();
              }, 1000);
            }
          } else if (sealDwell) {
            // Scrolled away before settling — cancel; arm again next time.
            clearTimeout(sealDwell);
            sealDwell = null;
          }
        });
      },
      { threshold: [0, 0.55, 1] }
    );
    sealObs.observe(seal);
  }

  /* ---- Footer seal: hover reveal -----------------------------------------
     At rest the seal shows its real engraving (CODE / SNIFF / EAT / SLEEP),
     sitting square. Pointing at or focusing it fades the words over to WRONG
     TURN across the top and DON'T CLICK across the bottom. Leaving fades them
     back. Independent of the first-view bloom (which animates glow). */
  var sealLink = seal && document.querySelector(".site-footer__seal-link");
  if (seal && sealLink) {
    var sealWords = seal.querySelectorAll(".site-footer__seal-text textPath"); // N, E, S, W
    var restWords = ["CODE", "SNIFF", "EAT", "SLEEP"];
    // On hover the two phrases ride the top and bottom arcs (sides cleared), so
    // they read upright and in order.
    var hoverWords = ["WRONG TURN", "", "DON’T CLICK", ""];
    var setSealWords = function (words) {
      for (var i = 0; i < sealWords.length; i++) {
        if (words[i] !== undefined) sealWords[i].textContent = words[i];
      }
    };
    // Fade words + arrows out together, swap while hidden, fade back in (CSS
    // owns the timing: 0.2s out, 0.34s in). Only a real change of state starts
    // a swap: pointerenter followed by the click's focusin used to restart it
    // and flicker. A quick in-out keeps only the latest target. Reduced motion
    // swaps instantly.
    var SWAP_MS = 200;
    var swapTimer = null;
    var sealHoverShown = false; // what the seal is showing (or swapping to)
    var showState = function (hover) {
      if (hover === sealHoverShown) return;
      sealHoverShown = hover;
      var apply = function () {
        setSealWords(hover ? hoverWords : restWords);
        seal.classList.toggle("is-hover", hover);
      };
      if (reduceMotion) {
        apply();
        return;
      }
      clearTimeout(swapTimer);
      seal.classList.add("is-swapping");
      swapTimer = setTimeout(function () {
        apply();
        seal.classList.remove("is-swapping");
      }, SWAP_MS);
    };

    // Hover OR keyboard focus shows the message; it returns to rest only once
    // both are gone.
    var pointerIn = false;
    var focusIn = false;
    var sync = function () {
      showState(pointerIn || focusIn);
    };
    var enter = function () { pointerIn = true; sync(); };
    var leave = function () { pointerIn = false; sync(); };
    sealLink.addEventListener("focusin", function () { focusIn = true; sync(); });
    sealLink.addEventListener("focusout", function () { focusIn = false; sync(); });
    sealLink.addEventListener("pointerenter", enter);
    sealLink.addEventListener("pointerleave", leave);

    // Not a crawlable <a href> (bots would follow it to the 404). Navigate on
    // activation instead — resolves to <origin>/wrong-turn, which 404s into the
    // "lost in the woods" page.
    var go = function () {
      window.location.href = "/wrong-turn";
    };
    sealLink.addEventListener("click", go);
    sealLink.addEventListener("keydown", function (e) {
      if (e.key === "Enter" || e.key === " " || e.key === "Spacebar") {
        e.preventDefault();
        go();
      }
    });
  }

  /* ---- Scroll progress + back-to-top ------------------------------------- */
  var bar = document.querySelector(".scroll-progress");
  var toTop = document.querySelector(".to-top");
  var ticking = false;

  function onScroll() {
    var st = window.scrollY || document.documentElement.scrollTop;
    var h =
      document.documentElement.scrollHeight -
      document.documentElement.clientHeight;
    var p = h > 0 ? st / h : 0;
    if (bar) bar.style.transform = "scaleX(" + p.toFixed(4) + ")";
    if (toTop) {
      toTop.classList.toggle("is-visible", st > 600);
      // Same scroll fraction drives the button's circular progress ring (CSS).
      toTop.style.setProperty("--p", p.toFixed(4));
    }
    ticking = false;
  }
  window.addEventListener(
    "scroll",
    function () {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(onScroll);
      }
    },
    { passive: true }
  );
  onScroll();

  if (toTop) {
    toTop.addEventListener("click", function () {
      window.scrollTo({
        top: 0,
        behavior: reduceMotion ? "auto" : "smooth",
      });
    });
  }

  /* ---- Word/quote rotators (About heading + fragrance quote) ------------- */
  function cycle(container, interval) {
    var items = container.querySelectorAll("b");
    if (items.length < 2) return;
    var idx = 0;
    items.forEach(function (el, i) {
      el.classList.toggle("on", i === 0);
    });
    setInterval(function () {
      items[idx].classList.remove("on");
      idx = (idx + 1) % items.length;
      items[idx].classList.add("on");
    }, interval);
  }
  document.querySelectorAll(".rotator-quote").forEach(function (el) {
    cycle(el, 4200);
  });

  /* ---- Phone + email reveal ----------------------------------------------
     Numbers and addresses live base64-encoded in `data-p` / `data-m` so the
     raw HTML carries no `tel:` prefix, no continuous digit run and no `@` for
     regex harvesters. JS decodes and writes the visible text and the href.

     Takes a root so it can run again over content the drawer injects — same
     problem the subscribe copy button solves with delegation above, except a
     one-shot DOM transform can't be delegated, so it gets re-run instead.

     This is also why contact addresses must stay encoded in the markup rather
     than written as a plain mailto:. A literal one gets rewritten at the edge
     by Cloudflare's Email Address Obfuscation into [email protected], and
     CF's decoder is one-shot over the initial DOM with no way to re-run it —
     so it would break in the drawer permanently. Encoded here, Cloudflare
     finds nothing to rewrite and this stays in charge. */
  function revealContacts(root) {
    var scope = root || document;

    scope.querySelectorAll("a.js-tel").forEach(function (a) {
      var enc = a.getAttribute("data-p");
      if (!enc) return;
      var pretty;
      try { pretty = atob(enc); } catch (e) { return; }
      a.setAttribute("href", "tel:" + pretty.replace(/\s+/g, ""));
      a.setAttribute("aria-label", pretty);
      a.textContent = pretty;
    });

    scope.querySelectorAll("a.js-mail").forEach(function (a) {
      var enc = a.getAttribute("data-m");
      if (!enc) return;
      var addr;
      try { addr = atob(enc); } catch (e) { return; }
      a.setAttribute("href", "mailto:" + addr);
      a.setAttribute("aria-label", addr);
      a.textContent = addr;
    });
  }
  revealContacts(document);

  /* ---- Office availability live tick -------------------------------------
     The status is rendered correct server-side; this just keeps it honest if
     the page stays open across an open/close boundary. Reads the schedule from
     data-* and evaluates "now" in the office timezone via Intl, so it doesn't
     depend on the visitor's own clock. Only the dot + primary label update —
     the schedule line and any reopen hint are left as the server set them. */
  var statusEl = document.querySelector(".contact__status[data-tz]");
  if (statusEl) {
    var stTz = statusEl.getAttribute("data-tz");
    var stOpen = parseInt(statusEl.getAttribute("data-open"), 10);
    var stClose = parseInt(statusEl.getAttribute("data-close"), 10);
    var stTextEl = statusEl.querySelector(".contact__status-text");
    var stLabelOpen = statusEl.getAttribute("data-label-open") || "Available now";
    var stLabelAway = statusEl.getAttribute("data-label-away") || "Away";
    var stLabelHoliday = statusEl.getAttribute("data-label-holiday") || "Holiday";
    var stHolidays = (statusEl.getAttribute("data-holidays") || "")
      .split(",").filter(Boolean);
    var stWeekdays = ["Mon", "Tue", "Wed", "Thu", "Fri"];
    var officeState = function () {
      var parts = new Intl.DateTimeFormat("en-US", {
        timeZone: stTz, weekday: "short", year: "numeric", month: "2-digit",
        day: "2-digit", hour: "2-digit", minute: "2-digit", hour12: false
      }).formatToParts(new Date());
      var m = {};
      parts.forEach(function (p) { m[p.type] = p.value; });
      var ymd = m.year + "-" + m.month + "-" + m.day;
      var holiday = stHolidays.indexOf(ymd) !== -1;
      var mins = (parseInt(m.hour, 10) % 24) * 60 + parseInt(m.minute, 10);
      var inHours = stWeekdays.indexOf(m.weekday) !== -1 && !holiday &&
        mins >= stOpen * 60 && mins < stClose * 60;
      return { open: inHours, holiday: holiday };
    };
    var stTick = function () {
      var s = officeState();
      statusEl.classList.toggle("is-open", s.open);
      statusEl.classList.toggle("is-closed", !s.open);
      if (stTextEl) {
        stTextEl.textContent = s.open ? stLabelOpen
          : (s.holiday ? stLabelHoliday : stLabelAway);
      }
    };
    stTick();
    // Recompute every minute for an open tab, and immediately whenever the page
    // is shown again — background tabs get their timers throttled, so this keeps
    // someone who left the page open across closing time from seeing a stale
    // "Available now" when they return.
    setInterval(stTick, 60000);
    document.addEventListener("visibilitychange", function () {
      if (document.visibilityState === "visible") stTick();
    });
  }

  /* ---- Copy button on code blocks --------------------------------------- */
  /* Adds a "Copy" button to every <pre> inside post content. Uses the
     Clipboard API with a textarea fallback for legacy/insecure contexts. */
  var copyIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>';
  var checkIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5l4 4L19 7"/></svg>';

  function fallbackCopy(text) {
    var ta = document.createElement("textarea");
    ta.value = text;
    ta.setAttribute("readonly", "");
    ta.style.cssText = "position:fixed;top:-1000px;left:0;opacity:0;";
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand("copy"); } catch (e) {}
    document.body.removeChild(ta);
    return ok;
  }

  document.querySelectorAll(".prose pre").forEach(function (pre) {
    if (pre.parentElement && pre.parentElement.classList.contains("code-wrap")) return;

    /* The button is a SIBLING of <pre>, never a child. Plugins that re-render
       code blocks (SyntaxHighlighter) re-serialise the <pre>'s contents; a
       button living inside it gets escaped and printed as a line of code. */
    var wrap = document.createElement("div");
    wrap.className = "code-wrap";
    pre.parentNode.insertBefore(wrap, pre);
    wrap.appendChild(pre);

    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "copy-btn";
    btn.setAttribute("aria-label", "Copy code to clipboard");
    btn.innerHTML = copyIcon + "<span>Copy</span>";
    wrap.appendChild(btn);

    btn.addEventListener("click", function (e) {
      e.preventDefault();
      var text = pre.textContent.replace(/\s+$/, "");

      var done = function (ok) {
        btn.innerHTML = (ok ? checkIcon : copyIcon) +
          "<span>" + (ok ? "Copied" : "Failed") + "</span>";
        btn.classList.toggle("is-copied", ok);
        setTimeout(function () {
          btn.innerHTML = copyIcon + "<span>Copy</span>";
          btn.classList.remove("is-copied");
        }, 1800);
      };

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(
          function () { done(true); },
          function () { done(fallbackCopy(text)); }
        );
      } else {
        done(fallbackCopy(text));
      }
    });
  });

  /* ---- Distraction-free reading mode (single posts only). Injects a toggle
     that hides the sidebars/chrome and drops into a clean, centred reading
     column. Preference is remembered in localStorage; Esc exits. ------------- */
  if (body.classList.contains("single")) {
    var FOCUS_KEY = "the-alpha-focus";
    var eyeIcon =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" ' +
      'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>' +
      '<circle cx="12" cy="12" r="3"/></svg>';
    var focusBtn = document.createElement("button");
    focusBtn.type = "button";
    focusBtn.className = "focus-toggle";

    function renderFocus(on) {
      focusBtn.setAttribute("aria-pressed", on ? "true" : "false");
      focusBtn.setAttribute(
        "aria-label",
        on ? "Exit distraction-free reading" : "Distraction-free reading"
      );
      focusBtn.innerHTML = eyeIcon + "<span>" + (on ? "Exit" : "Focus") + "</span>";
    }
    function setFocus(on) {
      body.classList.toggle("reading-focus", on);
      try { localStorage.setItem(FOCUS_KEY, on ? "1" : "0"); } catch (e) {}
      renderFocus(on);
    }

    var startOn = false;
    try { startOn = localStorage.getItem(FOCUS_KEY) === "1"; } catch (e) {}
    if (startOn) { body.classList.add("reading-focus"); }
    renderFocus(startOn);

    focusBtn.addEventListener("click", function () {
      setFocus(!body.classList.contains("reading-focus"));
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && body.classList.contains("reading-focus")) {
        setFocus(false);
      }
    });
    /* Sit inline at the end of the post-meta row (contextual); fall back to the
       body if that row isn't present. */
    var metaRow = document.querySelector(".post-meta-single");
    (metaRow || body).appendChild(focusBtn);
  }

  /* ---- Search forms: no empty searches ----------------------------------
     Covers the theme's forms and the core Search block (which always prints
     `required`). Turns off the browser's past-searches dropdown, drops `required` so the browser's own "Please fill out this
     field" bubble and hover tooltip never show; instead the arrow is disabled
     while the box is empty. A disabled submit button also stops Enter
     (implicit submission), and the submit guard catches spaces-only text.
     Without JS the forms still work, they just allow an empty search. */
  document.querySelectorAll('form[role="search"], form.wp-block-search').forEach(function (form) {
    var field = form.querySelector('input[name="s"]');
    var submit = form.querySelector('button[type="submit"], button:not([type]), .wp-block-search__button');
    if (!field) return;
    field.removeAttribute("required");
    field.setAttribute("autocomplete", "off"); // no browser history dropdown (the core block has no setting for it)
    var isEmpty = function () { return !field.value.trim(); };
    var sync = function () { if (submit) submit.disabled = isEmpty(); };
    field.addEventListener("input", sync);
    window.addEventListener("pageshow", sync); // back/forward cache restores old text
    sync();
    form.addEventListener("submit", function (e) {
      if (isEmpty()) { e.preventDefault(); field.focus(); }
    });
  });

  /* ---- Subscribe feed-URL copy button -----------------------------------
     Delegated on document so it works both on the /subscribe/ page and when
     that page's content is loaded into the footer drawer (injected HTML never
     runs its own inline <script>). */
  document.addEventListener("click", function (e) {
    var btn = e.target.closest && e.target.closest(".subscribe__copy");
    if (!btn) return;
    var row = btn.closest(".subscribe__feed-row");
    var field = row
      ? row.querySelector(".subscribe__feed-url")
      : document.querySelector(btn.getAttribute("data-copy-target"));
    if (!field) return;
    var text = field.textContent.trim();
    var label = btn.querySelector(".subscribe__copy-label");
    var orig = label ? label.textContent : "Copy";
    var copied = btn.getAttribute("data-copied-label") || "Copied";
    var done = function (ok) {
      if (label && ok) label.textContent = copied;
      btn.classList.toggle("is-copied", ok);
      setTimeout(function () {
        if (label) label.textContent = orig;
        btn.classList.remove("is-copied");
      }, 1600);
    };
    // Highlight the URL so the visitor sees what was copied.
    var sel = window.getSelection && window.getSelection();
    if (sel) {
      var range = document.createRange();
      range.selectNodeContents(field);
      sel.removeAllRanges();
      sel.addRange(range);
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(
        function () { done(true); },
        function () { done(fallbackCopy(text)); }
      );
    } else {
      done(fallbackCopy(text));
    }
  });

  /* ---- Slide-in drawer for Terms / Subscribe -----------------------------
     The drawer is pure URL-hash state, just like the #home/#about section nav:
     #terms / #subscribe open the matching drawer, anything else closes it, and
     `hashchange` drives the whole thing. A click sets the hash; closing is
     history.back() (so the previous hash, e.g. #about, comes back for free).
     The link href stays the real /terms/ page — the no-JS fallback, and the
     way out when a load fails; the content itself comes from the page's REST
     address (data-drawer-src) where the link carries one, else from the href
     as HTML (see read()). Adds focus trap, Esc, scrim, scroll-lock, and a
     graceful fallback to the real page if the fetch fails. */
  (function initDrawer() {
    var triggers = Array.prototype.slice.call(
      document.querySelectorAll("[data-drawer]")
    );
    var drawer = document.getElementById("site-drawer");
    if (!triggers.length || !drawer) return;

    var panel = drawer.querySelector(".drawer__panel");
    var titleEl = drawer.querySelector(".drawer__title");
    var contentEl = drawer.querySelector(".drawer__content");
    var scrollEl = drawer.querySelector(".drawer__scroll");
    var inertEls = [
      document.querySelector(".layout"),
      document.querySelector(".site-footer"),
      document.querySelector(".to-top")
    ].filter(Boolean);

    // The drawer is pure hash state, exactly like the #home/#about/#contact
    // section nav: the hash decides what's open, hashchange drives it, and
    // closing is just history.back() — which returns to whatever hash was there
    // before (e.g. #about) on its own. No bespoke history bookkeeping.
    var isOpen = false;
    var lastFocus = null;
    var closing = false; // guards against a double history.back() (e.g. Esc×2)
    var reqId = 0;

    // The last path segment of a URL, lower-cased: "/terms/" → "terms". Pairs a
    // trigger with its hash so #terms ↔ the /terms/ link.
    function slugOf(href) {
      return href
        .replace(/[?#].*$/, "")
        .replace(/\/+$/, "")
        .split("/")
        .pop()
        .toLowerCase();
    }

    // Map the current URL hash (#terms) to the matching trigger, or null.
    function triggerForHash() {
      var h = location.hash.replace(/^#/, "").toLowerCase();
      if (!h) return null;
      for (var i = 0; i < triggers.length; i++) {
        if (slugOf(triggers[i].getAttribute("href")) === h) return triggers[i];
      }
      return null;
    }

    // Track the current input modality. We only return focus to the trigger
    // (which paints a focus ring) when the visitor is driving by keyboard —
    // where that ring is wanted. After a mouse/touch close, restoring focus
    // would flash an unwanted ring on the footer link, so we skip it.
    var keyboardMode = false;
    document.addEventListener("keydown", function () { keyboardMode = true; }, true);
    document.addEventListener("pointerdown", function () { keyboardMode = false; }, true);

    function setInert(on) {
      inertEls.forEach(function (el) {
        if (on) el.setAttribute("inert", "");
        else el.removeAttribute("inert");
      });
    }

    function focusables() {
      return Array.prototype.slice
        .call(
          panel.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'
          )
        )
        .filter(function (el) {
          return el.offsetWidth || el.offsetHeight || el === document.activeElement;
        });
    }

    // A REST-rendered title ("Terms &amp; Conditions") as plain text.
    function textOf(html) {
      return html
        ? new DOMParser().parseFromString(html, "text/html").body.textContent.trim()
        : "";
    }

    // Read a page's title and body. Two sources, chosen by the trigger:
    //  - data-drawer-src, the page's REST address, for a page whose content is
    //    its post content (Terms, Privacy). /terms can't be fetched as HTML:
    //    the retired-page redirect answers with a 301 that both caches in
    //    front of the site keep for hours, and no request header gets past a
    //    cached answer — so after any bot's visit, an anonymous visitor's
    //    drawer used to land on the homepage with nothing to show. REST is
    //    never cached here (see the_alpha_drawer_src()).
    //  - the page's own URL as HTML otherwise (Subscribe — its body is
    //    template markup no API carries, and nothing redirects it).
    function read(src, href) {
      if (src) {
        return fetch(src, {
          credentials: "same-origin",
          headers: { Accept: "application/json" }
        })
          .then(function (r) {
            if (!r.ok) throw new Error("HTTP " + r.status);
            return r.json();
          })
          .then(function (page) {
            var html = page && page.content && page.content.rendered;
            if (!html) throw new Error("No content");
            return { title: textOf(page.title && page.title.rendered), html: html };
          });
      }
      return fetch(href, { credentials: "same-origin" })
        .then(function (r) {
          if (!r.ok) throw new Error("HTTP " + r.status);
          return r.text();
        })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, "text/html");
          var article = doc.querySelector(".content-grid .entry");
          var bodyEl = doc.querySelector(".content-grid .prose");
          var titleSrc = doc.querySelector(".page-title");
          if (!bodyEl) throw new Error("No content");
          return {
            title: titleSrc ? titleSrc.textContent.trim() : "",
            html: bodyEl.innerHTML,
            subscribe: !!(article && article.classList.contains("subscribe"))
          };
        });
    }

    function load(src, href, fallbackTitle) {
      var id = ++reqId;
      drawer.classList.add("is-loading");
      panel.setAttribute("aria-busy", "true");
      contentEl.className = "drawer__content prose";
      contentEl.innerHTML = "";
      titleEl.textContent = fallbackTitle || "";
      read(src, href)
        .then(function (page) {
          if (id !== reqId) return; // a newer open() superseded this load
          titleEl.textContent = page.title || fallbackTitle || "";
          // Carry the page-specific class (e.g. .subscribe) so its scoped
          // styles apply; .drawer__content.subscribe neutralises the page's
          // full-height centring (see main.css).
          if (page.subscribe) {
            contentEl.classList.add("subscribe");
          }
          contentEl.innerHTML = page.html;
          // Injected markup missed the load-time pass, so decode any encoded
          // phone/email links this page brought with it.
          revealContacts(contentEl);
          drawer.classList.remove("is-loading");
          panel.removeAttribute("aria-busy");
          scrollEl.scrollTop = 0;
        })
        .catch(function () {
          if (id !== reqId) return;
          drawer.classList.remove("is-loading");
          panel.removeAttribute("aria-busy");
          var link = document.createElement("p");
          var a = document.createElement("a");
          a.href = href;
          a.textContent = "Open the page →";
          link.appendChild(document.createTextNode("Couldn’t load this here. "));
          link.appendChild(a);
          contentEl.appendChild(link);
        });
    }

    // Fetch + show the page named by a trigger; opens the panel if needed, or
    // just swaps the content when already open.
    function show(trigger) {
      if (!isOpen) {
        isOpen = true;
        closing = false;
        lastFocus = trigger || document.activeElement;
        drawer.hidden = false;
        void drawer.offsetWidth; // reflow so the open transition runs
        drawer.classList.add("is-open");
        body.classList.add("drawer-open");
        setInert(true);
      }
      load(
        trigger.getAttribute("data-drawer-src"),
        trigger.getAttribute("href"),
        trigger.textContent.trim()
      );
      requestAnimationFrame(function () { panel.focus(); });
    }

    function closeUI() {
      if (!isOpen) return;
      isOpen = false;
      closing = false;
      drawer.classList.remove("is-open");
      body.classList.remove("drawer-open");
      setInert(false);
      var hide = function () { drawer.hidden = true; };
      if (reduceMotion) {
        hide();
      } else {
        var done = false;
        var fin = function () {
          if (done) return;
          done = true;
          hide();
        };
        panel.addEventListener("transitionend", fin, { once: true });
        setTimeout(fin, 420); // fallback if transitionend doesn't fire
      }
      // Return focus to the trigger for keyboard users; for mouse/touch the
      // hidden panel drops focus to the body on its own, so no ring flashes on
      // the footer link.
      if (keyboardMode && lastFocus && document.contains(lastFocus)) {
        lastFocus.focus();
      }
    }

    // The drawer's open state mirrors the hash: #terms/#subscribe → that drawer,
    // anything else → closed. Driven by load, click (below), and hashchange.
    function applyHash() {
      var t = triggerForHash();
      if (t) show(t);
      else if (isOpen) closeUI();
    }

    // Close = go back one entry. Whatever hash preceded the drawer (e.g. #about,
    // or nothing) is restored by the browser; the resulting hashchange closes
    // the UI. `closing` stops a repeated Esc/click from popping twice.
    function requestClose() {
      if (!isOpen || closing) return;
      closing = true;
      history.back();
    }

    triggers.forEach(function (a) {
      a.addEventListener("click", function (e) {
        // Let modified / non-primary clicks navigate to the real page (new tab).
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button) return;
        var slug = slugOf(a.getAttribute("href"));
        if (!slug) return; // can't derive a slug → let it navigate
        e.preventDefault();
        if (isOpen) {
          // Already open — swap in place without stacking a history entry.
          if (history.replaceState) history.replaceState(null, "", "#" + slug);
          applyHash();
        } else if (location.hash.replace(/^#/, "").toLowerCase() === slug) {
          applyHash(); // hash already matches but closed → open
        } else {
          location.hash = slug; // pushes an entry; hashchange opens the drawer
        }
      });
    });

    drawer.addEventListener("click", function (e) {
      if (e.target.closest("[data-drawer-close]")) requestClose();
    });

    document.addEventListener("keydown", function (e) {
      if (!isOpen) return;
      if (e.key === "Escape") {
        e.preventDefault();
        requestClose();
        return;
      }
      if (e.key === "Tab") {
        var f = focusables();
        if (!f.length) {
          e.preventDefault();
          panel.focus();
          return;
        }
        var first = f[0];
        var last = f[f.length - 1];
        var active = document.activeElement;
        if (e.shiftKey && (active === first || active === panel)) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && active === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });

    window.addEventListener("hashchange", applyHash);

    // A shared/deep-link #terms URL (e.g. heera.it/#terms) opens the drawer over
    // whatever page loaded. If that hash is the very first history entry, slip a
    // hash-free entry in behind it so closing (Back) returns to the page instead
    // of leaving the site.
    if (triggerForHash()) {
      if (history.replaceState) {
        var h = location.hash;
        history.replaceState(null, "", location.pathname + location.search);
        history.pushState(null, "", h);
      }
      applyHash();
    }
  })();

  /* ---- Blog sidebar: pinned by whichever end you scroll toward -----------
     .blog-aside sticks to the top of the viewport, which is right for a
     column shorter than the screen and wrong for a taller one: everything
     below the fold — the tag block here — could only be reached at the very
     end of the page, and letting the column scroll away instead leaves a
     blank rail beside a long post. So a tall column changes hands as you
     go: scrolling down it pins by its BOTTOM edge, so its tail stays in
     view; scrolling up it pins by its TOP, so Search comes back. Between
     the two it rides with the page from wherever it was, so a change of
     direction never makes it jump — the hand-over happens only at the
     moment the pinning edge reaches the viewport's. A column that fits is
     left to the stylesheet's plain sticky-top. */
  (function initAsideStick() {
    var aside = document.querySelector(".blog-aside");
    if (!aside) return;
    var mode = "top"; // top | bottom | free — how the column is currently held
    var lastY = window.pageYOffset;
    var ticking = false;
    var offset = function () { return 1.5 * parseFloat(getComputedStyle(root).fontSize); };
    var tall = function () { return aside.offsetHeight + offset() > window.innerHeight; };
    var hold = function (how, top) {
      mode = how;
      aside.style.position = how === "free" ? "relative" : "sticky";
      aside.style.top = top + "px";
    };
    var release = function () {
      mode = "top";
      aside.style.position = "";
      aside.style.top = "";
    };
    // Only while the column sits BESIDE the post. Where the layout stacks it
    // under the post (narrow windows), pinning offsets it by the whole post's
    // height and shoves it past the footer, leaving a blank band.
    var beside = function () {
      var first = aside.parentElement.firstElementChild;
      return first !== aside && aside.getBoundingClientRect().left > first.getBoundingClientRect().left + 1;
    };
    var update = function () {
      ticking = false;
      var y = window.pageYOffset;
      var down = y > lastY;
      lastY = y;
      if (!beside() || !tall()) { if (aside.style.position) release(); return; }
      var gap = offset();
      var rect = aside.getBoundingClientRect();
      var parentTop = aside.parentElement.getBoundingClientRect().top;
      if (down) {
        if (mode === "top") hold("free", rect.top - parentTop);          // let go; ride with the page
        else if (mode === "free" && rect.bottom <= window.innerHeight - gap)
          hold("bottom", window.innerHeight - aside.offsetHeight - gap);  // tail reached the bottom: pin it there
      } else {
        if (mode === "bottom") hold("free", rect.top - parentTop);       // let go; ride with the page
        else if (mode === "free" && rect.top >= gap) hold("top", gap);   // head reached the top: pin it there
      }
    };
    var onScroll = function () {
      if (!ticking) { ticking = true; requestAnimationFrame(update); }
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", function () { release(); lastY = window.pageYOffset; update(); });
    if ("ResizeObserver" in window) new ResizeObserver(function () { release(); update(); }).observe(aside);
    update();
  })();
})();
