
////////////////////////////////////////////////////////
// 390以下は同じ幅を固定 //
////////////////////////////////////////////////////////
document.addEventListener("DOMContentLoaded", function () {
  const viewport = document.querySelector('meta[name="viewport"]');

  function getViewportWidth() {
      if (window.visualViewport && window.visualViewport.width) {
          return window.visualViewport.width;
      }
      return window.innerWidth || document.documentElement.clientWidth;
  }

  function switchViewport() {
      if (!viewport) return;
      const value = getViewportWidth() <= 390
          ? 'width=390'
          : 'width=device-width,initial-scale=1';
      if (viewport.getAttribute('content') !== value) {
          viewport.setAttribute('content', value);
      }
  }
  if (viewport) {
      window.addEventListener('resize', switchViewport, false);
      switchViewport();
  }
});


const DRAWER_MAX_WIDTH = 599;

(function () {
  const header = document.querySelector(
    ".wp-site-blocks > .wp-block-template-part"
  );
  if (!header) return;

  const setHeaderHeight = () => {
    const cover = document.querySelector(
      ".is-frontend .wp-block-cover:has(.p-news)"
    );
    const headerH = cover
      ? cover.getBoundingClientRect().top + window.scrollY
      : header.offsetHeight;
    document.documentElement.style.setProperty(
      "--header-height",
      `${Math.max(0, headerH)}px`
    );
  };

  setHeaderHeight();
  window.addEventListener("resize", setHeaderHeight);
  window.addEventListener("load", setHeaderHeight);
})();

////////////////////////////////////////////////////////
// FV背景：1.webp〜5.webp を5秒ごとにクロスフェード
////////////////////////////////////////////////////////
(function () {
  const images = window.rakiFv && Array.isArray(window.rakiFv.images)
    ? window.rakiFv.images.filter(Boolean)
    : [];
  if (images.length < 2) return;

  const cover = document.querySelector(
    ".is-frontend .wp-block-cover:has(.p-news)"
  );
  if (!cover) return;

  const slider = document.createElement("ul");
  slider.className = "p-fv-slider";
  slider.setAttribute("aria-hidden", "true");

  images.forEach((src, index) => {
    const slide = document.createElement("li");
    slide.className = "p-fv-slider__slide" + (index === 0 ? " is-active" : "");

    const img = document.createElement("img");
    img.src = src;
    img.alt = "";
    img.decoding = "async";
    if (index === 0) {
      img.fetchPriority = "high";
    } else {
      img.loading = "lazy";
    }

    slide.appendChild(img);
    slider.appendChild(slide);
  });

  cover.insertBefore(slider, cover.firstChild);

  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    return;
  }

  const slides = Array.from(slider.children);
  const holdMs = 5000;
  const fadeMs = 2000;
  let current = 0;
  let stepTimer = null;

  slider.style.setProperty("--fv-fade", `${fadeMs}ms`);
  slides.forEach((slide) => {
    slide.style.transition = `opacity var(--fv-fade) cubic-bezier(0.45, 0, 0.55, 1)`;
  });

  const clearStepTimer = () => {
    if (stepTimer !== null) {
      window.clearTimeout(stepTimer);
      stepTimer = null;
    }
  };

  const advance = () => {
    const next = (current + 1) % slides.length;
    const currentSlide = slides[current];
    const nextSlide = slides[next];

    nextSlide.style.zIndex = "1";
    currentSlide.style.zIndex = "0";
    nextSlide.classList.add("is-active");
    currentSlide.classList.remove("is-active");
    current = next;

    clearStepTimer();
    stepTimer = window.setTimeout(advance, holdMs);
  };

  stepTimer = window.setTimeout(advance, holdMs);
})();

let lockedScrollY = 0;
let isScrollLocked = false;

const clearBodyScrollLockStyles = () => {
  document.body.style.position = "";
  document.body.style.top = "";
  document.body.style.left = "";
  document.body.style.right = "";
  document.body.style.width = "";
};

