function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _regeneratorValues(e) { if (null != e) { var t = e["function" == typeof Symbol && Symbol.iterator || "@@iterator"], r = 0; if (t) return t.call(e); if ("function" == typeof e.next) return e; if (!isNaN(e.length)) return { next: function next() { return e && r >= e.length && (e = void 0), { value: e && e[r++], done: !e }; } }; } throw new TypeError(_typeof(e) + " is not iterable"); }
function _regeneratorKeys(e) { var n = Object(e), r = []; for (var t in n) r.unshift(t); return function e() { for (; r.length;) if ((t = r.pop()) in n) return e.value = t, e.done = !1, e; return e.done = !0, e; }; }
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
(function () {
  var isAdding = false;
  function addToCart(_x3) {
    return _addToCart.apply(this, arguments);
  }
  function _addToCart() {
    _addToCart = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee3(btn) {
      var data, showError, res, result, popup, _t2;
      return _regenerator().w(function (_context3) {
        while (1) switch (_context3.p = _context3.n) {
          case 0:
            data = new FormData();
            data.append('action', 'add_to_cart');
            data.append('quantity', btn.getAttribute('quantity') || 1);
            data.append('product_id', btn.getAttribute('product_id'));
            data.append('variation_id', btn.dataset.variationId || 0);
            data.append('lang', bm_vars.current_lang);
            showError = function showError(message) {
              return BMLib.toast({
                title: message,
                type: 'error',
                duration: 3000,
                position: 'top-right'
              });
            };
            isAdding = true;
            btn.classList.add('is-loading');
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
              _context3.n = 4;
              break;
            }
            showError(result.message || 'Không thêm được vào giỏ hàng.');
            return _context3.a(2);
          case 4:
            if (!btn.dataset.checkout) {
              _context3.n = 5;
              break;
            }
            window.location.href = result.link_checkout;
            return _context3.a(2);
          case 5:
            _context3.n = 6;
            return window.wcFragmentRefresh();
          case 6:
            popup = document.getElementById('cart-popup');
            if (popup) {
              popup.classList.add('is-active');
              openPopupOverlay();
            }
            _context3.n = 8;
            break;
          case 7:
            _context3.p = 7;
            _t2 = _context3.v;
            console.error('Lỗi thêm giỏ hàng:', _t2);
            showError('Không thêm được vào giỏ hàng, vui lòng thử lại.');
          case 8:
            _context3.p = 8;
            btn.classList.remove('is-loading');
            isAdding = false;
            return _context3.f(8);
          case 9:
            return _context3.a(2);
        }
      }, _callee3, null, [[1, 7, 8, 9]]);
    }));
    return _addToCart.apply(this, arguments);
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.bm-add-to-cart__cta');
    if (!btn || btn.disabled) return;
    e.preventDefault();
    if (!isAdding) addToCart(btn);
  });
})();
(function () {
  function wcFragmentRefresh() {
    return _wcFragmentRefresh.apply(this, arguments);
  }
  function _wcFragmentRefresh() {
    _wcFragmentRefresh = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee5() {
      var data, res, result, _document$querySelect2, payment, _loop, selector, radio, _t4, _t5, _t6;
      return _regenerator().w(function (_context6) {
        while (1) switch (_context6.p = _context6.n) {
          case 0:
            data = new FormData();
            data.append('action', 'wc_fragment_refresh');
            data.append('lang', bm_vars.current_lang);
            _context6.p = 1;
            _context6.n = 2;
            return BMCore.ajax(bm_vars.ajax_url, data);
          case 2:
            res = _context6.v;
            _context6.n = 3;
            return res.json();
          case 3:
            result = _context6.v;
            if (!result.fragments) {
              _context6.n = 7;
              break;
            }
            // Giữ phương thức thanh toán khách đang chọn
            payment = (_document$querySelect2 = document.querySelector('input[name="payment_method_id"]:checked')) === null || _document$querySelect2 === void 0 ? void 0 : _document$querySelect2.id;
            _loop = /*#__PURE__*/_regenerator().m(function _loop(selector) {
              var elements;
              return _regenerator().w(function (_context5) {
                while (1) switch (_context5.n) {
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
                    return _context5.a(2);
                }
              }, _loop);
            });
            _t4 = _regeneratorKeys(result.fragments);
          case 4:
            if ((_t5 = _t4()).done) {
              _context6.n = 6;
              break;
            }
            selector = _t5.value;
            return _context6.d(_regeneratorValues(_loop(selector)), 5);
          case 5:
            _context6.n = 4;
            break;
          case 6:
            radio = payment && document.getElementById(payment);
            if (radio) radio.checked = true;
          case 7:
            _context6.n = 9;
            break;
          case 8:
            _context6.p = 8;
            _t6 = _context6.v;
            console.error('Lỗi khi cập nhật giỏ hàng:', _t6);
          case 9:
            return _context6.a(2);
        }
      }, _callee5, null, [[1, 8]]);
    }));
    return _wcFragmentRefresh.apply(this, arguments);
  }
  window.wcFragmentRefresh = wcFragmentRefresh;
  function removeProductInCartPopup() {
    document.addEventListener('click', /*#__PURE__*/function () {
      var _ref = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee4(e) {
        var btn, productId, variationId, data, cartPopupOuter, cartBody, res, result, _t3;
        return _regenerator().w(function (_context4) {
          while (1) switch (_context4.p = _context4.n) {
            case 0:
              // Tìm nút xóa gần nhất với phần tử được click
              btn = e.target.closest('.bm-cart-box-products__remove');
              if (!btn) {
                _context4.n = 6;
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
              _context4.p = 1;
              _context4.n = 2;
              return BMCore.ajax(bm_vars.ajax_url, data);
            case 2:
              res = _context4.v;
              _context4.n = 3;
              return res.json();
            case 3:
              result = _context4.v;
              if (result.success) {
                // Refresh UI bằng CustomEvent
                document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
              } else {
                BMLib.toast({
                  title: result.message || 'Lỗi xóa sản phẩm',
                  type: 'error'
                });
              }
              _context4.n = 5;
              break;
            case 4:
              _context4.p = 4;
              _t3 = _context4.v;
              console.error('Lỗi khi xóa sản phẩm:', _t3);
              BMLib.toast({
                title: 'Đã có lỗi xảy ra, vui lòng thử lại.',
                type: 'error'
              });
            case 5:
              _context4.p = 5;
              // Xóa class loading trong khối finally để đảm bảo 
              // overlay luôn được gỡ bỏ dù thành công hay thất bại
              if (cartPopupOuter) cartPopupOuter.classList.remove('is-loading-overlay');
              if (cartBody) cartBody.classList.remove('is-loading-overlay');
              return _context4.f(5);
            case 6:
              return _context4.a(2);
          }
        }, _callee4, null, [[1, 4, 5, 6]]);
      }));
      return function (_x4) {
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
  function update_item_cart(_x5, _x6) {
    return _update_item_cart.apply(this, arguments);
  }
  function _update_item_cart() {
    _update_item_cart = _asyncToGenerator(/*#__PURE__*/_regenerator().m(function _callee6(key, qty) {
      var popupOuter, bodyCart, formData, res, data, _t7;
      return _regenerator().w(function (_context7) {
        while (1) switch (_context7.p = _context7.n) {
          case 0:
            if (!isRun) {
              _context7.n = 1;
              break;
            }
            return _context7.a(2);
          case 1:
            isRun = true;
            popupOuter = document.querySelector('#cart-popup .bm-cart-popup__outer');
            bodyCart = document.querySelector('.bm-cart .bm-cart__body'); // Hiển thị loading
            [popupOuter, bodyCart].forEach(function (el) {
              return el === null || el === void 0 ? void 0 : el.classList.add('is-loading-overlay');
            });
            _context7.p = 2;
            // Sử dụng FormData thay vì URLSearchParams → tương thích tốt hơn
            formData = new FormData();
            formData.append('action', 'update_cart');
            formData.append('key', key);
            formData.append('qty', qty);
            _context7.n = 3;
            return BMCore.ajax(bm_vars.ajax_url, formData);
          case 3:
            res = _context7.v;
            _context7.n = 4;
            return res.json();
          case 4:
            data = _context7.v;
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
              // Trả ô số lượng về giá trị đang lưu
              document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
            }
            _context7.n = 6;
            break;
          case 5:
            _context7.p = 5;
            _t7 = _context7.v;
            console.error('Lỗi update cart:', _t7);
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
            return _context7.a(2);
        }
      }, _callee6, null, [[2, 5]]);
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
        var quantity = plus.closest('.bm-quantity');
        var input = quantity.querySelector('input[type="number"]');
        var addToCartBox = plus.closest('.bm-add-to-cart');
        var value = parseInt(input.value) || 0;
        var max = input.max ? parseInt(input.max) : Infinity;
        if (value < max) {
          value++;
          input.value = value;
          input.dispatchEvent(new Event('change'));
          addToCartBox === null || addToCartBox === void 0 || addToCartBox.querySelectorAll('.bm-add-to-cart__cta').forEach(function (cta) {
            return cta.setAttribute('quantity', value);
          });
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
          _value--;
          _input.value = _value;
          _input.dispatchEvent(new Event('change'));
          _addToCartBox === null || _addToCartBox === void 0 || _addToCartBox.querySelectorAll('.bm-add-to-cart__cta').forEach(function (cta) {
            return cta.setAttribute('quantity', _value);
          });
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
      (_input$closest = input.closest('.bm-add-to-cart')) === null || _input$closest === void 0 || _input$closest.querySelectorAll('.bm-add-to-cart__cta').forEach(function (cta) {
        return cta.setAttribute('quantity', value);
      });
      emitQuantityChange(input, value);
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
    var close = function close() {
      if (!cartPopup || !cartPopup.classList.contains('is-active')) return;
      cartPopup.classList.remove('is-active');
      closePopupOverlay();
    };
    btnCart === null || btnCart === void 0 || btnCart.addEventListener('click', function (e) {
      e.preventDefault();
      if (!cartPopup) return;
      cartPopup.classList.add('is-active');
      openPopupOverlay();
    });
    document.addEventListener('click', function (e) {
      if (e.target.closest('#cart-popup-close, .bm-popup-overlay')) close();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') close();
    });
  });
})();