function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _classCallCheck(a, n) { if (!(a instanceof n)) throw new TypeError("Cannot call a class as a function"); }
function _defineProperties(r, t) { for (var o = 0; o < t.length; o++) { var i = t[o]; i.enumerable = i.enumerable || !1, i.configurable = !0, "value" in i && (i.writable = !0), Object.defineProperty(r, _toPropertyKey(i.key), i); } }
function _createClass(e, r, t) { return r && _defineProperties(e.prototype, r), t && _defineProperties(e, t), Object.defineProperty(e, "prototype", { writable: !1 }), e; }
function _toPropertyKey(r) { var o = _toPrimitive(r, "string"); return "symbol" == _typeof(o) ? o : o + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }
function _regeneratorValues(e) { if (null != e) { var t = e["function" == typeof Symbol && Symbol.iterator || "@@iterator"], r = 0; if (t) return t.call(e); if ("function" == typeof e.next) return e; if (!isNaN(e.length)) return { next: function next() { return e && r >= e.length && (e = void 0), { value: e && e[r++], done: !e }; } }; } throw new TypeError(_typeof(e) + " is not iterable"); }
function _regeneratorKeys(e) { var n = Object(e), r = []; for (var t in n) r.unshift(t); return function e() { for (; r.length;) if ((t = r.pop()) in n) return e.value = t, e.done = !1, e; return e.done = !0, e; }; }
function _regenerator() { /*! regenerator-runtime -- Copyright (c) 2014-present, Facebook, Inc. -- license (MIT): https://github.com/babel/babel/blob/main/packages/babel-helpers/LICENSE */ var r, e, o = "function" == typeof Symbol ? Symbol : {}, n = o.iterator || "@@iterator", a = o.toStringTag || "@@toStringTag"; function i(o, n, a, i) { var u = n && n.prototype instanceof Generator ? n : Generator, f = Object.create(u.prototype); return _regeneratorDefine2(f, "_invoke", function (t, o, n) { var a, i, u, f = 0, p = n || [], y = !1, G = { p: 0, n: 0, v: r, a: l, f: l.bind(r, 4), d: function d(t, e) { return a = t, i = 0, u = r, G.n = e, c; } }; function l(t, o) { for (i = t, u = o, e = 0; !y && f && !n && e < p.length; e++) { var n, a = p[e], l = G.p, F = a[2]; t > 3 ? (n = F === o) && (u = a[(i = a[4]) ? 5 : (i = 3, 3)], a[4] = a[5] = r) : a[0] <= l && ((n = t < 2 && l < a[1]) ? (i = 0, G.v = o, G.n = a[1]) : l < F && (n = t < 3 || a[0] > o || o > F) && (a[4] = t, a[5] = o, G.n = F, i = 0)); } if (n || t > 1) return c; throw y = !0, o; } return function (n, p, F) { if (f > 1) throw TypeError("Generator is already running"); for (y && 1 === p && l(p, F), i = p, u = F; (e = i < 2 ? r : u) || !y;) { a || (i ? i < 3 ? (i > 1 && (G.n = -1), l(i, u)) : G.n = u : G.v = u); try { if (f = 2, a) { if (i || (n = "next"), e = a[n]) { if (!(e = e.call(a, u))) throw TypeError("iterator result is not an object"); if (!e.done) return e; u = e.value, i < 2 && (i = 0); } else 1 === i && (e = a.return) && e.call(a), i < 2 && (u = TypeError("The iterator does not provide a '" + n + "' method"), i = 1); a = r; } else if ((e = (y = G.n < 0) ? u : t.call(o, G)) !== c) break; } catch (t) { a = r, i = 1, u = t; } finally { f = 1; } } return { value: e, done: y }; }; }(o, a, i), !0), f; } var c = {}; function Generator() {} function GeneratorFunction() {} function GeneratorFunctionPrototype() {} e = Object.getPrototypeOf; var u = [][n] ? e(e([][n]())) : (_regeneratorDefine2(e = {}, n, function () { return this; }), e), f = GeneratorFunctionPrototype.prototype = Generator.prototype = Object.create(u); function p(r) { return Object.setPrototypeOf ? Object.setPrototypeOf(r, GeneratorFunctionPrototype) : (r.__proto__ = GeneratorFunctionPrototype, _regeneratorDefine2(r, a, "GeneratorFunction")), r.prototype = Object.create(f), r; } return GeneratorFunction.prototype = GeneratorFunctionPrototype, _regeneratorDefine2(f, "constructor", GeneratorFunctionPrototype), _regeneratorDefine2(GeneratorFunctionPrototype, "constructor", GeneratorFunction), GeneratorFunction.displayName = "GeneratorFunction", _regeneratorDefine2(GeneratorFunctionPrototype, a, "GeneratorFunction"), _regeneratorDefine2(f), _regeneratorDefine2(f, a, "Generator"), _regeneratorDefine2(f, n, function () { return this; }), _regeneratorDefine2(f, "toString", function () { return "[object Generator]"; }), (_regenerator = function _regenerator() { return { w: i, m: p }; })(); }
function _regeneratorDefine2(e, r, n, t) { var i = Object.defineProperty; try { i({}, "", {}); } catch (e) { i = 0; } _regeneratorDefine2 = function _regeneratorDefine(e, r, n, t) { function o(r, n) { _regeneratorDefine2(e, r, function (e) { return this._invoke(r, n, e); }); } r ? i ? i(e, r, { value: n, enumerable: !t, configurable: !t, writable: !t }) : e[r] = n : (o("next", 0), o("throw", 1), o("return", 2)); }, _regeneratorDefine2(e, r, n, t); }
function asyncGeneratorStep(n, t, e, r, o, a, c) { try { var i = n[a](c), u = i.value; } catch (n) { return void e(n); } i.done ? t(u) : Promise.resolve(u).then(r, o); }
function _asyncToGenerator(n) { return function () { var t = this, e = arguments; return new Promise(function (r, o) { var a = n.apply(t, e); function _next(n) { asyncGeneratorStep(a, r, o, _next, _throw, "next", n); } function _throw(n) { asyncGeneratorStep(a, r, o, _next, _throw, "throw", n); } _next(void 0); }); }; }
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
function handleLightGallery() {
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
    var galleryRoot = trigger;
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
var loco; // LocomotiveScroll instance
function initLocomotiveScroll() {
  loco = new LocomotiveScroll({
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
function initAnchorScroll() {
  document.addEventListener('click', function (e) {
    var anchor = e.target.closest('a.js-anchor-scroll[href*="#"]:not([href="#"])');
    if (!anchor) return;

    // Kiểm tra cùng hostname và pathname
    if (location.pathname.replace(/^\//, '') === anchor.pathname.replace(/^\//, '') && location.hostname === anchor.hostname) {
      var targetHash = decodeURIComponent(anchor.hash);
      var target = document.querySelector(targetHash) || document.getElementsByName(targetHash.slice(1))[0];
      if (target) {
        e.preventDefault();
        window.scrollTo({
          top: target.offsetTop,
          behavior: 'smooth'
        });
      }
    }
  });
}
document.addEventListener('DOMContentLoaded', function () {
  getRootVars();
  handleLightGallery();
  initAnchorScroll();
  // initLocomotiveScroll();
});
(function () {
  function wcFragmentRefresh() {
    return _wcFragmentRefresh.apply(this, arguments);
  }
  function _wcFragmentRefresh() {
    _wcFragmentRefresh = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee2() {
      var data, res, result, _loop, selector, _t2, _t3, _t4;
      return _regenerator().w(function (_context3) {
        while (1) switch (_context3.p = _context3.n) {
          case 0:
            data = new FormData();
            data.append('action', 'wc_fragment_refresh');
            data.append('lang', bm_vars.current_lang);
            _context3.p = 1;
            _context3.n = 2;
            return BMCore.ajax(bm_vars.ajax_url, data);
          case 2:
            res = _context3.v;
            _context3.n = 3;
            return res.json();
          case 3:
            result = _context3.v;
            if (!result.fragments) {
              _context3.n = 6;
              break;
            }
            _loop = /*#__PURE__*/_regenerator().m(function _loop(selector) {
              var elements;
              return _regenerator().w(function (_context2) {
                while (1) switch (_context2.n) {
                  case 0:
                    elements = document.querySelectorAll(selector); // Dùng querySelectorAll để cập nhật tất cả nếu có nhiều nút
                    elements.forEach(function (el) {
                      if (selector === '.bm-btn-cart') {
                        // Cập nhật thuộc tính data-count
                        el.setAttribute('data-count', result.fragments[selector]);
                      } else {
                        // Các phần khác (mini cart, checkout) vẫn giữ nguyên innerHTML
                        el.innerHTML = result.fragments[selector];
                      }
                    });
                  case 1:
                    return _context2.a(2);
                }
              }, _loop);
            });
            _t2 = _regeneratorKeys(result.fragments);
          case 4:
            if ((_t3 = _t2()).done) {
              _context3.n = 6;
              break;
            }
            selector = _t3.value;
            return _context3.d(_regeneratorValues(_loop(selector)), 5);
          case 5:
            _context3.n = 4;
            break;
          case 6:
            _context3.n = 8;
            break;
          case 7:
            _context3.p = 7;
            _t4 = _context3.v;
            console.error('Lỗi khi cập nhật giỏ hàng:', _t4);
          case 8:
            return _context3.a(2);
        }
      }, _callee2, null, [[1, 7]]);
    }));
    return _wcFragmentRefresh.apply(this, arguments);
  }
  function removeProductInCartPopup() {
    document.addEventListener('click', /*#__PURE__*/function () {
      var _ref = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee(e) {
        var btn, productId, variationId, data, cartPopupOuter, cartBody, res, result, _t;
        return _regenerator().w(function (_context) {
          while (1) switch (_context.p = _context.n) {
            case 0:
              // Tìm nút xóa gần nhất với phần tử được click
              btn = e.target.closest('.bm-cart-box-products__remove');
              if (!btn) {
                _context.n = 6;
                break;
              }
              e.preventDefault();
              productId = btn.dataset.productId;
              variationId = btn.dataset.variationId || 0;
              data = new FormData();
              data.append('action', 'remove_from_cart');
              data.append('product_id', productId);
              data.append('variation_id', variationId);

              // Truy vấn các thành phần UI cần hiển thị loading
              cartPopupOuter = document.querySelector('#cart-popup .bm-cart-popup__outer');
              cartBody = document.querySelector('.bm-cart .bm-cart__body'); // Thêm class loading
              if (cartPopupOuter) cartPopupOuter.classList.add('is-loading-overlay');
              if (cartBody) cartBody.classList.add('is-loading-overlay');
              _context.p = 1;
              _context.n = 2;
              return BMCore.ajax(bm_vars.ajax_url, data);
            case 2:
              res = _context.v;
              _context.n = 3;
              return res.json();
            case 3:
              result = _context.v;
              if (result.success) {
                // Refresh UI bằng CustomEvent
                document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
              } else {
                alert(result.message || 'Lỗi xóa sản phẩm');
              }
              _context.n = 5;
              break;
            case 4:
              _context.p = 4;
              _t = _context.v;
              console.error('Lỗi khi xóa sản phẩm:', _t);
              alert('Đã có lỗi xảy ra, vui lòng thử lại.');
            case 5:
              _context.p = 5;
              // Xóa class loading trong khối finally để đảm bảo 
              // overlay luôn được gỡ bỏ dù thành công hay thất bại
              if (cartPopupOuter) cartPopupOuter.classList.remove('is-loading-overlay');
              if (cartBody) cartBody.classList.remove('is-loading-overlay');
              return _context.f(5);
            case 6:
              return _context.a(2);
          }
        }, _callee, null, [[1, 4, 5, 6]]);
      }));
      return function (_x) {
        return _ref.apply(this, arguments);
      };
    }());
  }
  function eventChangeCart() {
    var cartTimer = null;
    document.addEventListener('bm_quantity_change', function (e) {
      var input = e.detail.input;
      var qty = e.detail.qty;

      // Chỉ xử lý trong mini cart
      if (!input.closest('.bm-cart-box-products')) return;
      var key = input.getAttribute('cart-item-key');
      if (!key) return;
      clearTimeout(cartTimer);
      cartTimer = setTimeout(function () {
        update_item_cart(key, qty);
      }, 300);
    });
  }
  var isRun = false;
  function update_item_cart(_x2, _x3) {
    return _update_item_cart.apply(this, arguments);
  }
  function _update_item_cart() {
    _update_item_cart = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee3(key, qty) {
      var popupOuter, bodyCart, formData, res, data, _t5;
      return _regenerator().w(function (_context4) {
        while (1) switch (_context4.p = _context4.n) {
          case 0:
            if (!isRun) {
              _context4.n = 1;
              break;
            }
            return _context4.a(2);
          case 1:
            isRun = true;
            popupOuter = document.querySelector('#cart-popup .bm-cart-popup__outer');
            bodyCart = document.querySelector('.bm-cart .bm-cart__body'); // Hiển thị loading
            [popupOuter, bodyCart].forEach(function (el) {
              return el === null || el === void 0 ? void 0 : el.classList.add('is-loading-overlay');
            });
            _context4.p = 2;
            // Sử dụng FormData thay vì URLSearchParams → tương thích tốt hơn
            formData = new FormData();
            formData.append('action', 'update_cart');
            formData.append('key', key);
            formData.append('qty', qty);
            _context4.n = 3;
            return BMCore.ajax(bm_vars.ajax_url, formData);
          case 3:
            res = _context4.v;
            _context4.n = 4;
            return res.json();
          case 4:
            data = _context4.v;
            // Gỡ loading
            [popupOuter, bodyCart].forEach(function (el) {
              return el === null || el === void 0 ? void 0 : el.classList.remove('is-loading-overlay');
            });
            isRun = false;
            if (!data.error) {
              // Gửi event cập nhật giỏ hàng
              document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
            } else {
              BMLib.toast({
                title: data.message || 'Không thể cập nhật sản phẩm.',
                type: "error",
                duration: 3000,
                position: "top-right"
              });
            }
            _context4.n = 6;
            break;
          case 5:
            _context4.p = 5;
            _t5 = _context4.v;
            console.error('Lỗi update cart:', _t5);
            isRun = false;
            [popupOuter, bodyCart].forEach(function (el) {
              return el === null || el === void 0 ? void 0 : el.classList.remove('is-loading-overlay');
            });
            BMLib.toast({
              title: 'Không thể cập nhật sản phẩm trong giỏ hàng.',
              type: "error",
              duration: 3000,
              position: "top-right"
            });
          case 6:
            return _context4.a(2);
        }
      }, _callee3, null, [[2, 5]]);
    }));
    return _update_item_cart.apply(this, arguments);
  }
  function eventChangeQuantity() {
    function emitQuantityChange(input, value) {
      var wrapper = input.closest('.bm-quantity');
      wrapper === null || wrapper === void 0 || wrapper.dispatchEvent(new CustomEvent('bm_quantity_change', {
        bubbles: true,
        detail: {
          qty: value,
          input: input
        }
      }));
    }
    document.addEventListener('click', function (e) {
      // PLUS
      var plus = e.target.closest('.bm-quantity__plus');
      if (plus) {
        console.log('object');
        var quantity = plus.closest('.bm-quantity');
        var input = quantity.querySelector('input[type="number"]');
        var addToCartBox = plus.closest('.bm-add-to-cart');
        var value = parseInt(input.value) || 0;
        var max = input.max ? parseInt(input.max) : Infinity;
        if (value < max) {
          var _addToCartBox$querySe;
          value++;
          input.value = value;
          input.dispatchEvent(new Event('change'));
          addToCartBox === null || addToCartBox === void 0 || (_addToCartBox$querySe = addToCartBox.querySelector('.bm-add-to-cart__cta')) === null || _addToCartBox$querySe === void 0 || _addToCartBox$querySe.setAttribute('quantity', value);
          emitQuantityChange(input, value);
        }
        return;
      }

      // MINUS
      var minus = e.target.closest('.bm-quantity__minus');
      if (minus) {
        var _quantity = minus.closest('.bm-quantity');
        var _input = _quantity.querySelector('input[type="number"]');
        var _addToCartBox = minus.closest('.bm-add-to-cart');
        var _value = parseInt(_input.value) || 0;
        var min = _input.min ? parseInt(_input.min) : 0;
        if (_value > min) {
          var _addToCartBox$querySe2;
          _value--;
          _input.value = _value;
          _input.dispatchEvent(new Event('change'));
          _addToCartBox === null || _addToCartBox === void 0 || (_addToCartBox$querySe2 = _addToCartBox.querySelector('.bm-add-to-cart__cta')) === null || _addToCartBox$querySe2 === void 0 || _addToCartBox$querySe2.setAttribute('quantity', _value);
          emitQuantityChange(_input, _value);
        }
      }
    });

    // INPUT TYPING
    document.addEventListener('input', function (e) {
      var _input$closest;
      if (!e.target.matches('.bm-quantity input[type="number"]')) return;
      var input = e.target;
      var min = input.min ? parseInt(input.min) : 0;
      var max = input.max ? parseInt(input.max) : Infinity;
      var value = parseInt(input.value) || min;
      if (value < min) value = min;
      if (value > max) value = max;
      input.value = value;
      (_input$closest = input.closest('.bm-add-to-cart')) === null || _input$closest === void 0 || (_input$closest = _input$closest.querySelector('.bm-add-to-cart__cta')) === null || _input$closest === void 0 || _input$closest.setAttribute('quantity', value);
      emitQuantityChange(input, value);
    });
  }
  function handleScrollBar(selector) {
    // 1. Tìm tất cả các phần tử khớp với selector truyền vào
    var elements = document.querySelectorAll(selector);

    // 2. Lặp qua từng phần tử để khởi tạo SimpleBar
    elements.forEach(function (item) {
      new SimpleBar(item, {
        autoHide: false,
        // Không tự động ẩn
        forceVisible: 'y' // Luôn hiện thanh cuộn dọc
      });
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    // Lắng nghe sự kiện
    document.body.addEventListener('wc_fragment_refresh', wcFragmentRefresh);
    eventChangeQuantity();
    eventChangeCart();
    removeProductInCartPopup();
    var cartPopup = document.getElementById('cart-popup');
    var btnCart = document.getElementById('bm-btn-cart');

    // 1. Mở popup khi click vào nút giỏ hàng
    if (btnCart) {
      btnCart.addEventListener('click', function (e) {
        e.preventDefault();
        if (cartPopup) {
          cartPopup.classList.add('is-active');
          if (typeof openPopupOverlay === 'function') openPopupOverlay();
        }
      });
    }

    // 2. Đóng popup (Sử dụng Event Delegation cho các nút đóng)
    document.addEventListener('click', function (e) {
      var isCloseBtn = e.target.closest('#cart-popup-close, .bm-btn-cart-popup-back');
      if (isCloseBtn) {
        e.preventDefault();
        if (cartPopup) {
          cartPopup.classList.remove('is-active');
          if (typeof closePopupOverlay === 'function') closePopupOverlay();
        }
      }
    });

    // 3. Click vào lớp overlay để đóng (Click outside)
    document.addEventListener('click', function (e) {
      if (e.target.classList.contains('bm-popup-overlay')) {
        var targets = document.querySelectorAll('.cart-popup-target');

        // Kiểm tra xem vị trí click có nằm trong popup hoặc các target đặc biệt không
        var isClickInsidePopup = cartPopup && cartPopup.contains(e.target);
        var isClickInsideTarget = Array.from(targets).some(function (target) {
          return target.contains(e.target);
        });
        if (!isClickInsidePopup && !isClickInsideTarget) {
          if (cartPopup) {
            cartPopup.classList.remove('is-active');
            if (typeof closePopupOverlay === 'function') closePopupOverlay();
          }
        }
      }
    });

    // 4. Khởi tạo Scrollbar 
    // handleScrollBar('.bm-cart-popup__inner'); 
  });
})();
(function () {
  var wrapInner = function wrapInner(element, wrapper) {
    // Lấy tất cả nội dung bên trong phần tử
    while (element.firstChild) {
      // Di chuyển từng phần tử con vào trong wrapper
      wrapper.appendChild(element.firstChild);
    }
    // Thêm wrapper vào bên trong phần tử gốc
    element.appendChild(wrapper);
  };
  var handleSliderDog = function handleSliderDog() {
    var swiperSlider = document.querySelector('.bm-slider-dog__list');
    if (!swiperSlider) return;

    // Thêm class 'swiper-slide' cho các item
    swiperSlider.querySelectorAll('.bm-slider-dog__item').forEach(function (item) {
      item.classList.add('swiper-slide');
    });
    // Tạo wrapper mới và bọc nội dung bên trong
    var wrapper = document.createElement('div');
    wrapper.classList.add('swiper-wrapper');
    wrapInner(swiperSlider, wrapper);
    swiperSlider.classList.add('swiper');
    var sliderDog = new Swiper(swiperSlider, {
      spaceBetween: 0,
      loop: true,
      slidesPerView: 3,
      parallax: true,
      navigation: {
        nextEl: '.rt-student-life .rt-swiper-arrow__next',
        prevEl: '.rt-student-life .rt-swiper-arrow__prev'
      },
      speed: 500,
      autoplay: {
        delay: 2500,
        disableOnInteraction: true
      },
      breakpoints: {
        576: {
          slidesPerView: 4
        },
        768: {
          slidesPerView: 5
        },
        992: {
          slidesPerView: 6
        },
        1200: {
          slidesPerView: 8
        }
      }
    });
  };
  function handleScrollToTop() {
    var scrollBtn = document.querySelector('.bm-scroll-to-top');
    var scrollProgress = document.querySelector('.trx_addons_scroll_progress');
    var footer = document.querySelector('.bm-shop-footer');
    var bar = scrollProgress === null || scrollProgress === void 0 ? void 0 : scrollProgress.querySelector('.trx_addons_scroll_progress_bar');
    if (!scrollBtn) return;

    // 1. Lắng nghe sự kiện click cuộn lên đầu trang
    scrollBtn.addEventListener('click', function (e) {
      e.preventDefault();
      if (typeof BM !== 'undefined' && BMLib.scrollTo) {
        BMLib.scrollTo('body');
      } else {
        window.scrollTo({
          top: 0,
          behavior: 'smooth'
        });
      }
    });

    // Các biến lưu trữ layout cache
    var footerHeight = 0;
    var scrollHeight = 0;
    var winHeight = 0;
    var barMax = 0;
    var isScrolling = false; // Cờ kiểm soát nhịp requestAnimationFrame

    // 2. Sử dụng ResizeObserver thay cho 'resize' -> Tự động tính lại khi trang dài ra/ngắn lại
    var resizeObserver = new ResizeObserver(function () {
      footerHeight = (footer === null || footer === void 0 ? void 0 : footer.offsetHeight) || 0;
      scrollHeight = document.documentElement.scrollHeight;
      winHeight = window.innerHeight;
      if (bar && bar.offsetParent !== null) {
        barMax = bar.getTotalLength();
        bar.style.strokeDasharray = barMax;
      }
    });
    resizeObserver.observe(document.body); // Theo dõi toàn bộ body trang web

    // 3. Hàm xử lý update giao diện (Chỉ chạy song song với nhịp quét màn hình)
    var updateScrollVisuals = function updateScrollVisuals() {
      var scrollTop = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
      var scrollPosition = winHeight + scrollTop;

      // A. Xử lý ẩn/hiện nút cuộn lên đầu trang
      if (scrollTop > 100) {
        scrollBtn.classList.add('visible');
      } else {
        scrollBtn.classList.remove('visible');
      }

      // B. Xử lý khi nút chạm gần footer
      if (scrollPosition >= scrollHeight - footerHeight) {
        scrollBtn.classList.add('is-active');
      } else {
        scrollBtn.classList.remove('is-active');
      }

      // C. Xử lý vẽ vòng tròn tiến trình SVG (Progress Bar)
      if (bar && barMax > 0) {
        var maxScrollable = scrollHeight - winHeight;
        var prc = maxScrollable > 0 ? scrollTop / maxScrollable : 0;
        // Ép thanh progress bar chạy mượt mà theo card màn hình
        bar.style.strokeDashoffset = barMax * (1 - prc);
      }

      // Đánh dấu đã vẽ xong khung hình, sẵn sàng nhận nhịp cuộn tiếp theo
      isScrolling = false;
    };

    // 4. Sự kiện Scroll tối ưu bằng requestAnimationFrame
    window.addEventListener('scroll', function () {
      if (!isScrolling) {
        isScrolling = true;
        requestAnimationFrame(updateScrollVisuals);
      }
    }, {
      passive: true
    }); // Thêm passive: true giúp tăng tốc độ phản hồi cuộn của trình duyệt
  }
  function toggleDarkMode() {
    var toggle = document.querySelector(".bm-dark-mode");
    var themeName = "theme";
    var currentTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.dataset.theme = currentTheme;
    if (!toggle) return;
    if (currentTheme === "dark") {
      toggle.classList.add("active");
      localStorage.setItem(themeName, "dark");
    } else {
      toggle.classList.remove("active");
      localStorage.setItem(themeName, "light");
    }
    toggle.addEventListener("click", function (e) {
      var theme = document.documentElement.getAttribute("data-theme");
      if (theme === "dark") {
        e.target.classList.remove("active");
        document.documentElement.setAttribute("data-theme", "light");
        localStorage.setItem(themeName, "light");
      } else {
        e.target.classList.add("active");
        document.documentElement.setAttribute("data-theme", "dark");
        localStorage.setItem(themeName, "dark");
      }
    });
  }

  // window.addEventListener('scroll', () => {
  //     console.log({
  //         'window.scrollY': window.scrollY,
  //         'document.documentElement.scrollTop': document.documentElement.scrollTop,
  //         'document.body.scrollTop': document.body.scrollTop
  //     });
  // });

  document.addEventListener('DOMContentLoaded', function (e) {
    handleSliderDog();
    // toggleDarkMode();
    handleScrollToTop();
  });
})();
(function () {
  document.addEventListener('DOMContentLoaded', function () {});
})();
(function () {
  var body = document.body;
  var handleNavCollapse = function handleNavCollapse() {
    var toggler = document.querySelector('.bm-header-toggler');
    var header = document.querySelector('header.bm-header');
    var popupSearch = document.querySelector('#search-popup');
    if (!toggler || !header) return;
    toggler.addEventListener('click', function () {
      // Toggle class cho chính nó và header
      this.classList.toggle('is-active');
      header.classList.toggle('is-active');
      BMLib.lockBody();

      // Kiểm tra nếu menu vừa bị đóng (không còn class is-active)
      if (!header.classList.contains('is-active')) {
        // Xóa class caret ở các menu con
        document.querySelectorAll('.menu-item-has-children').forEach(function (item) {
          item.classList.remove('caret');
        });

        // Ẩn tất cả các sub-menu
        document.querySelectorAll('.sub-menu').forEach(function (subMenu) {
          subMenu.classList.remove('is-show');
        });
        BMLib.unlockBody();
      }

      // Tắt popup search nếu đang mở
      if (popupSearch && popupSearch.classList.contains('show')) {
        popupSearch.classList.remove('show');
      }
    });
  };

  // https://gist.github.com/ohiosveryown/93015ccc1f43437db6169dbfb18196fa
  var handleScrollHeader = function handleScrollHeader() {
    var lastScroll = 0;
    var body = document.body;
    var header = document.querySelector(".bm-header");
    var offset = 50; // Chỉ bắt đầu xử lý khi cuộn qua 100px

    window.addEventListener("scroll", function () {
      var currentScroll = window.pageYOffset;

      // Trạng thái ở trên cùng
      if (currentScroll <= 0) {
        body.classList.remove("scroll-up", "scroll-down");
        return;
      }

      // Kiểm tra hướng cuộn
      if (currentScroll > lastScroll && currentScroll > offset) {
        // Cuộn xuống
        body.classList.remove("scroll-up");
        body.classList.add("scroll-down");
      } else if (currentScroll < lastScroll) {
        // Cuộn lên
        body.classList.remove("scroll-down");
        body.classList.add("scroll-up");
      }
      lastScroll = currentScroll;
    }, {
      passive: true
    }); // Tối ưu performance cho scroll event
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
  document.addEventListener('DOMContentLoaded', function (e) {
    handleNavCollapse();
    handleScrollHeader();
    handleSubMenu();
    handleReizeMenuNav();
  });
  var resizeTimer;
  window.addEventListener("resize", function () {
    handleReizeMenuNav();
    clearTimeout(resizeTimer);
  });
})();
(function () {
  var handleSearch = function handleSearch() {
    var searchPopup = document.querySelector('#search-popup');
    var searchBtns = document.querySelectorAll('.bm-btn-search');
    var btnToggler = document.querySelector('.bm-header-toggler');
    var elemHeader = document.querySelector('.bm-header');
    var searchBg = document.querySelector('.wass-header-search-background');

    // 1. Xử lý khi click vào nút search
    searchBtns.forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        if (searchPopup) {
          searchPopup.classList.toggle('show');

          // Tắt menu mobile nếu đang mở khi bật search
          if (btnToggler !== null && btnToggler !== void 0 && btnToggler.classList.contains('is-active') && elemHeader !== null && elemHeader !== void 0 && elemHeader.classList.contains('is-active')) {
            elemHeader.classList.remove('is-active');
            btnToggler.classList.remove('is-active');
            BMLib.unlockBody();
          }
        }
      });
    });

    // 2. Xử lý đóng search popup (Event Delegation)
    document.addEventListener('click', function (e) {
      var closeBtn = e.target.closest('#search-popup-close');
      if (closeBtn) {
        e.preventDefault();
        if (searchPopup) searchPopup.classList.remove('show');
        if (searchBg) searchBg.classList.remove('show');
      }
    });

    // 3. Hiệu ứng Typewriter cho input
    // Kiểm tra hàm tồn tại trước khi gọi để tránh lỗi script
    if (typeof BMLib.placeholder === "function") {
      BMLib.placeholder('.bm-search-form input', {
        delay: 50,
        pause: 1000,
        text: ["Bạn cần tìm gì..", "Nhập tên sản phẩm.."]
      });
    }
  };
  function loadSound(_x4) {
    return _loadSound.apply(this, arguments);
  }
  function _loadSound() {
    _loadSound = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee4(name) {
      var data, res, _result, _t6;
      return _regenerator().w(function (_context5) {
        while (1) switch (_context5.p = _context5.n) {
          case 0:
            data = new FormData();
            data.append('action', 'sound');
            data.append('name', name);
            if (!(typeof bm_vars === 'undefined')) {
              _context5.n = 1;
              break;
            }
            return _context5.a(2);
          case 1:
            _context5.p = 1;
            _context5.n = 2;
            return BMCore.ajax(bm_vars.ajax_url, data);
          case 2:
            res = _context5.v;
            _context5.n = 3;
            return res.json();
          case 3:
            _result = _context5.v;
            return _context5.a(2, new Audio(_result.audio));
          case 4:
            _context5.p = 4;
            _t6 = _context5.v;
            console.error('Lỗi khi tạo audio:', _t6);
          case 5:
            return _context5.a(2);
        }
      }, _callee4, null, [[1, 4]]);
    }));
    return _loadSound.apply(this, arguments);
  }
  var VoiceEngine = /*#__PURE__*/function () {
    function VoiceEngine(onResult) {
      _classCallCheck(this, VoiceEngine);
      var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (!SpeechRecognition) {
        alert("Trình duyệt không hỗ trợ nhận diện giọng nói.");
        return;
      }
      this.recognition = new SpeechRecognition();
      this.recognition.lang = "vi-VN";
      this.recognition.continuous = false;
      this.recognition.interimResults = false;

      // Gán các callback từ bên ngoài truyền vào
      this.recognition.onresult = function (event) {
        return onResult(event.results[0][0].transcript);
      };
      this.recognition.onerror = function (event) {
        var err;
        switch (event.error) {
          case 'not-allowed':
            err = "Micro ch\u01B0a \u0111\u01B0\u1EE3c k\u1EBFt n\u1ED1i ho\u1EB7c ch\u01B0a \u0111\u01B0\u1EE3c cho ph\xE9p s\u1EED d\u1EE5ng";
            break;
          case 'no-speech':
            err = "Kh\xF4ng nghe th\u1EA5y. Th\u1EED l\u1EA1i";
            break;
          default:
            err = "Di chuy\u1EC3n Micro g\u1EA7n h\u01A1n";
            break;
        }
        console.error("Lỗi ghi âm:", err);
      };
    }
    return _createClass(VoiceEngine, [{
      key: "start",
      value: function start() {
        try {
          this.recognition.start();
        } catch (e) {
          console.error("Ghi âm đang chạy hoặc có lỗi:", e);
        }
      }
    }, {
      key: "stop",
      value: function stop() {
        this.recognition.stop();
      }

      // Thêm hàm này để ngắt ngay lập tức
    }, {
      key: "abort",
      value: function abort() {
        this.recognition.abort();
      }
    }]);
  }(); // Hàm tải toàn bộ âm thanh từ file JSON
  function loadAllSounds(_x5) {
    return _loadAllSounds.apply(this, arguments);
  }
  function _loadAllSounds() {
    _loadAllSounds = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee5(jsonPath) {
      var response, data, _t7;
      return _regenerator().w(function (_context6) {
        while (1) switch (_context6.p = _context6.n) {
          case 0:
            _context6.p = 0;
            _context6.n = 1;
            return fetch(jsonPath);
          case 1:
            response = _context6.v;
            if (response.ok) {
              _context6.n = 2;
              break;
            }
            throw new Error("Không thể tải cấu hình âm thanh");
          case 2:
            _context6.n = 3;
            return response.json();
          case 3:
            data = _context6.v;
            return _context6.a(2, {
              start: new Audio(data.start),
              stop: new Audio(data.stop),
              success: new Audio(data.success)
            });
          case 4:
            _context6.p = 4;
            _t7 = _context6.v;
            console.error('Lỗi khi tải JSON âm thanh:', _t7);
            return _context6.a(2, null);
        }
      }, _callee5, null, [[0, 4]]);
    }));
    return _loadAllSounds.apply(this, arguments);
  }
  function initVoiceRecognition() {
    return _initVoiceRecognition.apply(this, arguments);
  }
  function _initVoiceRecognition() {
    _initVoiceRecognition = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee6() {
      var micButtons, recordingPopup, closePopupBtn, currentInput, currentMicBtn, BASE_URL, soundLibrary, startSound, stopSound, successSound, handleSuccess, voice, recognitionTimeout, closePopup;
      return _regenerator().w(function (_context7) {
        while (1) switch (_context7.n) {
          case 0:
            // 1. Lấy tất cả các nút mic có trên trang
            micButtons = document.querySelectorAll(".button-mic");
            recordingPopup = document.getElementById("recordingPopup");
            closePopupBtn = document.getElementById("closePopupBtn");
            if (!(micButtons.length === 0 || !recordingPopup || !closePopupBtn)) {
              _context7.n = 1;
              break;
            }
            return _context7.a(2);
          case 1:
            // Biến lưu trữ ô input hiện đang được kích hoạt bởi mic nào
            currentInput = null;
            currentMicBtn = null; // Khởi tạo thư viện âm thanh
            BASE_URL = window.location.origin; // Trả về https://petstore.com
            _context7.n = 2;
            return loadAllSounds("".concat(BASE_URL, "/sys/sys.json"));
          case 2:
            soundLibrary = _context7.v;
            if (soundLibrary) {
              _context7.n = 3;
              break;
            }
            return _context7.a(2);
          case 3:
            startSound = soundLibrary.start, stopSound = soundLibrary.stop, successSound = soundLibrary.success; // 2. Định nghĩa logic xử lý khi có kết quả
            handleSuccess = function handleSuccess(transcript) {
              if (currentInput) {
                currentInput.value = transcript;
                currentInput.focus();

                // Phát âm thanh thành công
                if (successSound) {
                  successSound.currentTime = 0;
                  successSound.play().catch(function (e) {
                    return console.log("Audio Error:", e);
                  });
                }

                // Tự động submit form chứa input đó
                var parentForm = currentInput.closest('form');
                if (parentForm) {
                  parentForm.submit();
                }
              }

              // Đóng popup
              closePopup();
            }; // 3. Khởi tạo Engine
            voice = new VoiceEngine(handleSuccess);
            recognitionTimeout = null; // Hàm đóng popup và reset trạng thái
            closePopup = function closePopup() {
              if (recognitionTimeout) clearTimeout(recognitionTimeout);
              if (currentMicBtn) currentMicBtn.classList.remove("active");
              recordingPopup.style.display = "none";
              voice.abort();
            }; // 4. Gán sự kiện cho TẤT CẢ các nút mic
            micButtons.forEach(function (btn) {
              btn.addEventListener("click", function () {
                // Xác định input tương ứng nằm cùng form với nút mic này
                var parentForm = this.closest('form');
                currentInput = parentForm.querySelector('input[type="text"]');
                currentMicBtn = this;
                if (recognitionTimeout) clearTimeout(recognitionTimeout);
                currentMicBtn.classList.add("active");
                recordingPopup.style.display = "block";
                if (startSound) {
                  startSound.currentTime = 0;
                  startSound.play().catch(function (e) {
                    return console.log("Audio Error:", e);
                  });
                }
                recognitionTimeout = setTimeout(function () {
                  voice.start();
                }, 1000);
              });
            });

            // 5. Sự kiện nút đóng popup
            closePopupBtn.addEventListener("click", function () {
              if (stopSound) {
                stopSound.currentTime = 0;
                stopSound.play().catch(function (e) {
                  return console.log("Audio Error:", e);
                });
              }
              closePopup();
            });
          case 4:
            return _context7.a(2);
        }
      }, _callee6);
    }));
    return _initVoiceRecognition.apply(this, arguments);
  }
  document.addEventListener('DOMContentLoaded', function (e) {
    handleSearch();
    initVoiceRecognition();
  });
})();