const lockBodyScroll = () => {
  if (isScrollLocked || window.innerWidth > DRAWER_MAX_WIDTH) return;
  lockedScrollY = window.scrollY;
  isScrollLocked = true;
  document.body.style.position = "fixed";
  document.body.style.top = `-${lockedScrollY}px`;
  document.body.style.left = "0";
  document.body.style.right = "0";
  document.body.style.width = "100%";
};

const unlockBodyScroll = (restorePosition = true) => {
  if (!isScrollLocked) return lockedScrollY;
  const y = lockedScrollY;
  isScrollLocked = false;
  clearBodyScrollLockStyles();
  if (restorePosition) {
    window.scrollTo(0, y);
  }
  return y;
};

const isDrawerOpen = () =>
  Boolean(
    document.querySelector(
      "header .wp-block-navigation__responsive-container.is-menu-open"
    )
  );

const closeDrawers = () => {
  document.querySelectorAll("header .wp-block-navigation").forEach((nav) => {
    const drawer = nav.querySelector(
      ".wp-block-navigation__responsive-container"
    );
    if (!drawer) return;
    drawer.classList.remove("is-menu-open", "has-modal-open");
    drawer.setAttribute("aria-hidden", "true");
    const openBtn = nav.querySelector(
      ".wp-block-navigation__responsive-container-open"
    );
    if (openBtn) {
      openBtn.setAttribute("aria-expanded", "false");
    }
  });
  document.documentElement.classList.remove("has-modal-open");
  document.body.classList.remove("has-modal-open");
};

const getSamePageTarget = (anchor) => {
  if (!anchor || !anchor.hash || anchor.hash === "#") return null;

  try {
    const url = new URL(anchor.href, window.location.href);
    if (url.origin !== window.location.origin) return null;

    const currentPath = window.location.pathname.replace(/\/$/, "") || "/";
    const linkPath = url.pathname.replace(/\/$/, "") || "/";
    if (currentPath !== linkPath) return null;

    return document.querySelector(url.hash);
  } catch (error) {
    return null;
  }
};

const prefersReducedMotion = () =>
  window.matchMedia("(prefers-reduced-motion: reduce)").matches;

const getNavOffset = () => {
  const nav = document.querySelector("header .wp-block-navigation");
  if (!nav) return 80;
  const height = nav.getBoundingClientRect().height;
  return Math.ceil(height || 80) + 16;
};

const smoothScrollToElement = (target) => {
  if (!target) return;
  const top =
    target.getBoundingClientRect().top + window.scrollY - getNavOffset();
  window.scrollTo({
    top: Math.max(0, top),
    behavior: prefersReducedMotion() ? "auto" : "smooth",
  });
};

const desktopDrawerMq = window.matchMedia("(min-width: 600px)");
const closeDrawerIfDesktop = () => {
  if (!desktopDrawerMq.matches) return;
  if (!isDrawerOpen()) return;
  closeDrawers();
  unlockBodyScroll(true);
};
if (desktopDrawerMq.addEventListener) {
  desktopDrawerMq.addEventListener("change", closeDrawerIfDesktop);
} else if (desktopDrawerMq.addListener) {
  desktopDrawerMq.addListener(closeDrawerIfDesktop);
}
window.addEventListener("resize", closeDrawerIfDesktop);

