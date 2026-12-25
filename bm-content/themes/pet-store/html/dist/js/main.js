function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _classCallCheck(a, n) { if (!(a instanceof n)) throw new TypeError("Cannot call a class as a function"); }
function _defineProperties(r, t) { for (var o = 0; o < t.length; o++) { var i = t[o]; i.enumerable = i.enumerable || !1, i.configurable = !0, "value" in i && (i.writable = !0), Object.defineProperty(r, _toPropertyKey(i.key), i); } }
function _createClass(e, r, t) { return r && _defineProperties(e.prototype, r), t && _defineProperties(e, t), Object.defineProperty(e, "prototype", { writable: !1 }), e; }
function _toPropertyKey(r) { var o = _toPrimitive(r, "string"); return "symbol" == _typeof(o) ? o : o + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }
function _slicedToArray(e, i) { return _iterableToArrayLimit(e, i) || _unsupportedIterableToArray(e, i) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(t, e) { if (t) { if ("string" == typeof t) return _arrayLikeToArray(t, e); var o = {}.toString.call(t).slice(8, -1); return "Object" === o && t.constructor && (o = t.constructor.name), "Map" === o || "Set" === o ? Array.from(t) : "Arguments" === o || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(o) ? _arrayLikeToArray(t, e) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, t) { var e = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { var l, n, i, a, u = [], o = !0, f = !1; try { if (i = (e = e.call(r)).next, 0 === t) { if (Object(e) !== e) return; o = !1; } else for (; !(o = (l = i.call(e)).done) && (u.push(l.value), u.length !== t); o = !0); } catch (r) { f = !0, n = r; } finally { try { if (!o && null != e.return && (a = e.return(), Object(a) !== a)) return; } finally { if (f) throw n; } } return u; } }
function _regenerator() { /*! regenerator-runtime -- Copyright (c) 2014-present, Facebook, Inc. -- license (MIT): https://github.com/babel/babel/blob/main/packages/babel-helpers/LICENSE */ var r, e, o = "function" == typeof Symbol ? Symbol : {}, n = o.iterator || "@@iterator", a = o.toStringTag || "@@toStringTag"; function i(o, n, a, i) { var u = n && n.prototype instanceof Generator ? n : Generator, f = Object.create(u.prototype); return _regeneratorDefine2(f, "_invoke", function (t, o, n) { var a, i, u, f = 0, p = n || [], y = !1, G = { p: 0, n: 0, v: r, a: l, f: l.bind(r, 4), d: function d(t, e) { return a = t, i = 0, u = r, G.n = e, c; } }; function l(t, o) { for (i = t, u = o, e = 0; !y && f && !n && e < p.length; e++) { var n, a = p[e], l = G.p, F = a[2]; t > 3 ? (n = F === o) && (u = a[(i = a[4]) ? 5 : (i = 3, 3)], a[4] = a[5] = r) : a[0] <= l && ((n = t < 2 && l < a[1]) ? (i = 0, G.v = o, G.n = a[1]) : l < F && (n = t < 3 || a[0] > o || o > F) && (a[4] = t, a[5] = o, G.n = F, i = 0)); } if (n || t > 1) return c; throw y = !0, o; } return function (n, p, F) { if (f > 1) throw TypeError("Generator is already running"); for (y && 1 === p && l(p, F), i = p, u = F; (e = i < 2 ? r : u) || !y;) { a || (i ? i < 3 ? (i > 1 && (G.n = -1), l(i, u)) : G.n = u : G.v = u); try { if (f = 2, a) { if (i || (n = "next"), e = a[n]) { if (!(e = e.call(a, u))) throw TypeError("iterator result is not an object"); if (!e.done) return e; u = e.value, i < 2 && (i = 0); } else 1 === i && (e = a.return) && e.call(a), i < 2 && (u = TypeError("The iterator does not provide a '" + n + "' method"), i = 1); a = r; } else if ((e = (y = G.n < 0) ? u : t.call(o, G)) !== c) break; } catch (t) { a = r, i = 1, u = t; } finally { f = 1; } } return { value: e, done: y }; }; }(o, a, i), !0), f; } var c = {}; function Generator() {} function GeneratorFunction() {} function GeneratorFunctionPrototype() {} e = Object.getPrototypeOf; var u = [][n] ? e(e([][n]())) : (_regeneratorDefine2(e = {}, n, function () { return this; }), e), f = GeneratorFunctionPrototype.prototype = Generator.prototype = Object.create(u); function p(r) { return Object.setPrototypeOf ? Object.setPrototypeOf(r, GeneratorFunctionPrototype) : (r.__proto__ = GeneratorFunctionPrototype, _regeneratorDefine2(r, a, "GeneratorFunction")), r.prototype = Object.create(f), r; } return GeneratorFunction.prototype = GeneratorFunctionPrototype, _regeneratorDefine2(f, "constructor", GeneratorFunctionPrototype), _regeneratorDefine2(GeneratorFunctionPrototype, "constructor", GeneratorFunction), GeneratorFunction.displayName = "GeneratorFunction", _regeneratorDefine2(GeneratorFunctionPrototype, a, "GeneratorFunction"), _regeneratorDefine2(f), _regeneratorDefine2(f, a, "Generator"), _regeneratorDefine2(f, n, function () { return this; }), _regeneratorDefine2(f, "toString", function () { return "[object Generator]"; }), (_regenerator = function _regenerator() { return { w: i, m: p }; })(); }
function _regeneratorDefine2(e, r, n, t) { var i = Object.defineProperty; try { i({}, "", {}); } catch (e) { i = 0; } _regeneratorDefine2 = function _regeneratorDefine(e, r, n, t) { function o(r, n) { _regeneratorDefine2(e, r, function (e) { return this._invoke(r, n, e); }); } r ? i ? i(e, r, { value: n, enumerable: !t, configurable: !t, writable: !t }) : e[r] = n : (o("next", 0), o("throw", 1), o("return", 2)); }, _regeneratorDefine2(e, r, n, t); }
function asyncGeneratorStep(n, t, e, r, o, a, c) { try { var i = n[a](c), u = i.value; } catch (n) { return void e(n); } i.done ? t(u) : Promise.resolve(u).then(r, o); }
function _asyncToGenerator(n) { return function () { var t = this, e = arguments; return new Promise(function (r, o) { var a = n.apply(t, e); function _next(n) { asyncGeneratorStep(a, r, o, _next, _throw, "next", n); } function _throw(n) { asyncGeneratorStep(a, r, o, _next, _throw, "throw", n); } _next(void 0); }); }; }
/**
 * Lớp mờ phía sau popup giỏ hàng
 */
function openPopupOverlay() {
  var speed = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 300;
  if (document.querySelector('.bm-popup-overlay')) return;
  var overlay = document.createElement('div');
  overlay.className = 'bm-popup-overlay';
  overlay.style.opacity = '0';
  overlay.style.transition = "opacity ".concat(speed, "ms ease");
  document.body.appendChild(overlay);
  BMLib.lockBody();
  setTimeout(function () {
    return overlay.style.opacity = '0.5';
  }, 10);
}
function closePopupOverlay() {
  var speed = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 300;
  var overlay = document.querySelector('.bm-popup-overlay');
  if (!overlay) return;
  overlay.style.opacity = '0';
  setTimeout(function () {
    overlay.remove();
    BMLib.unlockBody();
  }, speed);
}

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
  var lang = (document.documentElement.lang || 'vi').slice(0, 2);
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
  }()
};

