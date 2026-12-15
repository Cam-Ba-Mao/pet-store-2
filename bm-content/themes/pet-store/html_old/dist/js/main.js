"use strict";

function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _classCallCheck(a, n) { if (!(a instanceof n)) throw new TypeError("Cannot call a class as a function"); }
function _defineProperties(e, r) { for (var t = 0; t < r.length; t++) { var o = r[t]; o.enumerable = o.enumerable || !1, o.configurable = !0, "value" in o && (o.writable = !0), Object.defineProperty(e, _toPropertyKey(o.key), o); } }
function _createClass(e, r, t) { return r && _defineProperties(e.prototype, r), t && _defineProperties(e, t), Object.defineProperty(e, "prototype", { writable: !1 }), e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, r) { if ("object" != _typeof(t) || !t) return t; var e = t[Symbol.toPrimitive]; if (void 0 !== e) { var i = e.call(t, r || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === r ? String : Number)(t); }
function _regeneratorValues(e) { if (null != e) { var t = e["function" == typeof Symbol && Symbol.iterator || "@@iterator"], r = 0; if (t) return t.call(e); if ("function" == typeof e.next) return e; if (!isNaN(e.length)) return { next: function next() { return e && r >= e.length && (e = void 0), { value: e && e[r++], done: !e }; } }; } throw new TypeError(_typeof(e) + " is not iterable"); }
function _regeneratorKeys(e) { var n = Object(e), r = []; for (var t in n) r.unshift(t); return function e() { for (; r.length;) if ((t = r.pop()) in n) return e.value = t, e.done = !1, e; return e.done = !0, e; }; }
function _regenerator() { /*! regenerator-runtime -- Copyright (c) 2014-present, Facebook, Inc. -- license (MIT): https://github.com/babel/babel/blob/main/packages/babel-helpers/LICENSE */ var e, t, r = "function" == typeof Symbol ? Symbol : {}, n = r.iterator || "@@iterator", o = r.toStringTag || "@@toStringTag"; function i(r, n, o, i) { var c = n && n.prototype instanceof Generator ? n : Generator, u = Object.create(c.prototype); return _regeneratorDefine2(u, "_invoke", function (r, n, o) { var i, c, u, f = 0, p = o || [], y = !1, G = { p: 0, n: 0, v: e, a: d, f: d.bind(e, 4), d: function d(t, r) { return i = t, c = 0, u = e, G.n = r, a; } }; function d(r, n) { for (c = r, u = n, t = 0; !y && f && !o && t < p.length; t++) { var o, i = p[t], d = G.p, l = i[2]; r > 3 ? (o = l === n) && (u = i[(c = i[4]) ? 5 : (c = 3, 3)], i[4] = i[5] = e) : i[0] <= d && ((o = r < 2 && d < i[1]) ? (c = 0, G.v = n, G.n = i[1]) : d < l && (o = r < 3 || i[0] > n || n > l) && (i[4] = r, i[5] = n, G.n = l, c = 0)); } if (o || r > 1) return a; throw y = !0, n; } return function (o, p, l) { if (f > 1) throw TypeError("Generator is already running"); for (y && 1 === p && d(p, l), c = p, u = l; (t = c < 2 ? e : u) || !y;) { i || (c ? c < 3 ? (c > 1 && (G.n = -1), d(c, u)) : G.n = u : G.v = u); try { if (f = 2, i) { if (c || (o = "next"), t = i[o]) { if (!(t = t.call(i, u))) throw TypeError("iterator result is not an object"); if (!t.done) return t; u = t.value, c < 2 && (c = 0); } else 1 === c && (t = i.return) && t.call(i), c < 2 && (u = TypeError("The iterator does not provide a '" + o + "' method"), c = 1); i = e; } else if ((t = (y = G.n < 0) ? u : r.call(n, G)) !== a) break; } catch (t) { i = e, c = 1, u = t; } finally { f = 1; } } return { value: t, done: y }; }; }(r, o, i), !0), u; } var a = {}; function Generator() {} function GeneratorFunction() {} function GeneratorFunctionPrototype() {} t = Object.getPrototypeOf; var c = [][n] ? t(t([][n]())) : (_regeneratorDefine2(t = {}, n, function () { return this; }), t), u = GeneratorFunctionPrototype.prototype = Generator.prototype = Object.create(c); function f(e) { return Object.setPrototypeOf ? Object.setPrototypeOf(e, GeneratorFunctionPrototype) : (e.__proto__ = GeneratorFunctionPrototype, _regeneratorDefine2(e, o, "GeneratorFunction")), e.prototype = Object.create(u), e; } return GeneratorFunction.prototype = GeneratorFunctionPrototype, _regeneratorDefine2(u, "constructor", GeneratorFunctionPrototype), _regeneratorDefine2(GeneratorFunctionPrototype, "constructor", GeneratorFunction), GeneratorFunction.displayName = "GeneratorFunction", _regeneratorDefine2(GeneratorFunctionPrototype, o, "GeneratorFunction"), _regeneratorDefine2(u), _regeneratorDefine2(u, o, "Generator"), _regeneratorDefine2(u, n, function () { return this; }), _regeneratorDefine2(u, "toString", function () { return "[object Generator]"; }), (_regenerator = function _regenerator() { return { w: i, m: f }; })(); }
function _regeneratorDefine2(e, r, n, t) { var i = Object.defineProperty; try { i({}, "", {}); } catch (e) { i = 0; } _regeneratorDefine2 = function _regeneratorDefine(e, r, n, t) { function o(r, n) { _regeneratorDefine2(e, r, function (e) { return this._invoke(r, n, e); }); } r ? i ? i(e, r, { value: n, enumerable: !t, configurable: !t, writable: !t }) : e[r] = n : (o("next", 0), o("throw", 1), o("return", 2)); }, _regeneratorDefine2(e, r, n, t); }
function asyncGeneratorStep(n, t, e, r, o, a, c) { try { var i = n[a](c), u = i.value; } catch (n) { return void e(n); } i.done ? t(u) : Promise.resolve(u).then(r, o); }
function _asyncToGenerator(n) { return function () { var t = this, e = arguments; return new Promise(function (r, o) { var a = n.apply(t, e); function _next(n) { asyncGeneratorStep(a, r, o, _next, _throw, "next", n); } function _throw(n) { asyncGeneratorStep(a, r, o, _next, _throw, "throw", n); } _next(void 0); }); }; }
/* ==========================================================================
## Function Helper
========================================================================== */
var scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;

// Đổi tên để không trùng với window.scrollY
var lastScrollPosition = 0;
function lockBody() {
  // Lấy vị trí cuộn chính xác từ documentElement như bạn đã tìm ra trước đó
  lastScrollPosition = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
  document.body.style.cssText = "\n        position: fixed;\n        top: -".concat(lastScrollPosition, "px;\n        left: 0;\n        width: 100%;\n        padding-right: ").concat(scrollbarWidth, "px;\n        overflow: hidden;\n    ");
}
function unlockBody() {
  document.body.style.cssText = '';
  // Cuộn về đúng vị trí đã lưu
  window.scrollTo(0, lastScrollPosition);
}
function openPopupOverlay() {
  var speed = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 300;
  // 1. Kiểm tra nếu overlay đã tồn tại thì thoát
  if (document.querySelector('.bm-popup-overlay')) return;

  // 2. Tạo phần tử overlay
  var overlay = document.createElement('div');
  overlay.className = 'bm-popup-overlay';

  // Thiết lập style ban đầu để thực hiện hiệu ứng fadeIn
  overlay.style.opacity = '0';
  overlay.style.display = 'block';
  overlay.style.transition = "opacity ".concat(speed, "ms ease");

  // 3. Thêm vào body
  document.body.appendChild(overlay);

  // 4. Khóa cuộn và bù trừ padding để tránh giật màn hình
  lockBody();
  document.body.style.paddingRight = "".concat(scrollbarWidth, "px");

  // 5. Kích hoạt hiệu ứng fadeIn (dùng setTimeout để trình duyệt kịp render)
  setTimeout(function () {
    overlay.style.opacity = '.8';
  }, 10);
}
function closePopupOverlay() {
  var speed = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 300;
  var overlay = document.querySelector('.bm-popup-overlay');
  if (!overlay) return;

  // 1. Thực hiện hiệu ứng fadeOut
  overlay.style.opacity = '0';

  // 2. Chờ hiệu ứng kết thúc rồi mới xóa element và mở khóa scroll
  setTimeout(function () {
    if (overlay.parentNode) {
      overlay.parentNode.removeChild(overlay);
    }
    unlockBody();
    document.body.style.paddingRight = '';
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
  var header = document.querySelector('header.bm-header');

  // Ghi trước (safe)
  root.style.setProperty("--vh", window.innerHeight / 100 + "px");

  // Đợi sang frame tiếp theo mới đọc layout
  requestAnimationFrame(function () {
    var headerHeight = header.getBoundingClientRect().height; // không ép reflow
    root.style.setProperty('--mh', headerHeight + 'px');
  });
}
function intAOS() {
  AOS.init({
    disable: false,
    startEvent: 'DOMContentLoaded',
    initClassName: 'aos-init',
    animatedClassName: 'aos-animate',
    useClassNames: false,
    disableMutationObserver: false,
    debounceDelay: 50,
    throttleDelay: 99,
    offset: 0,
    delay: 300,
    duration: 400,
    easing: 'ease',
    once: false,
    mirror: true,
    anchorPlacement: 'top-bottom'
  });
}
var loco; // LocomotiveScroll instance
function initLocomotive() {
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
function initDatepicker() {
  var selector = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : '.hasDatepicker';
  var lang = document.documentElement.lang || 'vi'; // ví dụ: 'vi' hoặc 'en'

  var i18n_vi = {
    previousMonth: 'Tháng trước',
    nextMonth: 'Tháng sau',
    months: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
    weekdays: ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'],
    weekdaysShort: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
  };
  var i18n_en = {
    previousMonth: 'Previous Month',
    nextMonth: 'Next Month',
    months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    weekdays: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
    weekdaysShort: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
  };
  var i18n = lang.startsWith('vi') ? i18n_vi : i18n_en;
  function formatDateLocal(date) {
    var day = ('0' + date.getDate()).slice(-2);
    var month = ('0' + (date.getMonth() + 1)).slice(-2);
    var year = date.getFullYear();
    return "".concat(day, "/").concat(month, "/").concat(year);
  }
  function parseDateLocal(dateString) {
    var parts = dateString.split('/');
    var day = parseInt(parts[0], 10);
    var month = parseInt(parts[1], 10) - 1; // tháng bắt đầu từ 0
    var year = parseInt(parts[2], 10);
    return new Date(year, month, day);
  }
  document.querySelectorAll(selector).forEach(function (input) {
    new Pikaday({
      field: input,
      format: 'DD/MM/YYYY',
      // chỉ dùng để hiển thị picker, ko ảnh hưởng input
      toString: formatDateLocal,
      parse: parseDateLocal,
      i18n: i18n,
      firstDay: 1 // bắt đầu từ thứ hai
    });
  });
}
function handleNotice() {
  document.addEventListener('click', function (e) {
    // --- 1. Xử lý click nút đóng thông báo ---
    if (e.target.matches('button.notice-dismiss')) {
      var el = e.target.parentNode;

      // Hiệu ứng fadeOut thủ công (400ms)
      el.style.transition = 'opacity 0.4s';
      el.style.opacity = '0';
      setTimeout(function () {
        return el.remove();
      }, 400);
      return;
    }
  });
}
window.addEventListener('resize', function () {
  getRootVars();
});
document.addEventListener('DOMContentLoaded', function () {
  getRootVars();
  intAOS();
  initLocomotive();
  initDatepicker();
  handleNotice();
});

/* ==========================================================================
## General
========================================================================== */

/**
 * Kiểm tra hợp lệ cho một input hoặc select
 * @param {HTMLElement} el - input hoặc select cần kiểm tra
 * @param {number} countError - tổng lỗi trước đó (nếu dùng trong vòng lặp)
 * @returns {number} - tổng lỗi sau khi kiểm tra
 */
function validateInput(el) {
  var countError = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : 0;
  var group = el.closest('.bm-field');
  if (!group) return countError;
  var value = el.value.trim();
  var lang = document.documentElement.lang || 'en';
  var type = el.type || el.tagName.toLowerCase();
  var dataType = el.dataset.type || type;
  var labelEl = group.querySelector('.bm-field-label:not(.bm-field-label-inline)');
  var labelText = '';
  if (labelEl) {
    var label = labelEl.cloneNode(true);
    // loại bỏ dấu * nếu có
    label.querySelectorAll('.bm-required-label').forEach(function (el) {
      return el.remove();
    });
    labelText = label.textContent.trim() + ' ';
  }
  var errorMsg = group.querySelector('.invalid-message');
  if (!errorMsg) {
    errorMsg = document.createElement('div');
    errorMsg.className = 'invalid-message';
    group.appendChild(errorMsg);
  }

  // Reset trước
  group.classList.remove('bm-has-error');
  errorMsg.style.display = 'none';
  errorMsg.textContent = '';

  // Danh sách thông báo
  var messages = {
    required: lang === 'vi' ? 'là bắt buộc.' : 'is required.',
    email: lang === 'vi' ? 'Email không hợp lệ.' : 'Invalid email address.',
    tel: lang === 'vi' ? 'Số điện thoại không hợp lệ.' : 'Invalid phone number.',
    maxlength: function maxlength(max) {
      return lang === 'vi' ? "Kh\xF4ng \u0111\u01B0\u1EE3c v\u01B0\u1EE3t qu\xE1 ".concat(max, " k\xFD t\u1EF1.") : "Must not exceed ".concat(max, " characters.");
    }
  };

  // Bắt đầu kiểm tra
  if (el.hasAttribute('required') && !value && dataType !== 'signature') {
    group.classList.add('bm-has-error');
    errorMsg.textContent = labelText + messages.required;
    errorMsg.style.display = 'block';
    return countError + 1;
  }
  if ((type === 'radio' || type === 'checkbox') && el.hasAttribute('required')) {
    var name = el.name;
    var form = el.closest('form');
    var groupInputs = form.querySelectorAll("[name=\"".concat(name, "\"]"));
    var checked = Array.from(groupInputs).some(function (input) {
      return input.checked;
    });
    if (!checked) {
      group.classList.add('bm-has-error');
      errorMsg.textContent = labelText + messages.required;
      errorMsg.style.display = 'block';
      return countError + 1;
    } else {
      // ✅ có chọn thì clear error
      group.classList.remove('bm-has-error');
      errorMsg.style.display = 'none';
      errorMsg.textContent = '';
    }
  }
  if (type === 'email' && value) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(value)) {
      group.classList.add('bm-has-error');
      errorMsg.textContent = messages.email;
      errorMsg.style.display = 'block';
      return countError + 1;
    }
  }
  if (type === 'tel' && value) {
    var phoneRegex = /^[0-9]{8,15}$/;
    if (!phoneRegex.test(value)) {
      group.classList.add('bm-has-error');
      errorMsg.textContent = messages.tel;
      errorMsg.style.display = 'block';
      return countError + 1;
    }
  }
  if (el.hasAttribute('maxlength')) {
    var max = parseInt(el.getAttribute('maxlength'));
    if (value.length > max) {
      group.classList.add('bm-has-error');
      errorMsg.textContent = messages.maxlength(max);
      errorMsg.style.display = 'block';
      return countError + 1;
    }
  }

  // ===== SIGNATURE VALIDATION =====
  if (dataType === 'signature' && el.hasAttribute('required')) {
    if (!value) {
      group.classList.add('bm-has-error');
      errorMsg.textContent = labelText + messages.required;
      errorMsg.style.display = 'block';
      return countError + 1;
    }
  }
  return countError;
}
function validateForm(form) {
  var countError = 0;
  var inputs = form.querySelectorAll('.bm-form-control, \
        input[type="radio"][required], \
        input[type="checkbox"][required], \
        input[data-type="signature"]');

  // 1. Validate toàn bộ form
  inputs.forEach(function (input) {
    countError = validateInput(input, countError);
  });

  // 2. Nếu có lỗi → bind event để validate lại khi user sửa
  if (countError > 0) {
    // Lấy tất cả group đang lỗi
    var errorGroups = form.querySelectorAll(".bm-has-error");
    errorGroups.forEach(function (group) {
      var groupInputs = group.querySelectorAll(".bm-form-control, input[type='radio'], input[type='checkbox']");
      groupInputs.forEach(function (input) {
        // RADIO / CHECKBOX → change
        if (input.type === "radio" || input.type === "checkbox") {
          if (!input.dataset.changeBound) {
            input.addEventListener("change", function () {
              var name = input.name;
              if (!name) return;
              var representative = form.querySelector("input[name=\"".concat(name, "\"][required]")) || form.querySelector("input[name=\"".concat(name, "\"]"));
              if (representative) {
                validateInput(representative);
              }
            });
            input.dataset.changeBound = "1";
          }
        }
        // INPUT THƯỜNG → blur
        else {
          if (!input.dataset.blurBound) {
            input.addEventListener("blur", function () {
              validateInput(input);
            });
            input.dataset.blurBound = "1";
          }
        }
      });
    });

    // focus vào field lỗi đầu tiên
    var firstError = form.querySelector('.bm-has-error input, .bm-has-error textarea, .bm-has-error select');
    if (firstError) firstError.focus();
    return false;
  }
  return true;
}
var BMCore = {
  getCsrfToken: function getCsrfToken() {
    var _document$querySelect;
    return (_document$querySelect = document.querySelector('meta[name="csrf-token"]')) === null || _document$querySelect === void 0 ? void 0 : _document$querySelect.getAttribute('content');
  },
  refreshCsrfToken: function () {
    var _refreshCsrfToken = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee() {
      var res, data, _t;
      return _regenerator().w(function (_context) {
        while (1) switch (_context.p = _context.n) {
          case 0:
            _context.p = 0;
            _context.n = 1;
            return fetch('/refresh-csrf');
          case 1:
            res = _context.v;
            _context.n = 2;
            return res.json();
          case 2:
            data = _context.v;
            document.querySelector('meta[name="csrf-token"]').setAttribute('content', data.token);
            _context.n = 4;
            break;
          case 3:
            _context.p = 3;
            _t = _context.v;
            console.error('Không thể làm mới CSRF token:', _t);
            alert('Phiên làm việc đã hết. Vui lòng tải lại trang.');
            location.reload();
          case 4:
            return _context.a(2);
        }
      }, _callee, null, [[0, 3]]);
    }));
    function refreshCsrfToken() {
      return _refreshCsrfToken.apply(this, arguments);
    }
    return refreshCsrfToken;
  }(),
  ajax: function () {
    var _ajax = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee2(url, data) {
      var res, newToken;
      return _regenerator().w(function (_context2) {
        while (1) switch (_context2.n) {
          case 0:
            _context2.n = 1;
            return fetch(url, {
              method: 'POST',
              headers: {
                'X-CSRF-TOKEN': BMCore.getCsrfToken()
              },
              body: data
            });
          case 1:
            res = _context2.v;
            if (!(res.status === 419)) {
              _context2.n = 4;
              break;
            }
            console.warn('CSRF hết hạn, làm mới token...');
            _context2.n = 2;
            return BMCore.refreshCsrfToken();
          case 2:
            // Cập nhật token mới vào thẻ meta
            newToken = BMCore.getCsrfToken();
            _context2.n = 3;
            return fetch(url, {
              method: 'POST',
              headers: newToken ? {
                'X-CSRF-TOKEN': newToken
              } : {},
              body: data
            });
          case 3:
            return _context2.a(2, _context2.v);
          case 4:
            return _context2.a(2, res);
        }
      }, _callee2);
    }));
    function ajax(_x, _x2) {
      return _ajax.apply(this, arguments);
    }
    return ajax;
  }(),
  showCuteAlert: function showCuteAlert() {
    alert("🛑 Xin lỗi! Nội dung được bảo vệ bản quyền bởi PetStore. Vui lòng liên hệ bộ phận Marketing (096.181.4411) để được hỗ trợ. Cảm ơn bạn! 💖");
  },
  protect: function protect() {
    // Vô hiệu hóa chuột phải
    document.addEventListener('contextmenu', function (e) {
      e.preventDefault();
      BMCore.showCuteAlert();
    });

    // Vô hiệu hóa tổ hợp phím Ctrl + C, Ctrl + X, Ctrl + U, Ctrl + S, Ctrl + A
    document.addEventListener('keydown', function (e) {
      if (e.ctrlKey && ['u'].indexOf(e.key.toLowerCase()) !== -1) {
        e.preventDefault();
        BMCore.showCuteAlert();
      }
      // Vô hiệu hóa phím F12 (DevTools)
      if (e.key === 'F12') {
        e.preventDefault();
        BMCore.showCuteAlert();
      }
    });
  }
};