// タイトルは流し、ナビだけ画面上端に固定
(function () {
  const nav = document.querySelector("header .wp-block-navigation");
  if (!nav) return;

  const placeholder = document.createElement("div");
  placeholder.className = "js-nav-placeholder";
  placeholder.setAttribute("aria-hidden", "true");
  nav.parentNode.insertBefore(placeholder, nav);

  let isFixed = false;
  let triggerY = 0;
  let left = 0;
  let width = 0;
  let height = 0;

  const isFullBleedNav = () =>
    window.matchMedia("(min-width: 600px) and (max-width: 768px)").matches;

  const readNavBox = () => {
    const rect = nav.getBoundingClientRect();
    const inner =
      nav.querySelector(".wp-block-navigation__container") ||
      nav.querySelector(".wp-block-navigation__responsive-container-content");
    const innerHeight = inner ? inner.getBoundingClientRect().height : 0;
    return {
      left: rect.left,
      width: rect.width,
      height: Math.max(rect.height, innerHeight, nav.scrollHeight, 0),
    };
  };

  const pin = () => {
    nav.classList.add("is-nav-fixed");
    nav.style.position = "fixed";
    nav.style.top = "0";
    nav.style.height = "";
    nav.style.zIndex = "9999";
    if (isFullBleedNav()) {
      nav.style.left = "0";
      nav.style.right = "0";
      nav.style.width = "100%";
    } else {
      nav.style.left = `${left}px`;
      nav.style.right = "";
      nav.style.width = `${width}px`;
    }
    placeholder.style.display = "block";
    placeholder.style.width = isFullBleedNav() ? "100%" : `${width}px`;
    placeholder.style.height = `${Math.max(height, 1)}px`;
  };

  const unpin = () => {
    nav.classList.remove("is-nav-fixed");
    nav.style.position = "";
    nav.style.top = "";
    nav.style.left = "";
    nav.style.right = "";
    nav.style.width = "";
    nav.style.height = "";
    nav.style.zIndex = "";
    placeholder.style.display = "none";
    placeholder.style.width = "";
    placeholder.style.height = "";
  };

  const measureInFlow = () => {
    const box = readNavBox();
    left = box.left;
    width = box.width;
    height = box.height;
    triggerY = nav.getBoundingClientRect().top + window.scrollY;
  };

  const onScroll = () => {
    if (window.scrollY >= triggerY) {
      if (!isFixed) {
        const box = readNavBox();
        left = box.left;
        width = box.width;
        height = box.height;
        isFixed = true;
        pin();
      }
    } else if (isFixed) {
      isFixed = false;
      unpin();
    }
  };

  const refresh = () => {
    if (isFixed) {
      isFixed = false;
      unpin();
    }
    measureInFlow();
    onScroll();
  };

  refresh();
  window.addEventListener("scroll", onScroll, { passive: true });
  window.addEventListener("resize", refresh);
})();

// 600px以下：スクロール開始でハンバーガー上余白を消す用クラス
(function () {
  const mq = window.matchMedia("(max-width: 600px)");
  const syncScrolledSp = () => {
    document.documentElement.classList.toggle(
      "is-scrolled-sp",
      mq.matches && window.scrollY > 0
    );
  };
  syncScrolledSp();
  window.addEventListener("scroll", syncScrolledSp, { passive: true });
  window.addEventListener("resize", syncScrolledSp);
  if (typeof mq.addEventListener === "function") {
    mq.addEventListener("change", syncScrolledSp);
  } else if (typeof mq.addListener === "function") {
    mq.addListener(syncScrolledSp);
  }
})();

// ばつボタンをハンバーガーと同じ位置に合わせる
(function () {
  const syncCloseButtonPosition = () => {
    document.querySelectorAll("header .wp-block-navigation").forEach((nav) => {
      const openBtn = nav.querySelector(
        ".wp-block-navigation__responsive-container-open"
      );
      const closeBtn = nav.querySelector(
        ".wp-block-navigation__responsive-container-close"
      );
      if (!openBtn || !closeBtn) return;

      const rect = openBtn.getBoundingClientRect();
      closeBtn.style.position = "fixed";
      closeBtn.style.top = `${rect.top}px`;
      closeBtn.style.right = `${Math.max(0, window.innerWidth - rect.right)}px`;
      closeBtn.style.left = "auto";
      closeBtn.style.bottom = "auto";
      closeBtn.style.width = `${rect.width}px`;
      closeBtn.style.height = `${rect.height}px`;
    });
  };

  syncCloseButtonPosition();
  window.addEventListener("resize", syncCloseButtonPosition);
  window.addEventListener("scroll", syncCloseButtonPosition, { passive: true });

  document.addEventListener(
    "click",
    (event) => {
      if (
        event.target.closest(
          ".wp-block-navigation__responsive-container-open, .wp-block-navigation__responsive-container-close"
        )
      ) {
        requestAnimationFrame(syncCloseButtonPosition);
        setTimeout(syncCloseButtonPosition, 50);
      }
    },
    true
  );
})();