/**
 * --mh là chiều cao thanh đầu trang (kể cả thanh quản trị), dùng cho các khối dính theo màn hình
 */
function getRootVars() {
  var header = document.querySelector('.bm-header');
  if (header) {
    var bar = document.querySelector('.bm-adminbar');
    var height = header.offsetHeight + (bar ? bar.offsetHeight : 0);
    document.documentElement.style.setProperty('--mh', height + 'px');
  }
}
document.addEventListener('DOMContentLoaded', getRootVars);
window.addEventListener('resize', getRootVars);

/**
 * Ô chọn ngày (dd/mm/yyyy), trang nào dùng thì nạp thêm pikaday
 */
function initDatepicker() {
  var selector = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : '.hasDatepicker';
  if (typeof Pikaday === 'undefined') return;
  var lang = document.documentElement.lang || 'vi';
  var names = function names(count, options, date) {
    return Array.from({
      length: count
    }, function (_, i) {
      return date(i).toLocaleDateString(lang, options);
    });
  };
  var month = function month(i) {
    return new Date(2024, i, 1);
  };
  var day = function day(i) {
    return new Date(2024, 0, 7 + i);
  };
  var isVi = lang.startsWith('vi');
  var year = new Date().getFullYear();
  document.querySelectorAll(selector).forEach(function (input) {
    return new Pikaday({
      field: input,
      firstDay: 1,
      yearRange: [year - 100, year],
      maxDate: new Date(),
      toString: function toString(date) {
        return [date.getDate(), date.getMonth() + 1].map(function (n) {
          return String(n).padStart(2, '0');
        }).concat(date.getFullYear()).join('/');
      },
      parse: function parse(text) {
        var _text$split$map = text.split('/').map(Number),
          _text$split$map2 = _slicedToArray(_text$split$map, 3),
          d = _text$split$map2[0],
          m = _text$split$map2[1],
          y = _text$split$map2[2];
        return d && m && y ? new Date(y, m - 1, d) : null;
      },
      i18n: {
        previousMonth: isVi ? 'Tháng trước' : 'Previous month',
        nextMonth: isVi ? 'Tháng sau' : 'Next month',
        months: names(12, {
          month: 'long'
        }, month),
        weekdays: names(7, {
          weekday: 'long'
        }, day),
        weekdaysShort: names(7, {
          weekday: isVi ? 'narrow' : 'short'
        }, day)
      }
    });
  });
}
(function () {
  // Nút lên đầu trang
  document.addEventListener('DOMContentLoaded', function () {
    var button = document.querySelector('.bm-scroll-to-top');
    if (!button) return;
    button.addEventListener('click', function () {
      return window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });
    var update = function update() {
      return button.classList.toggle('visible', window.scrollY > 600);
    };
    window.addEventListener('scroll', update, {
      passive: true
    });
    update();
  });
})();
(function () {
  document.addEventListener('DOMContentLoaded', function () {});
})();
(function () {
  var isMobile = function isMobile() {
    return window.innerWidth < 992;
  };
  function initMenu() {
    var header = document.querySelector('.bm-header');
    var nav = document.getElementById('bm-nav');
    var toggler = document.querySelector('.bm-header-toggler');
    if (!header || !nav || !toggler) return;
    var setOpen = function setOpen(open) {
      if (header.classList.contains('is-active') === open) return;
      header.classList.toggle('is-active', open);
      toggler.setAttribute('aria-expanded', open);
      open ? BMLib.lockBody() : BMLib.unlockBody();
      (open ? nav.querySelector('.bm-nav__close') : toggler).focus();
    };

    // Nút mở menu con, chỉ hiện trên điện thoại
    nav.querySelectorAll('.menu-item-has-children').forEach(function (item) {
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'bm-nav__toggle';
      button.setAttribute('aria-label', item.querySelector('a').textContent.trim());
      button.setAttribute('aria-expanded', 'false');
      item.querySelector(':scope > a').after(button);
      button.addEventListener('click', function () {
        var open = item.classList.toggle('caret');
        item.querySelector(':scope > .sub-menu').classList.toggle('is-show', open);
        button.setAttribute('aria-expanded', open);
      });
    });
    toggler.addEventListener('click', function () {
      return setOpen(true);
    });
    nav.querySelector('.bm-nav__close').addEventListener('click', function () {
      return setOpen(false);
    });
    // Bấm vào lớp mờ (thuộc chính header) hoặc phím Esc thì đóng
    header.addEventListener('click', function (e) {
      return e.target === header && setOpen(false);
    });
    document.addEventListener('keydown', function (e) {
      return e.key === 'Escape' && setOpen(false);
    });
    window.addEventListener('resize', function () {
      return !isMobile() && setOpen(false);
    });
  }

  // body có class scroll-down khi cuộn xuống, scroll-up khi cuộn lên
  function initScrollDirection() {
    var last = window.scrollY;
    window.addEventListener('scroll', function () {
      var current = window.scrollY;
      if (Math.abs(current - last) < 6) return;
      var down = current > last && current > 80;
      document.body.classList.toggle('scroll-down', down);
      document.body.classList.toggle('scroll-up', !down && current > 0);
      last = current;
    }, {
      passive: true
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    initMenu();
    initScrollDirection();
  });
})();
(function () {
  // Âm thanh nằm cạnh file JS này: dist/js/main.min.js → dist/sys/sys.json
  var SOUNDS_URL = new URL('../sys/sys.json', document.currentScript.src).href;
  var handleSearch = function handleSearch() {
    var popup = document.getElementById('search-popup');
    if (!popup) return;
    var input = popup.querySelector('input[type="text"]');
    var setOpen = function setOpen(open) {
      popup.classList.toggle('show', open);
      if (open) setTimeout(function () {
        return input.focus();
      }, 50);
    };
    document.addEventListener('click', function (e) {
      if (e.target.closest('.bm-btn-search')) {
        e.preventDefault();
        setOpen(true);
      } else if (e.target.closest('#search-popup-close') || !popup.contains(e.target)) {
        setOpen(false);
      }
    });
    document.addEventListener('keydown', function (e) {
      return e.key === 'Escape' && setOpen(false);
    });
  };
  var VoiceEngine = /*#__PURE__*/function () {
    function VoiceEngine(onResult) {
      _classCallCheck(this, VoiceEngine);
      var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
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
  function loadAllSounds(_x3) {
    return _loadAllSounds.apply(this, arguments);
  }
  function _loadAllSounds() {
    _loadAllSounds = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee3(jsonPath) {
      var response, data, _t2;
      return _regenerator().w(function (_context3) {
        while (1) switch (_context3.p = _context3.n) {
          case 0:
            _context3.p = 0;
            _context3.n = 1;
            return fetch(jsonPath);
          case 1:
            response = _context3.v;
            if (response.ok) {
              _context3.n = 2;
              break;
            }
            throw new Error("Không thể tải cấu hình âm thanh");
          case 2:
            _context3.n = 3;
            return response.json();
          case 3:
            data = _context3.v;
            return _context3.a(2, {
              start: new Audio(data.start),
              stop: new Audio(data.stop),
              success: new Audio(data.success)
            });
          case 4:
            _context3.p = 4;
            _t2 = _context3.v;
            console.error('Lỗi khi tải JSON âm thanh:', _t2);
            return _context3.a(2, null);
        }
      }, _callee3, null, [[0, 4]]);
    }));
    return _loadAllSounds.apply(this, arguments);
  }
  function initVoiceRecognition() {
    return _initVoiceRecognition.apply(this, arguments);
  }
  function _initVoiceRecognition() {
    _initVoiceRecognition = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee6() {
      var micButtons, recordingPopup, closePopupBtn, currentInput, currentMicBtn, startSound, stopSound, successSound, initSounds, handleSuccess, voice, recognitionTimeout, closePopup;
      return _regenerator().w(function (_context6) {
        while (1) switch (_context6.n) {
          case 0:
            // 1. Lấy tất cả các nút mic có trên trang
            micButtons = document.querySelectorAll(".button-mic");
            recordingPopup = document.getElementById("recordingPopup");
            closePopupBtn = document.getElementById("closePopupBtn");
            if (!(micButtons.length === 0 || !recordingPopup || !closePopupBtn)) {
              _context6.n = 1;
              break;
            }
            return _context6.a(2);
          case 1:
            if (!(!window.SpeechRecognition && !window.webkitSpeechRecognition)) {
              _context6.n = 2;
              break;
            }
            micButtons.forEach(function (btn) {
              return btn.remove();
            });
            return _context6.a(2);
          case 2:
            // Biến lưu trữ ô input hiện đang được kích hoạt bởi mic nào
            currentInput = null;
            currentMicBtn = null; // Âm thanh chỉ tải khi khách bấm micro lần đầu
            initSounds = /*#__PURE__*/function () {
              var _initSounds = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee4() {
                var sounds;
                return _regenerator().w(function (_context4) {
                  while (1) switch (_context4.n) {
                    case 0:
                      if (!startSound) {
                        _context4.n = 1;
                        break;
                      }
                      return _context4.a(2);
                    case 1:
                      _context4.n = 2;
                      return loadAllSounds(SOUNDS_URL);
                    case 2:
                      sounds = _context4.v;
                      if (sounds) {
                        startSound = sounds.start;
                        stopSound = sounds.stop;
                        successSound = sounds.success;
                      }
                    case 3:
                      return _context4.a(2);
                  }
                }, _callee4);
              }));
              function initSounds() {
                return _initSounds.apply(this, arguments);
              }
              return initSounds;
            }(); // 2. Định nghĩa logic xử lý khi có kết quả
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
              btn.addEventListener("click", /*#__PURE__*/_asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee5() {
                var parentForm;
                return _regenerator().w(function (_context5) {
                  while (1) switch (_context5.n) {
                    case 0:
                      // Xác định input tương ứng nằm cùng form với nút mic này
                      parentForm = this.closest('form');
                      currentInput = parentForm.querySelector('input[type="text"]');
                      currentMicBtn = this;
                      if (recognitionTimeout) clearTimeout(recognitionTimeout);
                      currentMicBtn.classList.add("active");
                      recordingPopup.style.display = "block";
                      _context5.n = 1;
                      return initSounds();
                    case 1:
                      if (startSound) {
                        startSound.currentTime = 0;
                        startSound.play().catch(function (e) {
                          return console.log("Audio Error:", e);
                        });
                      }
                      recognitionTimeout = setTimeout(function () {
                        voice.start();
                      }, 1000);
                    case 2:
                      return _context5.a(2);
                  }
                }, _callee5, this);
              })));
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
          case 3:
            return _context6.a(2);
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