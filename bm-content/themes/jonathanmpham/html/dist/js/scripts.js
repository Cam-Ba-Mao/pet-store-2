"use strict";

function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _classCallCheck(a, n) { if (!(a instanceof n)) throw new TypeError("Cannot call a class as a function"); }
function _defineProperties(e, r) { for (var t = 0; t < r.length; t++) { var o = r[t]; o.enumerable = o.enumerable || !1, o.configurable = !0, "value" in o && (o.writable = !0), Object.defineProperty(e, _toPropertyKey(o.key), o); } }
function _createClass(e, r, t) { return r && _defineProperties(e.prototype, r), t && _defineProperties(e, t), Object.defineProperty(e, "prototype", { writable: !1 }), e; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }
/* ==========================================================================
## Function Helper
========================================================================== */
function openPopupOverlay() {
  var speed = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 300;
  if (document.querySelector('.bm-popup-overlay')) return;
  var overlay = document.createElement('div');
  overlay.className = 'bm-popup-overlay';
  overlay.style.opacity = '0';
  overlay.style.display = 'block';
  overlay.style.transition = "opacity ".concat(speed, "ms ease");
  document.body.appendChild(overlay);
  BMLib.lockBody();
  setTimeout(function () {
    overlay.style.opacity = '0.5';
  }, 10);
}
function closePopupOverlay() {
  var speed = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 300;
  var overlay = document.querySelector('.bm-popup-overlay');
  if (!overlay) return;
  overlay.style.opacity = '0';
  setTimeout(function () {
    if (overlay.parentNode) {
      overlay.parentNode.removeChild(overlay);
    }
    BMLib.unlockBody();
  }, speed);
}
function handleScrollBar(selector) {
  var elements = document.querySelectorAll(selector);
  elements.forEach(function (item) {
    new SimpleBar(item, {
      autoHide: false,
      // Không tự động ẩn
      forceVisible: 'y' // Luôn hiện thanh cuộn dọc
    });
  });
}
function getRootVars() {
  var root = document.documentElement;
  var header = document.querySelector('header');

  // Ghi trước (safe)
  root.style.setProperty("--vh", window.innerHeight / 100 + "px");

  // Đợi sang frame tiếp theo mới đọc layout
  requestAnimationFrame(function () {
    var headerHeight = header.getBoundingClientRect().height; // không ép reflow
    root.style.setProperty('--mh', headerHeight + 'px');
  });
}
document.addEventListener('DOMContentLoaded', function () {
  getRootVars();
});