// 599px以下：リンク以外（オーバーレイ・余白）をタップしたらドロワーを閉じる
(function () {
  document.addEventListener("click", (event) => {
    if (!isDrawerOpen() || window.innerWidth > DRAWER_MAX_WIDTH) return;

    const drawer = event.target.closest(
      "header .wp-block-navigation__responsive-container.is-menu-open"
    );
    if (!drawer) return;

    if (
      event.target.closest(
        ".wp-block-navigation__responsive-container-close, .wp-block-navigation__responsive-container-open"
      )
    ) {
      return;
    }

    if (event.target.closest("a")) return;

    if (
      event.target.closest(
        ".wp-block-navigation-submenu__toggle, .wp-block-navigation__submenu-icon"
      )
    ) {
      return;
    }

    closeDrawers();
    unlockBodyScroll(true);
  });
})();

// 599px以下：ドロワー表示中は背景スクロールを止め、閉じたら同じ位置から再開
(function () {
  const drawers = document.querySelectorAll(
    "header .wp-block-navigation__responsive-container"
  );
  if (!drawers.length) return;

  const syncLockWithDrawer = () => {
    if (window.innerWidth > DRAWER_MAX_WIDTH) {
      unlockBodyScroll(true);
      return;
    }
    if (isDrawerOpen()) {
      lockBodyScroll();
    } else {
      unlockBodyScroll(true);
    }
  };

  drawers.forEach((drawer) => {
    const observer = new MutationObserver(syncLockWithDrawer);
    observer.observe(drawer, { attributes: true, attributeFilter: ["class"] });
  });

  document.addEventListener(
    "click",
    (event) => {
      if (
        event.target.closest(
          ".wp-block-navigation__responsive-container-open, .wp-block-navigation__responsive-container-close"
        )
      ) {
        setTimeout(syncLockWithDrawer, 10);
        setTimeout(syncLockWithDrawer, 100);
      }
    },
    true
  );
})();

// スムーススクロール + ヘッダー分オフセット（約150px）
(function () {
  document.addEventListener("click", (event) => {
    const anchor = event.target.closest('a[href*="#"]');
    if (!anchor) return;

    const target = getSamePageTarget(anchor);
    if (!target) return;

    event.preventDefault();

    const hash = new URL(anchor.href, window.location.href).hash;

    if (isDrawerOpen() && window.innerWidth <= DRAWER_MAX_WIDTH) {
      // fixed解除前の位置でターゲット座標を計算し、同じ位置から目的地へスムース移動
        const top =
        target.getBoundingClientRect().top + lockedScrollY - getNavOffset();
      closeDrawers();
      isScrollLocked = false;
      clearBodyScrollLockStyles();
      window.scrollTo({
        top: Math.max(0, top),
        behavior: prefersReducedMotion() ? "auto" : "smooth",
      });
    } else {
      smoothScrollToElement(target);
    }

    if (hash) {
      history.pushState(null, "", hash);
    }
  });

  // ページ読み込み時のハッシュもヘッダー分ずらす
  window.addEventListener("load", () => {
    if (!window.location.hash) return;
    const target = document.querySelector(window.location.hash);
    if (!target) return;
    requestAnimationFrame(() => {
      smoothScrollToElement(target);
    });
  });
})();