// Run functions
// BMCore.protect();

// Main functions
(function () {
  // 1. Khởi tạo Select (Đã là JS thuần, giữ nguyên và tối ưu nhẹ)
  function initSelect() {
    document.querySelectorAll(".bm-field.field-select select:not([multiple])").forEach(function (select) {
      select.addEventListener("focus", function () {
        return select.classList.add("open");
      });
      select.addEventListener("change", function () {
        return select.classList.remove("open");
      });
      select.addEventListener("blur", function () {
        return select.classList.remove("open");
      });
    });
  }

  // 2. Cuộn mượt tới Anchor (Thay thế $.animate)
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
            behavior: 'smooth' // Thay thế cho animate 1000ms
          });
        }
      }
    });
  }

  // 3. Xử lý LightGallery
  function handleLightGallery() {
    // Gallery chính (Sử dụng Event Delegation)
    document.addEventListener('click', function (e) {
      var galleryBtn = e.target.closest('.bm-light-gallery');
      if (!galleryBtn) return;
      e.preventDefault();
      var sourcesData = galleryBtn.getAttribute('data-sources');
      var sources = JSON.parse(sourcesData || "[]");
      var dynamicGallery = window.lightGallery(galleryBtn, {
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

    // Gallery theo danh sách Item
    document.addEventListener('click', function (e) {
      var item = e.target.closest('.bm-light-gallery-item');
      if (!item) return;
      e.preventDefault();
      var parentList = item.closest('.bm-light-gallery-list');
      if (!parentList) return;

      // Lấy tất cả items để xác định index
      var allItems = Array.from(parentList.querySelectorAll('.bm-light-gallery-item'));
      var index = allItems.indexOf(item);

      // Thu thập nguồn ảnh từ các thẻ img bên trong list
      var sources = Array.from(parentList.querySelectorAll('img')).map(function (img) {
        return {
          src: img.getAttribute('src'),
          thumb: img.getAttribute('src'),
          subHtml: img.getAttribute('alt') || ''
        };
      });
      var dynamicGallery = window.lightGallery(item, {
        dynamic: true,
        plugins: [lgVideo, lgAutoplay],
        dynamicEl: sources,
        download: false,
        counter: false,
        slideShowAutoplay: sources.length > 1,
        autoplayControls: false,
        autoplayVideoOnSlide: true
      });
      dynamicGallery.openGallery(index);
    });
  }

  // Khởi tạo khi DOM sẵn sàng
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      initSelect();
      initAnchorScroll();
      handleLightGallery();
    });
  } else {
    initSelect();
    initAnchorScroll();
    handleLightGallery();
  }
})();
(function () {
  function wcFragmentRefresh() {
    return _wcFragmentRefresh.apply(this, arguments);
  }
  function _wcFragmentRefresh() {
    _wcFragmentRefresh = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee4() {
      var data, res, result, _loop, selector, _t3, _t4, _t5;
      return _regenerator().w(function (_context5) {
        while (1) switch (_context5.p = _context5.n) {
          case 0:
            data = new FormData();
            data.append('action', 'wc_fragment_refresh');
            data.append('lang', bm_vars.current_lang);
            _context5.p = 1;
            _context5.n = 2;
            return BMCore.ajax(bm_vars.ajax_url, data);
          case 2:
            res = _context5.v;
            _context5.n = 3;
            return res.json();
          case 3:
            result = _context5.v;
            if (!result.fragments) {
              _context5.n = 6;
              break;
            }
            _loop = /*#__PURE__*/_regenerator().m(function _loop(selector) {
              var elements;
              return _regenerator().w(function (_context4) {
                while (1) switch (_context4.n) {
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
                    return _context4.a(2);
                }
              }, _loop);
            });
            _t3 = _regeneratorKeys(result.fragments);
          case 4:
            if ((_t4 = _t3()).done) {
              _context5.n = 6;
              break;
            }
            selector = _t4.value;
            return _context5.d(_regeneratorValues(_loop(selector)), 5);
          case 5:
            _context5.n = 4;
            break;
          case 6:
            _context5.n = 8;
            break;
          case 7:
            _context5.p = 7;
            _t5 = _context5.v;
            console.error('Lỗi khi cập nhật giỏ hàng:', _t5);
          case 8:
            return _context5.a(2);
        }
      }, _callee4, null, [[1, 7]]);
    }));
    return _wcFragmentRefresh.apply(this, arguments);
  }
  function removeProductInCartPopup() {
    document.addEventListener('click', /*#__PURE__*/function () {
      var _ref = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee3(e) {
        var btn, productId, variationId, data, cartPopupOuter, cartBody, res, result, _t2;
        return _regenerator().w(function (_context3) {
          while (1) switch (_context3.p = _context3.n) {
            case 0:
              // Tìm nút xóa gần nhất với phần tử được click
              btn = e.target.closest('.bm-cart-box-products__remove');
              if (!btn) {
                _context3.n = 6;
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
              _context3.p = 1;
              _context3.n = 2;
              return BMCore.ajax(bm_vars.ajax_url, data);
            case 2:
              res = _context3.v;
              _context3.n = 3;
              return res.json();
            case 3:
              result = _context3.v;
              if (result.success) {
                // Refresh UI bằng CustomEvent
                document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
              } else {
                alert(result.message || 'Lỗi xóa sản phẩm');
              }
              _context3.n = 5;
              break;
            case 4:
              _context3.p = 4;
              _t2 = _context3.v;
              console.error('Lỗi khi xóa sản phẩm:', _t2);
              alert('Đã có lỗi xảy ra, vui lòng thử lại.');
            case 5:
              _context3.p = 5;
              // Xóa class loading trong khối finally để đảm bảo 
              // overlay luôn được gỡ bỏ dù thành công hay thất bại
              if (cartPopupOuter) cartPopupOuter.classList.remove('is-loading-overlay');
              if (cartBody) cartBody.classList.remove('is-loading-overlay');
              return _context3.f(5);
            case 6:
              return _context3.a(2);
          }
        }, _callee3, null, [[1, 4, 5, 6]]);
      }));
      return function (_x3) {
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
  function update_item_cart(_x4, _x5) {
    return _update_item_cart.apply(this, arguments);
  }
  function _update_item_cart() {
    _update_item_cart = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee5(key, qty) {
      var popupOuter, bodyCart, formData, res, data, _t6;
      return _regenerator().w(function (_context6) {
        while (1) switch (_context6.p = _context6.n) {
          case 0:
            if (!isRun) {
              _context6.n = 1;
              break;
            }
            return _context6.a(2);
          case 1:
            isRun = true;
            popupOuter = document.querySelector('#cart-popup .bm-cart-popup__outer');
            bodyCart = document.querySelector('.bm-cart .bm-cart__body'); // Hiển thị loading
            [popupOuter, bodyCart].forEach(function (el) {
              return el === null || el === void 0 ? void 0 : el.classList.add('is-loading-overlay');
            });
            _context6.p = 2;
            // Sử dụng FormData thay vì URLSearchParams → tương thích tốt hơn
            formData = new FormData();
            formData.append('action', 'update_cart');
            formData.append('key', key);
            formData.append('qty', qty);
            _context6.n = 3;
            return BMCore.ajax(bm_vars.ajax_url, formData);
          case 3:
            res = _context6.v;
            _context6.n = 4;
            return res.json();
          case 4:
            data = _context6.v;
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
            _context6.n = 6;
            break;
          case 5:
            _context6.p = 5;
            _t6 = _context6.v;
            console.error('Lỗi update cart:', _t6);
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
            return _context6.a(2);
        }
      }, _callee5, null, [[2, 5]]);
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

      // Gọi hàm lockBody (giả định hàm này đã được định nghĩa ở chỗ khác)
      if (typeof lockBody === "function") lockBody();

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

        // Gọi hàm unlockBody
        if (typeof unlockBody === "function") unlockBody();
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
    var logoHeader = document.querySelector('.brand-logo');
    var groupCTA = document.querySelector(".bm-header__cta");
    var headerMobile = document.querySelector(".bm-header__mobile");
    var headerDesktop = document.querySelector(".bm-header__desktop--wrap");
    if (!headerDesktop && !headerMobile) return;
    if (wWin < 992) {
      headerMobile.prepend(logoHeader);
      headerMobile.querySelector(".bm-header__mobile--wrap").prepend(groupCTA);
    } else {
      headerDesktop.prepend(logoHeader);
      headerDesktop.querySelector(".bm-header__desktop--left").append(groupCTA);
      if (lastWindowWidth < 992) {
        document.querySelectorAll(".bm-navbar-nav .sub-menu").forEach(function (el) {
          el.removeAttribute("style");
          el.classList.remove("is-show");
        });
        document.querySelectorAll(".menu-item-has-children.caret").forEach(function (el) {
          return el.classList.remove("caret");
        });
      }
    }
    lastWindowWidth = wWin; // Cập nhật lại kích thước màn hình sau khi resize
  };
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

            // Đừng quên unlockBody nếu bạn có dùng ở hàm handleNavCollapse
            if (typeof unlockBody === "function") unlockBody();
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
  function loadSound(_x6) {
    return _loadSound.apply(this, arguments);
  }
  function _loadSound() {
    _loadSound = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee6(name) {
      var data, res, result, _t7;
      return _regenerator().w(function (_context7) {
        while (1) switch (_context7.p = _context7.n) {
          case 0:
            data = new FormData();
            data.append('action', 'sound');
            data.append('name', name);
            if (!(typeof bm_vars === 'undefined')) {
              _context7.n = 1;
              break;
            }
            return _context7.a(2);
          case 1:
            _context7.p = 1;
            _context7.n = 2;
            return BMCore.ajax(bm_vars.ajax_url, data);
          case 2:
            res = _context7.v;
            _context7.n = 3;
            return res.json();
          case 3:
            result = _context7.v;
            return _context7.a(2, new Audio(result.audio));
          case 4:
            _context7.p = 4;
            _t7 = _context7.v;
            console.error('Lỗi khi tạo audio:', _t7);
          case 5:
            return _context7.a(2);
        }
      }, _callee6, null, [[1, 4]]);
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
  function loadAllSounds(_x7) {
    return _loadAllSounds.apply(this, arguments);
  }
  function _loadAllSounds() {
    _loadAllSounds = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee7(jsonPath) {
      var response, data, _t8;
      return _regenerator().w(function (_context8) {
        while (1) switch (_context8.p = _context8.n) {
          case 0:
            _context8.p = 0;
            _context8.n = 1;
            return fetch(jsonPath);
          case 1:
            response = _context8.v;
            if (response.ok) {
              _context8.n = 2;
              break;
            }
            throw new Error("Không thể tải cấu hình âm thanh");
          case 2:
            _context8.n = 3;
            return response.json();
          case 3:
            data = _context8.v;
            return _context8.a(2, {
              start: new Audio(data.start),
              stop: new Audio(data.stop),
              success: new Audio(data.success)
            });
          case 4:
            _context8.p = 4;
            _t8 = _context8.v;
            console.error('Lỗi khi tải JSON âm thanh:', _t8);
            return _context8.a(2, null);
        }
      }, _callee7, null, [[0, 4]]);
    }));
    return _loadAllSounds.apply(this, arguments);
  }
  function initVoiceRecognition() {
    return _initVoiceRecognition.apply(this, arguments);
  }
  function _initVoiceRecognition() {
    _initVoiceRecognition = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee8() {
      var micButtons, recordingPopup, closePopupBtn, currentInput, currentMicBtn, BASE_URL, soundLibrary, startSound, stopSound, successSound, handleSuccess, voice, recognitionTimeout, closePopup;
      return _regenerator().w(function (_context9) {
        while (1) switch (_context9.n) {
          case 0:
            // 1. Lấy tất cả các nút mic có trên trang
            micButtons = document.querySelectorAll(".button-mic");
            recordingPopup = document.getElementById("recordingPopup");
            closePopupBtn = document.getElementById("closePopupBtn");
            if (!(micButtons.length === 0 || !recordingPopup || !closePopupBtn)) {
              _context9.n = 1;
              break;
            }
            return _context9.a(2);
          case 1:
            // Biến lưu trữ ô input hiện đang được kích hoạt bởi mic nào
            currentInput = null;
            currentMicBtn = null; // Khởi tạo thư viện âm thanh
            BASE_URL = window.location.origin; // Trả về https://petstore.com
            _context9.n = 2;
            return loadAllSounds("".concat(BASE_URL, "/sys/sys.json"));
          case 2:
            soundLibrary = _context9.v;
            if (soundLibrary) {
              _context9.n = 3;
              break;
            }
            return _context9.a(2);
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
            return _context9.a(2);
        }
      }, _callee8);
    }));
    return _initVoiceRecognition.apply(this, arguments);
  }
  document.addEventListener('DOMContentLoaded', function (e) {
    handleNavCollapse();
    handleReizeMenuNav();
    handleSubMenu();
    handleSearch();
    handleScrollHeader();
    initVoiceRecognition();
  });
  var resizeTimer;
  window.addEventListener("resize", function () {
    handleReizeMenuNav();
    clearTimeout(resizeTimer);
  });
})();