/* ==========================================================================
## General
========================================================================== */
var General = /*#__PURE__*/function () {
  function General() {
    var _this = this;
    _classCallCheck(this, General);
    _defineProperty(this, "loco", null);
    document.addEventListener('DOMContentLoaded', function () {
      _this.initLocomotive();
      _this.handleLightGallery();
    });
  }
  return _createClass(General, [{
    key: "handleLightGallery",
    value: function handleLightGallery() {
      // ================= GALLERY =================
      document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.bm-light-gallery');
        if (!trigger) return;
        e.preventDefault();
        var dynamicGalleryEl = trigger;
        var sources = trigger.getAttribute('data-sources');
        try {
          sources = JSON.parse(sources);
        } catch (err) {
          sources = [];
        }
        var dynamicGallery = window.lightGallery(dynamicGalleryEl, {
          dynamic: true,
          plugins: [lgVideo, lgAutoplay],
          dynamicEl: sources,
          download: false,
          counter: false,
          slideShowAutoplay: sources.length > 1,
          autoplayControls: false,
          autoplayVideoOnSlide: true
        });
        dynamicGallery.openGallery(0);
      });

      // ================= ITEM =================
      document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.bm-light-gallery-item');
        if (!trigger) return;
        e.preventDefault();
        var list = trigger.closest('.bm-light-gallery-list');
        if (!list) return;
        var galleryRoot = trigger; // giống querySelector(".bm-light-gallery-item")

        var imgs = list.querySelectorAll('img');
        var sources = Array.from(imgs).map(function (img) {
          return {
            src: img.getAttribute('src'),
            thumb: img.getAttribute('src'),
            subHtml: img.getAttribute('alt') || ''
          };
        });

        // xác định index item đang click
        var items = Array.from(list.querySelectorAll('.bm-light-gallery-item'));
        var index = items.indexOf(trigger);
        var dynamicGallery = window.lightGallery(galleryRoot, {
          dynamic: true,
          plugins: [lgVideo, lgAutoplay, lgThumbnail],
          dynamicEl: sources,
          download: false,
          counter: false,
          slideShowAutoplay: sources.length > 1,
          autoplayControls: false,
          autoplayVideoOnSlide: true
        });
        dynamicGallery.openGallery(index >= 0 ? index : 0);
      });
    }
  }, {
    key: "initLocomotive",
    value: function initLocomotive() {
      this.loco = new LocomotiveScroll({
        lenisOptions: {
          wrapper: window,
          content: document.documentElement,
          lerp: 0.1,
          duration: 1.2,
          orientation: "vertical",
          gestureOrientation: "vertical",
          smoothWheel: true,
          smoothTouch: false,
          wheelMultiplier: 1,
          touchMultiplier: 2,
          normalizeWheel: true,
          easing: function easing(t) {
            return Math.min(1, 1.001 - Math.pow(2, -10 * t));
          }
        }
      });

      // Lắng nghe sự kiện wheel trên toàn bộ cửa sổ
      window.addEventListener('wheel', function (e) {
        // Tìm phần tử gần nhất tính từ mục tiêu bị scroll có thuộc tính overflow
        var path = e.composedPath();
        var scrollableElement = path.find(function (el) {
          if (el === window || el === document) return false;
          var style = window.getComputedStyle(el);
          return (style.overflowY === 'auto' || style.overflowY === 'scroll') && el.scrollHeight > el.clientHeight;
        });

        // Nếu tìm thấy phần tử đang có thanh cuộn dọc
        if (scrollableElement) {
          var scrollTop = scrollableElement.scrollTop,
            scrollHeight = scrollableElement.scrollHeight,
            clientHeight = scrollableElement.clientHeight;
          var delta = e.deltaY;

          // Kiểm tra xem đã chạm đỉnh hoặc đáy chưa
          var isAtTop = scrollTop <= 0 && delta < 0;
          var isAtBottom = scrollTop + clientHeight >= scrollHeight && delta > 0;
          if (!isAtTop && !isAtBottom) {
            // Nếu vẫn đang cuộn bên trong, chặn không cho nổi bọt lên Lenis
            e.stopPropagation();
          }
        }
      }, {
        capture: true,
        passive: false
      });
      // Dùng capture: true để chặn sự kiện sớm hơn Lenis
    }
  }]);
}();
window.generalApp = new General();
(function () {
  document.addEventListener('DOMContentLoaded', function () {});
})();
(function () {
  document.addEventListener('DOMContentLoaded', function () {});
})();
(function () {
  var body = document.body;
  var handleNavCollapse = function handleNavCollapse() {
    var toggler = document.querySelector('.bm-header-toggler');
    var sidebarMenu = document.querySelector('.bm-sidebar-menu');
    if (!toggler || !sidebarMenu) return;
    toggler.addEventListener('click', function () {
      // Toggle class cho chính nó và sidebarMenu
      sidebarMenu.classList.toggle('is-active');
      if (typeof openPopupOverlay === "function") openPopupOverlay();

      // Kiểm tra nếu menu vừa bị đóng (không còn class is-active)
      if (!sidebarMenu.classList.contains('is-active')) {
        // Xóa class caret ở các menu con
        document.querySelectorAll('.menu-item-has-children').forEach(function (item) {
          item.classList.remove('caret');
        });

        // Ẩn tất cả các sub-menu
        document.querySelectorAll('.sub-menu').forEach(function (subMenu) {
          subMenu.classList.remove('is-show');
        });
        if (typeof closePopupOverlay === "function") closePopupOverlay();
      }

      // 2. Đóng popup (Sử dụng Event Delegation cho các nút đóng)
      document.addEventListener('click', function (e) {
        var isCloseBtn = e.target.closest('#sidebar-menu-close');
        if (isCloseBtn) {
          e.preventDefault();
          if (sidebarMenu) {
            sidebarMenu.classList.remove('is-active');
            if (typeof closePopupOverlay === 'function') closePopupOverlay();
          }
        }

        // 3. Click vào lớp overlay để đóng (Click outside)
        if (e.target.classList.contains('bm-popup-overlay')) {
          if (sidebarMenu) {
            sidebarMenu.classList.remove('is-active');
            if (typeof closePopupOverlay === 'function') closePopupOverlay();
          }
        }
      });
    });
  };
  var handleSubMenu = function handleSubMenu() {
    document.addEventListener('click', function (e) {
      // Tìm phần tử gần nhất có class .menu-item-has-children (tương đương $(this) trong jQuery delegate)
      var element = e.target.closest('.menu-item-has-children');

      // Nếu không click trúng menu item hoặc màn hình >= 992px thì thoát
      if (!element || window.innerWidth >= 992) return;
      var subMenu = element.querySelector('.sub-menu');
      if (element.classList.contains('caret')) {
        // Trường hợp 1: Đóng menu hiện tại
        element.classList.remove('caret');
        if (subMenu) subMenu.classList.remove('is-show');
      } else {
        // Trường hợp 2: Mở menu mới

        // Xóa .caret của tất cả các menu khác
        document.querySelectorAll('.menu-item-has-children').forEach(function (item) {
          item.classList.remove('caret');
        });

        // Ẩn tất cả các .sub-menu khác
        document.querySelectorAll('.sub-menu').forEach(function (menu) {
          menu.classList.remove('is-show');
        });

        // Thêm class cho phần tử hiện tại
        element.classList.add('caret');
        if (subMenu) subMenu.classList.add('is-show');
      }
    });
  };
  var lastWindowWidth = window.innerWidth; // Lưu kích thước màn hình ban đầu
  var handleReizeMenuNav = function handleReizeMenuNav() {
    var wWin = window.innerWidth;
    if (lastWindowWidth < 992) {
      document.querySelectorAll(".bm-navbar-nav .sub-menu").forEach(function (el) {
        el.removeAttribute("style");
        el.classList.remove("is-show");
      });
      document.querySelectorAll(".menu-item-has-children.caret").forEach(function (el) {
        return el.classList.remove("caret");
      });
    }
    lastWindowWidth = wWin; // Cập nhật lại kích thước màn hình sau khi resize
  };
  var handleSearch = function handleSearch() {
    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('.bm-btn-search');
      if (!trigger) return;
      e.preventDefault();
      BMLib.modal("searchModal", {
        animation: "fade",
        // fade, zoom, bounce, flip
        position: "center",
        // top, center, bottom
        backdrop: "static"
      });
    });
    if (typeof BMLib.placeholder === "function") {
      var inputEl = document.querySelector('.bm-search-form input');

      // Lấy danh sách text từ attribute data-placeholders, nếu không có thì fallback về mảng mặc định
      var placeholderTexts = ["Bạn cần tìm gì..", "Nhập nội dung tìm kiếm.."];
      if (inputEl && inputEl.dataset.placeholders) {
        try {
          placeholderTexts = JSON.parse(inputEl.dataset.placeholders);
        } catch (err) {
          console.error("Lỗi parse placeholders JSON:", err);
        }
      }
      var typewriter = BMLib.placeholder('.bm-search-form input', {
        text: placeholderTexts,
        delay: 30,
        pause: 2000
      });

      // Kích hoạt hiệu ứng chạy
      typewriter.start();
    }
  };
  document.addEventListener('DOMContentLoaded', function (e) {
    handleNavCollapse();
    handleReizeMenuNav();
    handleSubMenu();
    handleSearch();
  });
  var resizeTimer;
  window.addEventListener("resize", function () {
    handleReizeMenuNav();
    clearTimeout(resizeTimer);
  });
})();
(function () {
  function handleScrollToTop() {
    var scrollBtn = document.querySelector('.bm-scroll-to-top');
    if (!scrollBtn) return;
    scrollBtn.addEventListener('click', function (e) {
      e.preventDefault();
      if (typeof BMLib !== 'undefined' && BMLib.scrollTo) {
        BMLib.scrollTo('body');
      } else {
        window.scrollTo({
          top: 0,
          behavior: 'smooth'
        });
      }
    });
    var isScrolling = false;
    var updateScrollVisuals = function updateScrollVisuals() {
      var scrollTop = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
      if (scrollTop > 100) {
        scrollBtn.classList.add('visible');
      } else {
        scrollBtn.classList.remove('visible');
      }
      isScrolling = false;
    };
    window.addEventListener('scroll', function () {
      if (!isScrolling) {
        isScrolling = true;
        requestAnimationFrame(updateScrollVisuals);
      }
    }, {
      passive: true
    });
  }
  document.addEventListener('DOMContentLoaded', function (e) {
    handleScrollToTop();
  });
})();
(function () {
  document.addEventListener('DOMContentLoaded', function () {});
})();
document.addEventListener('DOMContentLoaded', function () {
  var sidebarElement = document.querySelector('.bm-single__col:last-child');
  if (sidebarElement) {
    // Mặc định topSpacing là 85
    var currentTopSpacing = 85;

    // Kiểm tra nếu body có class bm-admin-bar (hoặc admin bar của WP như admin-bar)
    if (document.body.classList.contains('bm-admin-bar')) {
      // Cộng thêm chiều cao của admin bar (ví dụ admin bar cao 40px => 85 + 40 = 125)
      // Hoặc bạn có thể lấy động chiều cao thực tế của thanh admin bar nếu có element cụ thể
      currentTopSpacing += 40;
    }
    var sidebar = new StickySidebar(sidebarElement, {
      topSpacing: currentTopSpacing,
      bottomSpacing: 16,
      minWidth: 992,
      // Chỉ chạy trên màn hình >= 992px
      innerWrapperSelector: '.bm-single__inner',
      containerSelector: '.bm-single__row' // Giới hạn trong row bài viết
    });
  }
});