// 769px以上：absolute配置は維持しつつ、テキスト量に応じて下方向だけ伸ばす
(function () {
  const DESKTOP_MQ = window.matchMedia("(min-width: 769px)");
  const profile = document.querySelector(".p-profile");
  if (!profile) return;

  const figcaption = profile.querySelector(".p-profile__figcaption");
  const textarea = profile.querySelector(".p-profile__textarea");
  const photo = profile.querySelector(".p-profile__photo");
  if (!figcaption || !textarea) return;

  let grow = profile.querySelector(".p-profile__grow");
  if (!grow) {
    grow = document.createElement("div");
    grow.className = "p-profile__grow";
    grow.setAttribute("aria-hidden", "true");
    profile.appendChild(grow);
  }

  const pinPhoto = (hasOverflow) => {
    if (!photo || !DESKTOP_MQ.matches || !hasOverflow) {
      if (photo) {
        photo.style.top = "";
        photo.style.bottom = "";
      }
      return;
    }

    const offset = window.innerWidth * 0.01;
    photo.style.top = `${
      figcaption.offsetTop + figcaption.offsetHeight - photo.offsetHeight + offset
    }px`;
    photo.style.bottom = "auto";
  };

  const syncProfileGrow = () => {
    grow.style.height = "0px";

    if (!DESKTOP_MQ.matches) {
      pinPhoto(false);
      return;
    }

    const profileTop = profile.getBoundingClientRect().top;
    const bottoms = [textarea.getBoundingClientRect().bottom];
    if (photo) {
      bottoms.push(photo.getBoundingClientRect().bottom);
    }

    const contentBottom = Math.max(...bottoms);
    const requiredHeight = contentBottom - profileTop;
    const currentHeight = profile.getBoundingClientRect().height;
    const extra = Math.ceil(requiredHeight - currentHeight);

    if (extra > 0) {
      grow.style.height = `${extra}px`;
    }

    pinPhoto(extra > 0);
  };

  const schedule = () => requestAnimationFrame(syncProfileGrow);

  schedule();
  window.addEventListener("load", schedule);
  window.addEventListener("resize", schedule);
  if (DESKTOP_MQ.addEventListener) {
    DESKTOP_MQ.addEventListener("change", schedule);
  } else if (DESKTOP_MQ.addListener) {
    DESKTOP_MQ.addListener(schedule);
  }

  if (typeof ResizeObserver !== "undefined") {
    const observer = new ResizeObserver(schedule);
    observer.observe(textarea);
    observer.observe(figcaption);
    if (photo) observer.observe(photo);
  }

  const mutationObserver = new MutationObserver(schedule);
  mutationObserver.observe(textarea, {
    childList: true,
    subtree: true,
    characterData: true,
  });
})();

// Online contents All：カテゴリボタンで一覧とページ送りだけを差し替える（ページ送り自体は通常遷移）
(function () {
  const filter = document.querySelector(".c-filter");
  const results = document.querySelector(".p-online-results");
  if (!filter || !results) return;

  const listKey = (url) => {
    const { pathname, search } = new URL(url, window.location.href);
    return pathname + search;
  };
  let currentKey = listKey(window.location.href);

  const load = async (url, push) => {
    currentKey = listKey(url);
    results.classList.add("is-loading");
    results.setAttribute("aria-busy", "true");
    try {
      const response = await fetch(url, { credentials: "same-origin" });
      if (!response.ok) throw new Error(response.status);
      const doc = new DOMParser().parseFromString(
        await response.text(),
        "text/html"
      );
      const nextResults = doc.querySelector(".p-online-results");
      const nextFilter = doc.querySelector(".c-filter");
      if (!nextResults || !nextFilter) throw new Error("missing markup");

      results.innerHTML = nextResults.innerHTML;
      filter.innerHTML = nextFilter.innerHTML;
      if (push) history.pushState({ onlineFilter: true }, "", url);
    } catch (error) {
      window.location.href = url;
    } finally {
      results.classList.remove("is-loading");
      results.removeAttribute("aria-busy");
    }
  };

  filter.addEventListener("click", (event) => {
    const link = event.target.closest("a");
    if (!link || link.classList.contains("is-active")) {
      if (link) event.preventDefault();
      return;
    }
    event.preventDefault();
    load(link.href, true);
  });

  window.addEventListener("popstate", () => {
    if (listKey(window.location.href) === currentKey) return;
    load(window.location.href, false);
  });
})();

// GTranslate: 原文言語（日本語）選択時は機械翻訳せず原文を再表示
(function () {
  const FALLBACK_DEFAULT_LANG = "ja";

  const getDefaultLanguage = () => {
    if (window.gtranslateSettings) {
      const settings = Object.values(window.gtranslateSettings)[0];
      if (settings && settings.default_language) {
        return settings.default_language;
      }
    }
    return FALLBACK_DEFAULT_LANG;
  };

  const getCurrentGtLang = () => {
    const match = document.cookie.match(/(?:^|;\s*)googtrans=([^;]*)/);
    if (!match || !match[1]) return null;
    const parts = decodeURIComponent(match[1]).split("/");
    return parts[2] || null;
  };

  const clearGoogTransCookie = () => {
    const expires = "Thu, 01 Jan 1970 00:00:00 GMT";
    const hostname = location.hostname;

    document.cookie = `googtrans=; path=/; expires=${expires}`;
    document.cookie = `googtrans=; path=/; domain=${hostname}; expires=${expires}`;

    if (hostname.indexOf(".") !== -1) {
      document.cookie = `googtrans=; path=/; domain=.${hostname}; expires=${expires}`;
    }
  };

  const clearGtStoredLanguage = (defaultLang) => {
    try {
      localStorage.removeItem("__GT_TRANSLATE_LANGS");
      localStorage.removeItem("gt_lang");
    } catch (error) {
      // Storage unavailable; cookie removal and reload are still attempted.
    }

    try {
      sessionStorage.removeItem("__GT_TRANSLATE_LANGS");
      sessionStorage.removeItem("gt_lang");
    } catch (error) {
      // Storage unavailable; cookie removal and reload are still attempted.
    }

    if (window.__GT_TRANSLATE_LANGS && typeof window.__GT_TRANSLATE_LANGS === "object") {
      try {
        window.__GT_TRANSLATE_LANGS.tgtLang = defaultLang;
      } catch (error) {
        // Ignore object mutation errors.
      }
    }
  };

  const getLinkTargetLanguage = (link) => {
    if (!link) return null;

    const dataLang =
      link.getAttribute("data-gt-lang") ||
      link.getAttribute("data-lang") ||
      link.dataset.gtLang ||
      link.dataset.lang;

    if (dataLang) {
      return dataLang.toLowerCase();
    }

    const href = link.getAttribute("href") || "";
    const hrefMatch = href.match(/\/(?:auto|[a-z-]+)\/([a-z-]+)(?:$|[/?#&])/i);
    if (hrefMatch && hrefMatch[1]) {
      return hrefMatch[1].toLowerCase();
    }

    const text = (link.textContent || "").trim().toLowerCase();
    if (text === "ja" || text === "jp" || text.includes("japanese") || text.includes("日本語")) {
      return "ja";
    }

    return null;
  };

  const isTranslated = (defaultLang) => {
    const html = document.documentElement;
    if (
      html.classList.contains("translated-ltr") ||
      html.classList.contains("translated-rtl")
    ) {
      return true;
    }

    const currentGtLang = getCurrentGtLang();
    return Boolean(currentGtLang && currentGtLang !== defaultLang);
  };

  document.addEventListener(
    "click",
    (event) => {
      const link = event.target.closest("a");
      if (!link) return;

      const defaultLang = getDefaultLanguage();
      const targetLang = getLinkTargetLanguage(link);
      if (targetLang !== defaultLang) return;
      if (!isTranslated(defaultLang)) return;

      event.preventDefault();
      event.stopImmediatePropagation();
      clearGoogTransCookie();
      clearGtStoredLanguage(defaultLang);
      location.reload();
    },
    true
  );
})();
