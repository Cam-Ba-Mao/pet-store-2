"use strict";

function ownKeys(e, r) { var t = Object.keys(e); if (Object.getOwnPropertySymbols) { var o = Object.getOwnPropertySymbols(e); r && (o = o.filter(function (r) { return Object.getOwnPropertyDescriptor(e, r).enumerable; })), t.push.apply(t, o); } return t; }
function _objectSpread(e) { for (var r = 1; r < arguments.length; r++) { var t = null != arguments[r] ? arguments[r] : {}; r % 2 ? ownKeys(Object(t), !0).forEach(function (r) { _defineProperty(e, r, t[r]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : ownKeys(Object(t)).forEach(function (r) { Object.defineProperty(e, r, Object.getOwnPropertyDescriptor(t, r)); }); } return e; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, r) { if ("object" != _typeof(t) || !t) return t; var e = t[Symbol.toPrimitive]; if (void 0 !== e) { var i = e.call(t, r || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === r ? String : Number)(t); }
function _slicedToArray(r, e) { return _arrayWithHoles(r) || _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function _arrayWithHoles(r) { if (Array.isArray(r)) return r; }
function _toConsumableArray(r) { return _arrayWithoutHoles(r) || _iterableToArray(r) || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _iterableToArray(r) { if ("undefined" != typeof Symbol && null != r[Symbol.iterator] || null != r["@@iterator"]) return Array.from(r); }
function _arrayWithoutHoles(r) { if (Array.isArray(r)) return _arrayLikeToArray(r); }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _readOnlyError(r) { throw new TypeError('"' + r + '" is read-only'); }
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
(function () {
  function initTinyMCE() {
    var globalOptions = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : {};
    var optionsByClassOrId = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : {};
    var elems = document.querySelectorAll(".editor-full, .editor-short, .editor-note");
    if (elems.length === 0) {
      return null;
    }

    // 1️⃣ Cấu hình Toolbar giả lập chuẩn CKEditor 4

    // CKEditor Full Toolbar
    var ckFullToolbar = [
    // Dòng 1: Lịch sử, Định dạng văn bản, Màu sắc, Xóa style
    'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough subscript superscript | forecolor backcolor | removeformat visualblocks',
    // Dòng 2: Căn chỉnh, Danh sách, Thẻ khối, Hướng chữ, Đường kẻ
    'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote div hr pagebreak | ltr rtl',
    // Dòng 3: Liên kết, Media, Bảng, Code, Icon, Tìm kiếm & Fullscreen
    'link unlink anchor | image media table codesample emoticons charmap | searchreplace code preview fullscreen'].join(' | ');

    // CKEditor Short Toolbar (Giống nhóm toolbarGroups cơ bản)
    var ckShortToolbar = 'bold italic underline forecolor backcolor | bullist numlist | alignleft aligncenter alignright alignjustify | link unlink | code';

    // CKEditor Note Toolbar (Thu gọn tối đa, không có nút Source)
    var ckNoteToolbar = 'bold italic underline forecolor backcolor | bullist numlist | alignleft aligncenter alignright | link unlink';
    var baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '';
    elems.forEach(function (item, index) {
      // Tự tạo ID nếu phần tử chưa có ID (Giống logic CKEditor)
      if (!item.id) {
        item.id = 'tinymce_' + Math.random().toString(36).substr(2, 9) + '_' + index;
      }
      if (typeof tinymce !== 'undefined') {
        var defaultConfig = {
          selector: '#' + item.id,
          height: 400,
          menubar: 'file edit view insert format tools table help',
          resize: true,
          language: 'vi',
          // 💡 BỔ SUNG CÁC CẤU HÌNH ĐƯỜNG DẪN TẠI ĐÂY:
          relative_urls: false,
          // Tắt tự động biến đổi thành đường dẫn tương đối (../../)
          remove_script_host: true,
          // Xóa domain đi để chỉ giữ lại /uploads/ (ví dụ: /uploads/logo.png)
          document_base_url: baseUrl,
          // Cung cấp base URL chuẩn cho editor
          entity_encoding: "raw",
          language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@24.7.29/langs5/vi.js',
          branding: false,
          license_key: 'gpl',
          promotion: false,
          toolbar_mode: 'wrap',
          // Giữ định dạng dòng chuẩn
          forced_root_block: 'p',
          // CSS tùy chỉnh giao diện người dùng
          content_css: [baseUrl + '/bm-admin/html/dist/editors/tinymce/editor-custom.css'],
          // Cho phép thẻ HTML tự do (Giống allowedContent: true của CKEditor)
          extended_valid_elements: 'iframe[src|title|width|height|allow|allowfullscreen|frameborder|style|class],figure[*],figcaption[*],script[src|async|defer|type]',
          valid_children: '+body[style],+p[strong|b|em|i|span|a|#text]',
          verify_html: false,
          // Tắt tab Upload mặc định của TinyMCE để dùng Responsive FileManager
          image_uploadtab: false,
          // Danh sách Plugins hỗ trợ
          plugins: ['preview', 'importcss', 'searchreplace', 'autolink', 'autosave', 'save', 'directionality', 'code', 'visualblocks', 'visualchars', 'fullscreen', 'image', 'link', 'media', 'codesample', 'table', 'charmap', 'pagebreak', 'nonbreaking', 'anchor', 'insertdatetime', 'advlist', 'lists', 'wordcount', 'help', 'quickbars', 'emoticons'],
          quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote',
          quickbars_insert_toolbar: 'image quicktable',
          toolbar: ckFullToolbar,
          paste_as_text: false,
          table_default_attributes: {
            border: '1'
          },
          media_live_embeds: true,
          // Tích hợp FileManager (Responsive Filemanager)
          file_picker_callback: function file_picker_callback(callback, value, meta) {
            var moduleJs = typeof MODULEJS !== 'undefined' ? MODULEJS : '';
            var baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '';
            var type = meta.filetype === 'image' ? 1 : 2;
            var fieldName = meta.fieldname || 'url_input';
            var cmsURL = "".concat(baseUrl, "/bm-admin/filemanager/dialog.php?type=").concat(type, "&editor=tinymce&fldr=").concat(moduleJs, "&field_id=").concat(fieldName);
            var instanceApi = tinymce.activeEditor.windowManager.openUrl({
              title: 'BM Media Manager',
              url: cmsURL,
              width: Math.round(window.innerWidth * 0.92),
              height: Math.round(window.innerHeight * 0.88),
              onMessage: function onMessage(api, message) {
                if (message.mceAction === 'insert') {
                  callback(message.content, {
                    alt: message.alt || ''
                  });
                  api.close();
                }
              }
            });
            window.responsive_filemanager_callback = function (fileUrl) {
              if (fileUrl) {
                if (!fileUrl.startsWith('http://') && !fileUrl.startsWith('https://') && !fileUrl.startsWith('/')) {
                  fileUrl = baseUrl + '/' + fileUrl.replace(/^\.\//, '');
                }
                callback(fileUrl);
              }
              instanceApi.close();
            };
          },
          setup: function setup(editor) {
            // Đồng bộ dữ liệu ra Textarea realtime
            editor.on('keyup change Undo Redo ExecCommand', function () {
              item.value = editor.getContent();
            });
            if (typeof globalOptions.setup === 'function') globalOptions.setup(editor);
          }
        };

        // 2️⃣ Ánh xạ cấu hình mặc định theo Class CSS
        var classOptions = {};
        if (item.classList.contains('editor-short')) {
          classOptions.height = 300;
          classOptions.toolbar = ckShortToolbar;
        }
        if (item.classList.contains('editor-note')) {
          classOptions.height = 200;
          classOptions.toolbar = ckNoteToolbar;
          classOptions.menubar = false; // Thu gọn hoàn toàn thanh Menu
        }
        if (item.classList.contains('editor-full')) {
          classOptions.height = 500;
          classOptions.toolbar = ckFullToolbar;
        }

        // 3️⃣ Tìm cấu hình riêng theo Class Name hoặc ID được truyền từ ngoài
        var customOptions = {};
        if (item.classList.contains('editor-short') && optionsByClassOrId['editor-short']) {
          customOptions = optionsByClassOrId['editor-short'];
        } else if (item.classList.contains('editor-note') && optionsByClassOrId['editor-note']) {
          customOptions = optionsByClassOrId['editor-note'];
        } else if (item.classList.contains('editor-full') && optionsByClassOrId['editor-full']) {
          customOptions = optionsByClassOrId['editor-full'];
        } else if (optionsByClassOrId[item.id]) {
          customOptions = optionsByClassOrId[item.id];
        }
        var editorOptions = Object.assign({}, defaultConfig, classOptions, globalOptions, customOptions);

        // Hủy instance cũ nếu có trước khi khởi tạo
        if (tinymce.get(item.id)) {
          tinymce.get(item.id).remove();
        }
        tinymce.init(editorOptions);
      }
    });
  }
  function initCKEditor(selector, options) {
    var elements = document.querySelectorAll(selector);
    if (!elements.length) return;
    var baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '';
    var moduleJs = typeof MODULEJS !== 'undefined' ? MODULEJS : '';
    elements.forEach(function (el, index) {
      // 1. Tự tạo ID nếu phần tử chưa có ID
      if (!el.id) {
        el.id = 'ckeditor_' + Math.random().toString(36).substr(2, 9) + '_' + index;
      }
      var defaultConfig = {
        height: '600',
        allowedContent: true,
        extraAllowedContent: 'iframe[*]; img[*]; figure[*]; figcaption[*]; *(*);*{*}',
        autoParagraph: false,
        language: 'vi',
        filebrowserBrowseUrl: baseUrl + '/bm-admin/filemanager/dialog.php?type=all&editor=ckeditor&fldr=' + moduleJs,
        filebrowserUploadUrl: baseUrl + '/bm-admin/filemanager/dialog.php?type=all&editor=ckeditor&upload=1&fldr=' + moduleJs,
        filebrowserImageBrowseUrl: baseUrl + '/bm-admin/filemanager/dialog.php?type=image&editor=ckeditor&multiple=0&fldr=' + moduleJs,
        removePlugins: 'image, exportpdf, easyimage, cloudservices, uploadimage, scayt, wsc',
        extraPlugins: 'image2, youtube, video, customkeyboardshortcuts',
        versionCheck: false,
        image2_captionedClass: 'image-captioned',
        contentsCss: [(typeof CKEDITOR !== 'undefined' ? CKEDITOR.basePath : '') + 'contents.css', baseUrl + '/bm-admin/html/dist/editors/ckeditor/editor-custom.css']
      };

      // Nếu options truyền vào có toolbarGroups, hãy xóa toolbar mặc định
      if (options && options.toolbarGroups) {
        delete defaultConfig.toolbar;
      } else {
        defaultConfig.toolbar = 'Normal';
      }
      var config = Object.assign({}, defaultConfig, options || {});
      if (typeof CKEDITOR !== 'undefined') {
        if (CKEDITOR.instances[el.id]) {
          CKEDITOR.instances[el.id].destroy(true);
        }
        var editor = CKEDITOR.replace(el.id, config);
        editor.on('instanceReady', function () {
          editor.dataProcessor.dataFilter.addRules({
            elements: {
              iframe: function iframe(element) {
                return element;
              }
            }
          });
        });
        editor.on('dialogDefinition', function (ev) {
          var dialogName = ev.data.name;
          var dialogDefinition = ev.data.definition;
          if (['link', 'image2'].includes(dialogName)) {
            dialogDefinition.removeContents('upload');
            dialogDefinition.removeContents('Upload');
          }
        });
      } else {
        console.error('CKEDITOR chưa được nạp vào trang!');
      }
    });
  }
  document.addEventListener("DOMContentLoaded", function () {
    // initCKEditor('.editor-short', {
    // 	allowedContent: true,
    // 	autoParagraph: false,
    // 	height: 300,
    // 	language: 'vi',
    // 	toolbarGroups: [{
    // 		name: 'paragraph',
    // 		groups: [
    // 			'basicstyles',
    // 			'list',
    // 			'align',
    // 			'links',
    // 			'colors'
    // 		]
    // 	}, {
    // 		name: 'document',
    // 		groups: ['mode'] // Nhóm chứa nút Source
    // 	}],
    // 	removeButtons: 'Save,NewPage,Preview,Print,Cut,Copy,Find,Replace,SelectAll,Scayt,Form,Checkbox,Radio,TextField,Textarea,Select,Button,ImageButton,HiddenField,Outdent,Indent,BidiLtr,BidiRtl,Language,Flash,Smiley,SpecialChar,About,Subscript,Superscript,HorizontalRule,PageBreak,Strike,RemoveFormat,Anchor,Paste,PasteFromWord,CreateDiv,ShowBlocks,Youtube,NumberedList',
    // 	extraPlugins: 'sourcearea' // Quan trọng: đảm bảo plugin chỉnh HTML được bật
    // });

    // initCKEditor('.editor-note', {
    // 	allowedContent: true,
    // 	autoParagraph: false,
    // 	height: 200,
    // 	toolbar: 'Normal',
    // 	language: 'vi',
    // 	toolbarGroups: [{
    // 		name: 'paragraph',
    // 		groups: [
    // 			'basicstyles',
    // 			'list',
    // 			'align',
    // 			'links',
    // 			'colors',
    // 		]
    // 	}],
    // 	removeButtons: 'Save,NewPage,Preview,Print,Cut,Copy,Find,Replace,SelectAll,Scayt,Form,Checkbox,Radio,TextField,Textarea,Select,Button,ImageButton,HiddenField,Outdent,Indent,BidiLtr,BidiRtl,Language,Flash,Smiley,SpecialChar,About,Subscript,Superscript,HorizontalRule,PageBreak,Strike,RemoveFormat,Anchor,Paste,PasteFromWord,CreateDiv,ShowBlocks,Youtube,NumberedList'

    // });

    // initCKEditor('.editor-full', {
    // 	language : 'vi',
    // 	removeButtons: 'Scayt'
    // });

    initTinyMCE(
    // 1️⃣ Cấu hình chung cho tất cả các editor TinyMCE
    {
      language: 'vi',
      branding: false
    },
    // 2️⃣ Cấu hình riêng biệt cho từng loại giống hệt CKEditor trong core.js
    {
      // Tương đương với: initCKEditor('.editor-short', { height: 300, ... })
      'editor-short': {
        height: 300,
        toolbar: 'bold italic underline forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link | code'
      },
      // Tương đương với: initCKEditor('.editor-note', { height: 200, ... })
      'editor-note': {
        height: 200,
        toolbar: 'bold italic underline forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link'
      },
      // Tương đương với: initCKEditor('.editor-full', { height: 600, ... })
      'editor-full': {
        height: 600
      }
    });
  });
})();
function checkPasswordStrength() {
  var input = document.querySelector(".check-pwd");
  var pwd = input.value.trim();
  var el = document.getElementById("pass-strength-result");

  // Reset class
  el.className = "";
  input.classList.remove("short", "bad", "good", "strong");

  // Nếu input rỗng → thêm class "hide" và kết thúc
  if (pwd === "") {
    el.classList.add("hide");
    el.textContent = "";
    return;
  }

  // Nếu có dữ liệu → hiện và đánh giá độ mạnh
  var result = zxcvbn(pwd);
  var strengthClass = result.score === 4 ? "strong" : result.score === 3 ? "good" : result.score === 2 ? "bad" : result.score === 1 ? "bad" : "short";
  el.classList.add(strengthClass);
  input.classList.add(strengthClass);
  el.textContent = ["Rất yếu", "Yếu", "Trung bình", "Tốt", "Mạnh"][result.score];
}
var POST = {
  slugStr: function slugStr(str) {
    var slug = str.toLowerCase();
    slug = slug.replace(/á|à|ả|ạ|ã|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ/gi, 'a').replace(/é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ/gi, 'e').replace(/i|í|ì|ỉ|ĩ|ị/gi, 'i').replace(/ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ/gi, 'o').replace(/ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự/gi, 'u').replace(/ý|ỳ|ỷ|ỹ|ỵ/gi, 'y').replace(/đ/gi, 'd').replace(/\`|\~|\!|\@|\#|\||\$|\%|\^|\&|\*|\(|\)|\+|\=|\,|\.|\/|\?|\>|\<|\'|\"|\:|\;|_/gi, '').replace(/ /gi, "-").replace(/\-+/g, '-');
    slug = '@' + slug + '@';
    slug = slug.replace(/\@\-|\-\@|\@/gi, '');
    return slug;
  },
  handleSlugButtons: function handleSlugButtons() {
    document.addEventListener('click', function (e) {
      var target = e.target;
      var box = document.querySelector('#edit-slug-box');
      if (!box) return;

      // ----- 1️⃣ Bấm "Chỉnh sửa" -----
      if (target.classList.contains('edit-slug')) {
        var _box$querySelector;
        var hiddenInput = box.querySelector('input[type="hidden"][name="slug"]');
        var slugFromHidden = hiddenInput ? hiddenInput.value : '';
        var slugFromView = (((_box$querySelector = box.querySelector('#editable-post-name')) === null || _box$querySelector === void 0 ? void 0 : _box$querySelector.textContent) || '').trim();
        var currentSlug = slugFromHidden || slugFromView || '';
        var link = box.querySelector('#sample-permalink a');
        var prefix = box.dataset.prefix;
        var hasTrailingSlash = box.dataset.trailingSlash;
        var queryString = box.dataset.queryString || '';
        if (!prefix && link) {
          var fullHref = link.getAttribute('href') || '';

          // Tách Query String (?...) hoặc Anchor (#...) ra khỏi URL chính
          var qIndex = fullHref.search(/[?#]/);
          var baseUrl = fullHref;
          if (qIndex !== -1) {
            baseUrl = fullHref.substring(0, qIndex);
            queryString = fullHref.substring(qIndex);
          }

          // Kiểm tra xem URL gốc có chứa dấu / ở cuối trước Query String hay không
          hasTrailingSlash = baseUrl.endsWith('/') ? '1' : '0';
          box.dataset.trailingSlash = hasTrailingSlash;
          box.dataset.queryString = queryString;

          // Tách prefix chính xác bằng cách bỏ slash cuối (nếu có) rồi lấy vị trí slash cuối cùng
          var cleanPath = baseUrl.replace(/\/$/, '');
          prefix = cleanPath.substring(0, cleanPath.lastIndexOf('/') + 1);
          box.dataset.prefix = prefix;
        }
        box.dataset.slug = currentSlug;
        target.textContent = 'Ok';
        target.className = 'save bm-btn';
        if (!box.querySelector('.cancel')) {
          var btns = box.querySelector('#edit-slug-buttons');
          if (btns) btns.insertAdjacentHTML('beforeend', '<button type="button" class="cancel bm-btn">Hủy</button>');
        }
        var trailingSlash = hasTrailingSlash === '1' || box.dataset.trailingSlash === '1' ? '/' : '';
        var currentQuery = queryString || box.dataset.queryString || '';

        // Render giao diện chỉnh sửa inline (Plain Text + Input + Slash + Query String)
        box.querySelector('#sample-permalink').innerHTML = "\n\t\t\t\t\t".concat(prefix, "<span id=\"editable-post-name\"><input class=\"post-slug bm-form-control\" type=\"text\" name=\"slug\" value=\"").concat(currentSlug, "\" autocomplete=\"off\"></span>").concat(trailingSlash).concat(currentQuery, "\n\t\t\t\t");
        var inputEl = box.querySelector('input.post-slug');
        if (inputEl) {
          inputEl.focus();

          // Bắt sự kiện phím Enter (Lưu) & Esc (Hủy) trong ô input
          inputEl.addEventListener('keydown', function (evt) {
            if (evt.key === 'Enter') {
              var _box$querySelector2;
              evt.preventDefault();
              (_box$querySelector2 = box.querySelector('.save')) === null || _box$querySelector2 === void 0 || _box$querySelector2.click();
            } else if (evt.key === 'Escape') {
              var _box$querySelector3;
              evt.preventDefault();
              (_box$querySelector3 = box.querySelector('.cancel')) === null || _box$querySelector3 === void 0 || _box$querySelector3.click();
            }
          });
        }
        return;
      }

      // ----- 2️⃣ Bấm "Ok" (Lưu) -----
      if (target.classList.contains('save')) {
        var input = box.querySelector('input.post-slug');
        var newSlug = ((input === null || input === void 0 ? void 0 : input.value) || '').trim();
        var oldSlug = box.dataset.slug || '';
        var _prefix = box.dataset.prefix || '';
        var _hasTrailingSlash = box.dataset.trailingSlash === '1';
        var _trailingSlash = _hasTrailingSlash ? '/' : '';
        var _queryString = box.dataset.queryString || '';

        // Nếu người dùng để trống ô slug -> Lấy tiêu đề bài viết làm fallback
        if (!newSlug) {
          var titleInput = document.querySelector('input[name="title"]') || document.querySelector('#title');
          var postTitle = ((titleInput === null || titleInput === void 0 ? void 0 : titleInput.value) || '').trim();
          newSlug = postTitle || oldSlug; // Nếu tiêu đề cũng trống thì lấy slug cũ
        }

        // Tối ưu slug (chuyển tiếng Việt có dấu thành chao-tat-ca-moi-nguoi)
        var slug = typeof POST !== 'undefined' && POST.slugStr ? POST.slugStr(newSlug) : newSlug;
        var permalink = "".concat(_prefix).concat(slug).concat(_trailingSlash).concat(_queryString);
        box.dataset.edited = '1';

        // Render lại giao diện thẻ <a> hiển thị link mới
        box.querySelector('#sample-permalink').innerHTML = "<a href=\"".concat(permalink, "\" target=\"_blank\">").concat(_prefix, "<span id=\"editable-post-name\">").concat(slug, "</span>").concat(_trailingSlash).concat(_queryString, "</a>");

        // Cập nhật giá trị slug (sạch hoặc rỗng tùy theo logic backend nhận)
        var hidden = box.querySelector('input[type="hidden"][name="slug"]');
        if (!hidden) {
          hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = 'slug';
          box.appendChild(hidden);
        }
        // Gửi slug đã tạo từ tiêu đề (hoặc gửi newSlug) về backend
        hidden.value = slug;
        target.textContent = 'Chỉnh sửa';
        target.className = 'edit-slug bm-btn';
        var cancelBtn = box.querySelector('.cancel');
        if (cancelBtn) cancelBtn.remove();
        delete box.dataset.slug;
        delete box.dataset.prefix;
        delete box.dataset.trailingSlash;
        delete box.dataset.queryString;
        return;
      }

      // ----- 3️⃣ Bấm "Hủy" -----
      if (target.classList.contains('cancel')) {
        var _slug = box.dataset.slug || '';
        var _prefix2 = box.dataset.prefix || '';
        var _hasTrailingSlash2 = box.dataset.trailingSlash === '1';
        var _trailingSlash2 = _hasTrailingSlash2 ? '/' : '';
        var _queryString2 = box.dataset.queryString || '';
        var _permalink = "".concat(_prefix2).concat(_slug).concat(_trailingSlash2).concat(_queryString2);
        box.querySelector('#sample-permalink').innerHTML = "<a href=\"".concat(_permalink, "\" target=\"_blank\">").concat(_prefix2, "<span id=\"editable-post-name\">").concat(_slug, "</span>").concat(_trailingSlash2).concat(_queryString2, "</a>");
        var saveBtn = box.querySelector('.save');
        if (saveBtn) {
          saveBtn.textContent = 'Chỉnh sửa';
          saveBtn.className = 'edit-slug bm-btn';
        }
        target.remove();
        delete box.dataset.slug;
        delete box.dataset.prefix;
        delete box.dataset.trailingSlash;
        delete box.dataset.queryString;
      }
    });
  },
  slugAdd: function slugAdd() {
    if (typeof bm_vars !== 'undefined' && bm_vars.screen_id === 'post_create') {
      var title = document.querySelector('#title');
      if (!title) return;
      title.addEventListener('keyup', function () {
        var _document$querySelect;
        var val = title.value;
        var slug = POST.slugStr(val);
        var box = document.querySelector('#edit-slug-box');
        if (!box) return;
        if (box.dataset.edited == '1') return;
        var permalinkText = ((_document$querySelect = document.querySelector('#sample-permalink')) === null || _document$querySelect === void 0 ? void 0 : _document$querySelect.innerText) || '';
        var href = permalinkText + slug + '/';
        console.log(href);
        if (val) box.style.removeProperty('z-index');else box.style.zIndex = -1;
        var saveBtn = box.querySelector('.save');
        if (saveBtn) saveBtn.click();
        var hidden = box.querySelector('input[name="slug"]');
        if (hidden) hidden.value = slug;
        var link = box.querySelector('a');
        if (link) link.setAttribute('href', href);
        var editable = box.querySelector('#editable-post-name');
        if (editable) editable.textContent = slug;
      });
    }
  },
  init: function init() {
    core.init();
    POST.slugAdd();
    POST.handleSlugButtons(); // ✅ chỉ còn 1 listener cho cả edit/save/cancel
  }
};
function changeUpload(field_id) {
  var type = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : 'picture';
  var obj = typeof field_id === 'string' ? document.querySelector(field_id) : field_id;
  if (!obj) return;
  var parent = obj.parentElement;
  if (!parent) return;
  var rawSrc = obj.value.trim();
  if (!rawSrc) return;

  // Chuẩn hóa URL hiển thị (fullUrl) và URL lưu database (relativeUrl)
  var fullUrl = rawSrc;
  var relativeUrl = rawSrc;

  // Giả định UPLOAD_URL được khai báo toàn cục (ví dụ: 'https://domain.com/uploads/')
  if (typeof UPLOAD_URL !== 'undefined') {
    if (rawSrc.startsWith(UPLOAD_URL)) {
      relativeUrl = rawSrc.replace(UPLOAD_URL, '');
    } else if (!rawSrc.startsWith('http://') && !rawSrc.startsWith('https://') && !rawSrc.startsWith('/')) {
      fullUrl = UPLOAD_URL.replace(/\/$/, '') + '/' + rawSrc.replace(/^\//, '');
    }
  }

  // Cập nhật lại value gọn gàng cho input hidden
  obj.value = relativeUrl;

  // Xóa ảnh/video preview cũ
  var oldPreview = parent.querySelector('.bm-upload-button__picture');
  if (oldPreview) oldPreview.remove();

  // Tạo thẻ chứa preview mới
  var picWrap = document.createElement('div');
  picWrap.classList.add('bm-upload-button__picture');
  picWrap.style.marginBottom = '10px';
  parent.prepend(picWrap);
  switch (type) {
    case 'video':
      picWrap.innerHTML = "\n                <div class=\"embed-video embed-responsive embed-responsive-16by9\">\n                    <video controls preload=\"metadata\" src=\"".concat(fullUrl, "\"></video>\n                </div>\n            ");
      break;
    default:
      var box = document.getElementById('site-icon-preview');
      if (box && field_id === '#favicon') {
        box.classList.remove('hide');
        var appIcon = document.getElementById('app-icon-preview');
        var browserIcon = document.getElementById('browser-icon-preview');
        var siteIconUrl = document.getElementById('site-icon-url');
        if (appIcon) appIcon.src = fullUrl;
        if (browserIcon) browserIcon.src = fullUrl;
        if (siteIconUrl) siteIconUrl.textContent = ":root{--site-icon-url: url('".concat(fullUrl, "')}");
      }
      var img = document.createElement('img');
      img.src = fullUrl;
      picWrap.appendChild(img);
      break;
  }

  // Cập nhật trạng thái nút bấm
  var setThumb = parent.querySelector('.set-thumbnail');
  if (setThumb) setThumb.classList.add('hide');
  var removeThumb = parent.querySelector('.remove-thumbnail');
  if (removeThumb) removeThumb.classList.remove('hide');

  // Đóng Fancybox nếu có
  if (typeof Fancybox !== 'undefined' && Fancybox.close) {
    Fancybox.close();
  }
}

// Thêm/cập nhật callback toàn cục để iframe gọi khi chọn xong file
window.responsive_filemanager_callback = function (field_id) {
  // 1. Đóng modal BMLib
  if (window.BMLib && window.BMLib.modal) {
    BMLib.modal('bm-filemanager-modal', 'hide');
  }

  // 2. Gọi hàm cập nhật hiển thị thumbnail
  if (field_id) {
    changeUpload('#' + field_id);
  }
};

// number_format
function number_format(number, decimals, dec_point, thousands_sep) {
  number = number.replaceAll('.', ',');
  number = number.split(',').join('');
  var n = number,
    c = isNaN(decimals = Math.abs(decimals)) ? 0 : decimals;
  var d = dec_point == undefined ? "." : dec_point;
  var t = thousands_sep == undefined ? "," : thousands_sep,
    s = n < 0 ? "-" : "";
  var i = parseInt(n = Math.abs(+n || 0).toFixed(c)) + "",
    j = (j = i.length) > 3 ? j % 3 : 0;
  return s + (j ? i.substr(0, j) + t : "") + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + t) + (c ? d + Math.abs(n - i).toFixed(c).slice(2) : "");
}

// do_delete
function do_delete(id) {
  var notice = "Bạn có chắc chắn xóa ID: " + id;
  notice += '\n\n"Hủy bỏ" để dừng lại. "OK" để tiếp tục?';
  if (confirm(notice)) {
    // Tìm form ẩn theo ID và submit để gửi phương thức DELETE
    var form = document.getElementById('delete-form-' + id);
    if (form) {
      form.submit();
    } else {
      alert('Không tìm thấy form xóa cho ID này!');
    }
  }
  return false; // Trả về false để thẻ <a> không tự nhảy link GET mặc định
}

// is_num
function is_num(event, f) {
  if (event.srcElement) {
    kc = event.keyCode;
  } else {
    kc = event.which;
  }
  if ((kc < 47 || kc > 57) && kc != 8 && kc != 0) return false;
  return true;
}

// do_submit
var do_submit = function do_submit(action) {
  var mess = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : "";
  document.manage.action.value = action;
  if (selected_item()) {
    if (action == "delete" || action == "del") {
      if (!mess) {
        mess = "Bạn có chắc chắn xóa dữ liệu?";
        mess += '\n\n"Hủy bỏ" để dừng lại. "OK" để tiếp tục?';
      }
      _confirm = confirm(mess);
      if (!_confirm) return false;
    }
    document.manage.submit();
  }
  return false;
};

// do_check
function do_check(id) {
  var row = document.getElementById('row_' + id);
  if (!row) return;

  // Tìm input có class "checkbox" bên trong
  var checkbox = row.querySelector('.checkbox');
  if (checkbox) {
    checkbox.checked = true;
  }

  // Thêm class "checked"
  row.classList.add('checked');

  // Gọi hàm allCheck nếu có
  if (typeof allCheck === 'function') {
    allCheck(row);
  }
}

// selected_item
var selected_item = function selected_item() {
  var ok = 0;
  var checkboxes = document.querySelectorAll("table.bm-table-list tbody input.checkbox");
  checkboxes.forEach(function (checkbox) {
    if (checkbox.checked) {
      ok = 1;
    }
  });
  if (ok) {
    return true;
  } else {
    alert('Hãy chọn ít nhất 1 record.');
    return false;
  }
};

// checkAll
var checkAll = function checkAll() {
  document.addEventListener("change", function (e) {
    var target = e.target;
    if (target.matches('input[name=checkall]')) {
      e.preventDefault();
      var table = target.closest('table');
      var checkboxes = table.querySelectorAll('input.checkbox');
      var allToggles = table.querySelectorAll('input[name=checkall]');
      var isChecked = target.checked;

      // Đồng bộ trạng thái của tất cả nút "checkall" trong cùng bảng
      allToggles.forEach(function (chk) {
        return chk.checked = isChecked;
      });

      // Duyệt qua các checkbox trong bảng
      checkboxes.forEach(function (cb) {
        cb.checked = isChecked;
        var tr = cb.closest('tr');
        if (isChecked) {
          tr.classList.add('checked');
        } else {
          tr.classList.remove('checked');
        }
      });
      return false;
    }
  });
};

// chkClick
function chkClick() {
  document.querySelectorAll("input.checkbox").forEach(function (checkbox) {
    checkbox.addEventListener("click", function () {
      var tr = this.closest("tr");
      if (this.checked) {
        tr.classList.add("checked");
      } else {
        tr.classList.remove("checked");
      }
      allCheck(this);
    });
  });
}

// allCheck
function allCheck(obj) {
  var parents = obj.closest('.bm-table-list');
  var checkboxes = parents.querySelectorAll('tbody input.checkbox');
  var checked = parents.querySelectorAll('tbody input.checkbox:checked');
  var checkAllInputs = parents.querySelectorAll('input[name=checkall]');

  // console.log(parents, checkboxes.length);

  if (checked.length === checkboxes.length) {
    checkAllInputs.forEach(function (input) {
      return input.checked = true;
    });
  } else {
    checkAllInputs.forEach(function (input) {
      return input.checked = false;
    });
  }
}

//==========
document.addEventListener('DOMContentLoaded', function () {
  // Khi click .btn-upload mới load Fancybox
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-upload');
    if (!btn) return;
    e.preventDefault();
    var fileManagerUrl = btn.getAttribute('data-src');
    var iframe = document.getElementById('bm-filemanager-iframe');
    if (iframe) {
      // Đổi URL iframe thành đường dẫn dialog
      iframe.src = fileManagerUrl;

      // Mở modal thông qua BMLib.modal
      BMLib.modal('bm-filemanager-modal', {
        show: true,
        backdrop: true,
        animation: 'fade',
        onClose: function onClose() {
          iframe.src = ''; // Reset iframe khi đóng
        }
      });
    }
  });

  // Remove thumbnail click
  document.addEventListener('click', function (e) {
    // --- Sự kiện: click vào .remove-thumbnail ---
    if (e.target.closest('.remove-thumbnail')) {
      e.preventDefault();
      var el = e.target.closest('.remove-thumbnail');
      var parent = el.closest('.bm-upload-button');
      el.classList.add('hide');
      var input = parent.querySelector('input');
      if (input) input.value = '';
      var picture = parent.querySelector('.bm-upload-button__picture');
      if (picture) picture.remove();
      var setThumbnail = parent.querySelector('.set-thumbnail');
      if (setThumbnail) setThumbnail.classList.remove('hide');
      var field = el.closest('.site-icon-section');
      if (field) {
        var siteIconUrl = field.querySelector('#site-icon-url');
        if (siteIconUrl) siteIconUrl.innerHTML = '';
        var preview = field.querySelector('.site-icon-preview');
        if (preview) preview.classList.add('hide');
      }
      return false;
    }

    // --- Sự kiện: click vào .bm-upload-button__picture ---
    var pictureWrap = e.target.closest('.bm-upload-button__picture');
    if (pictureWrap) {
      var _parent = pictureWrap.closest('.bm-upload-button');
      var btn = _parent.querySelector('.btn-upload');
      if (btn) btn.click();
      return;
    }

    // --- 1. Xử lý click nút đóng thông báo ---
    if (e.target.matches('button.notice-dismiss')) {
      var _el = e.target.parentNode;

      // Hiệu ứng fadeOut thủ công (400ms)
      _el.style.transition = 'opacity 0.4s';
      _el.style.opacity = '0';
      setTimeout(function () {
        return _el.remove();
      }, 400);
      return;
    }

    // --- 2. Xử lý click metabox ---
    if (e.target.matches('.metabox .metabox__btn')) {
      var self = e.target;
      var node = self.closest('.metabox'); // Dùng closest để an toàn hơn parentNode nếu cấu trúc HTML thay đổi
      var inside = node.querySelector('.metabox__inside');
      if (node.classList.contains('open')) {
        // Đang mở → đóng lại
        self.classList.add('down');
        self.classList.remove('up');
        node.classList.remove('open');
        if (inside) inside.style.display = ''; // show
      } else {
        // Đang đóng → mở ra
        self.classList.add('up');
        self.classList.remove('down');
        node.classList.add('open');
        if (inside) inside.style.display = 'none'; // hide
      }
    }
  });
  checkAll();
  chkClick();

  //edit slug post
  POST.init();
});
var ws = {
  dropdown: function dropdown(sel) {
    var el = typeof sel === 'string' ? document.querySelector(sel) : sel;
    if (!el) return;

    // 🚫 Kiểm tra xem BMSelect có tồn tại hay không trước khi gọi
    if (typeof BMSelect !== 'function') {
      console.warn('BMSelect is not defined or loaded yet.');
      return;
    }

    // bỏ class cũ
    el.classList.remove('bm-form-control');

    // 🚫 tránh init lại nhiều lần
    if (el.dataset.bmSelectInit === '1') {
      return;
    }
    var optionCount = el.options.length;
    BMSelect(el, {
      showSearch: optionCount >= 10,
      floating: true,
      dropdownAutoWidth: true
    });

    // đánh dấu đã init
    el.dataset.bmSelectInit = '1';
  },
  autoResize: function autoResize(el) {
    el.style.height = "auto";
    el.style.overflow = "hidden";
    if (el.scrollHeight > 0) {
      el.style.height = el.scrollHeight + 2 + "px";
    }
  },
  bulkActions: function bulkActions() {
    var doactionTopId = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : "doaction";
    var doactionBottomId = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : "doaction2";
    var topSel = document.getElementById(doactionTopId);
    var bottomSel = document.getElementById(doactionBottomId);
    if (!topSel || !bottomSel) return;
    var form = topSel.form;
    function syncSelect(fromSel, toSel) {
      // Chỉ xử lý nếu giá trị khác nhau để tránh vòng lặp vô tận
      if (toSel.value !== fromSel.value) {
        toSel.value = fromSel.value;

        // Cập nhật input hidden
        if (form.action) {
          form.action.value = fromSel.value;
        }

        // Phát sự kiện change nhưng không để nó "bubbles" lên các cấp cao hơn 
        // nếu không cần thiết, hoặc đơn giản là BMSelect sẽ nhận được.
        toSel.dispatchEvent(new Event('change'));
      }
    }
    topSel.addEventListener("change", function () {
      return syncSelect(topSel, bottomSel);
    });
    bottomSel.addEventListener("change", function () {
      return syncSelect(bottomSel, topSel);
    });
    var submitBtns = form.querySelectorAll(".bulkactions input[type=submit]");
    submitBtns.forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        var action = form.action.value;
        if (action) {
          e.preventDefault();
          form.submit();
        }
        form.action.value = "search";
      });
    });
  },
  init: function init() {
    // Khởi tạo bulk action nếu có
    if (document.getElementById("doaction")) {
      ws.bulkActions("doaction", "doaction2");
    }

    // Khởi tạo dropdowns hàng loạt
    document.querySelectorAll("select").forEach(function (sel) {
      // 1. Bỏ qua select của Flatpickr
      if (sel.closest('.flatpickr-calendar')) return;

      // 2. Bỏ qua select cờ
      if (sel.id === 'flag_list' || sel.classList.contains('flag_list')) return;

      // 3. Kiểm tra xem select này có nằm trong bảng điều khiển (tablenav) hay không
      // Các select trong .tablenav-top hoặc .bulkactions mới cần bật dropdownAutoWidth
      var isTableNavSelect = sel.closest('.tablenav, .bulkactions, .bulkfilters') !== null;
      var optionCount = sel.options.length;

      // Gọi trực tiếp BMSelect với cấu hình riêng biệt tùy theo vị trí
      if (typeof BMSelect === 'function') {
        // bỏ class cũ nếu có
        sel.classList.remove('bm-form-control');
        if (sel.dataset.bmSelectInit !== '1') {
          BMSelect(sel, {
            showSearch: optionCount >= 10,
            floating: true,
            // Chỉ bật dropdownAutoWidth cho các select ở thanh table nav/bộ lọc bảng
            dropdownAutoWidth: isTableNavSelect
          });
          sel.dataset.bmSelectInit = '1';
        }
      }
    });

    // Tự động resize textarea
    document.querySelectorAll("textarea").forEach(function (area) {
      return ws.autoResize(area);
    });
    document.addEventListener("keyup", function (e) {
      if (e.target.matches("textarea")) {
        ws.autoResize(e.target);
      }
    });
  }
};

// Chạy khi DOM sẵn sàng
document.addEventListener("DOMContentLoaded", ws.init);
(function () {
  function initDatepicker() {
    var selector = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : '.initDatepicker';
    var lang = document.documentElement.lang || 'vi';

    // Locale VI
    var locale_vi = {
      weekdays: {
        shorthand: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'],
        longhand: ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy']
      },
      months: {
        shorthand: ['Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'],
        longhand: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12']
      },
      firstDayOfWeek: 1
    };
    document.querySelectorAll(selector).forEach(function (input) {
      // Lấy cấu hình từ data attributes
      var mode = input.dataset.mode === "range" ? "range" : "single";
      var useTime = input.dataset.time === "true"; // <input data-time="true">
      var dateFormat = useTime ? "d/m/Y H:i" : "d/m/Y";
      var fp = flatpickr(input, {
        mode: mode,
        enableTime: useTime,
        time_24hr: true,
        dateFormat: dateFormat,
        locale: locale_vi,
        showMonths: mode === "range" ? 1 : 1,
        onReady: function onReady(selectedDates, dateStr, instance) {
          // Chỉ hiển thị Header tùy chỉnh (Từ ngày - Đến ngày) nếu là chế độ RANGE
          if (mode === "range") {
            var customHeaderHTML = "\n\t\t\t\t\t\t\t<div class=\"fp-custom-header\">\n\t\t\t\t\t\t\t\t<div class=\"fp-input-group\">\n\t\t\t\t\t\t\t\t\t<label>T\u1EEB ng\xE0y</label>\n\t\t\t\t\t\t\t\t\t<div class=\"fp-input-group__wrap\">\n\t\t\t\t\t\t\t\t\t\t<input type=\"text\" class=\"start-date-display\" readonly placeholder=\"Ch\u1ECDn\">\n\t\t\t\t\t\t\t\t\t\t<div class=\"fp-input-group__btn-clear\" style=\"display: none;\">\n\t\t\t\t\t\t\t\t\t\t\t<svg width=\"20\" height=\"20\" viewBox=\"0 0 20 20\" fill=\"none\" xmlns=\"http://www.w3.org/2000/svg\">\n\t\t\t\t\t\t\t\t\t\t\t\t<path fill-rule=\"evenodd\" clip-rule=\"evenodd\" d=\"M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z\" fill=\"#A1A1AA\"/>\n\t\t\t\t\t\t\t\t\t\t\t</svg>\n\t\t\t\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t\t<div class=\"fp-input-group\">\n\t\t\t\t\t\t\t\t\t<label>\u0110\u1EBFn ng\xE0y</label>\n\t\t\t\t\t\t\t\t\t<div class=\"fp-input-group__wrap\">\n\t\t\t\t\t\t\t\t\t\t<input type=\"text\" class=\"end-date-display\" readonly placeholder=\"Ch\u1ECDn\">\n\t\t\t\t\t\t\t\t\t\t<div class=\"fp-input-group__btn-clear\" style=\"display: none;\">\n\t\t\t\t\t\t\t\t\t\t\t<svg width=\"20\" height=\"20\" viewBox=\"0 0 20 20\" fill=\"none\" xmlns=\"http://www.w3.org/2000/svg\">\n\t\t\t\t\t\t\t\t\t\t\t\t<path fill-rule=\"evenodd\" clip-rule=\"evenodd\" d=\"M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z\" fill=\"#A1A1AA\"/>\n\t\t\t\t\t\t\t\t\t\t\t</svg>\n\t\t\t\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t";
            var container = instance.calendarContainer;
            // Tránh chèn header nhiều lần
            if (!container.querySelector('.fp-custom-header')) {
              container.insertAdjacentHTML('afterbegin', customHeaderHTML);
            }

            // LOGIC CLICK CHO NÚT CLEAR
            container.querySelectorAll('.fp-input-group__btn-clear').forEach(function (btn) {
              btn.addEventListener('click', function (e) {
                e.stopPropagation(); // Ngăn chặn đóng lịch ngoài ý muốn
                instance.clear(); // Xóa tất cả ngày đã chọn
                instance.open(); // Giữ lịch mở để chọn lại
              });
            });
          }
        },
        onChange: function onChange(selectedDates, dateStr, instance) {
          var container = instance.calendarContainer;
          // LOGIC CHO CHẾ ĐỘ RANGE
          if (mode === "range") {
            var startInput = container.querySelector('.start-date-display');
            var endInput = container.querySelector('.end-date-display');

            // Tìm các nút clear tương ứng
            var startClearBtn = startInput ? startInput.nextElementSibling : null;
            var endClearBtn = endInput ? endInput.nextElementSibling : null;

            // Cập nhật text và hiển thị nút Clear cho Ngày bắt đầu
            if (startInput) {
              var hasStart = selectedDates[0] !== undefined;
              startInput.value = hasStart ? instance.formatDate(selectedDates[0], "d/m/Y") : "";
              if (startClearBtn) startClearBtn.style.display = hasStart ? "block" : "none";
            }

            // Cập nhật text và hiển thị nút Clear cho Ngày kết thúc
            if (endInput) {
              var hasEnd = selectedDates[1] !== undefined;
              endInput.value = hasEnd ? instance.formatDate(selectedDates[1], "d/m/Y") : "";
              if (endClearBtn) endClearBtn.style.display = hasEnd ? "block" : "none";
            }

            // 2. LOGIC CẬP NHẬT LABEL HIỂN THỊ
            if (selectedDates.length === 2) {
              var formattedRange = "".concat(instance.formatDate(selectedDates[0], "d/m/Y"), " - ").concat(instance.formatDate(selectedDates[1], "d/m/Y"));

              // 'instance.element' chính là input #hidden-datepicker
              var wrapper = instance.element.closest('.select-time') || instance.element.parentNode;

              // Tìm phần tử hiển thị label
              var displayLabel = wrapper.querySelector('.bm-single-text');

              // Tìm option "Tùy chọn ngày" để cập nhật value ngầm nếu cần
              var selectElement = wrapper.querySelector('.time-filter-select');
              var customOption = selectElement ? selectElement.querySelector('option[value="select_date"]') : null;
              if (displayLabel) {
                // Thay đổi text hiển thị cho người dùng thấy
                displayLabel.textContent = formattedRange;
              }
              if (customOption) {
                // Cập nhật luôn text của option trong select để đồng bộ
                // customOption.textContent = formattedRange;
                // Force select về giá trị này
                selectElement.value = "select_date";
              }

              // Đóng lịch sau khi chọn xong
              instance.close();
            }
          }
        }
      });

      // Lưu instance vào element để sau này dễ dàng gọi từ bên ngoài
      input._flatpickr = fp;
    });
  }
  document.addEventListener("DOMContentLoaded", function () {
    initDatepicker();
  });
})();
var core = {
  dd: function dd(params, isClear) {
    if (isClear === true) console.clear();
    console.log(params);
  },
  delay: function delay(cb, ms) {
    var timer = 0;
    return function () {
      var context = this,
        args = arguments;
      clearTimeout(timer);
      timer = setTimeout(function () {
        return cb.apply(context, args);
      }, ms || 300);
    };
  },
  element: function element(tag, options, cb) {
    var node = document.createElement(tag);

    // options là string → innerHTML
    if (typeof options === 'string') {
      node.innerHTML = options;
    }

    // options là object → attributes
    else if (options && _typeof(options) === 'object') {
      if (options.content !== undefined) {
        node.innerHTML = options.content;
      }
      for (var name in options) {
        if (name === 'content') continue;
        node.setAttribute(name, options[name]);
      }
    }

    // callback xử lý node
    if (typeof cb === 'function') {
      cb(node);
    }
    return node;
  },
  loader: function loader() {
    var time = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 300;
    var cb = arguments.length > 1 ? arguments[1] : undefined;
    var loader = core.element('div', {
      class: 'bm-admin-loader'
    });
    var appLoader = core.element('div', {
      class: 'bm-admin-loader__wrap'
    });
    var loading = core.element('div', {
      class: 'bm-admin-loader__wrap--icon'
    });
    appLoader.appendChild(loading);
    loader.appendChild(appLoader);
    document.body.appendChild(loader);

    // FadeOut bằng requestAnimationFrame
    var start = null;
    function fade(timestamp) {
      if (!start) start = timestamp;
      var progress = timestamp - start;
      var opacity = Math.max(1 - progress / time, 0);
      loader.style.opacity = opacity;
      if (progress < time) {
        requestAnimationFrame(fade);
      } else {
        loader.remove();
        typeof cb === 'function' && cb(document);
      }
    }
    requestAnimationFrame(fade);
  },
  init: function init() {
    core.loader(300, function () {
      var main = document.querySelector('main');
      if (main) {
        main.style.transition = 'opacity 0.3s ease';
        main.style.opacity = 1;
      }
    });
  }
};
(function () {
  function DemoAdminBarMode() {
    var enableAdminBar = document.querySelector('#enable-admin-bar');
    if (!enableAdminBar) return;
    enableAdminBar.addEventListener('change', function () {
      var adminBarModeStatus = this.checked;
      if (adminBarModeStatus) {
        document.documentElement.classList.add('admin-bar-html');
        document.body.classList.add('admin-bar');

        // Tạo admin bar nếu chưa có
        if (!document.querySelector('#wpadminbar')) {
          var adminBar = document.createElement('div');
          adminBar.id = 'wpadminbar';
          adminBar.textContent = 'WP Admin bar';
          document.body.appendChild(adminBar);
        }
      } else {
        document.documentElement.classList.remove('admin-bar-html');
        document.body.classList.remove('admin-bar');
        var _adminBar = document.querySelector('#wpadminbar');
        if (_adminBar) _adminBar.remove();
        document.querySelectorAll('.js-bm-navbar').forEach(function (el) {
          el.style.marginTop = '';
        });
      }

      // Chỉ chạy logic scroll nếu màn hình nhỏ hơn hoặc bằng 600px
      if (window.innerWidth <= 600) {
        DemoNavbarMove();
        window.addEventListener('scroll', DemoNavbarMove);
      }
      function DemoNavbarMove() {
        var top = window.scrollY;
        var offsetTop = 46 - top > 0 ? 46 - top : 0;
        var wpadminbar = document.querySelector('#wpadminbar');
        var navbars = document.querySelectorAll('.js-bm-navbar');
        if (wpadminbar && navbars.length) {
          navbars.forEach(function (el) {
            el.style.marginTop = "".concat(offsetTop, "px");
          });
        } else {
          navbars.forEach(function (el) {
            el.style.marginTop = '';
          });
        }
      }
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    DemoAdminBarMode();
  });
})();
(function () {
  var hoverShowSubmenu = function hoverShowSubmenu() {
    // Hover cho menu cấp 1
    document.querySelectorAll('.bm-admin-sidebar > ul > li:not(.line)').forEach(function (li) {
      li.addEventListener('mouseenter', function () {
        var subMenu = li.querySelector('.sub-menu');
        if ((!subMenu || !isVisible(subMenu)) && !li.classList.contains('hover')) {
          var dropdown = li.querySelector('.dropdown-menu');
          if (dropdown) dropdown.style.display = 'block';
          li.classList.add('hover');
        }
      });
      li.addEventListener('mouseleave', function () {
        var dropdown = li.querySelector('.dropdown-menu');
        if (dropdown) dropdown.style.display = 'none';
        li.classList.remove('hover');
      });
    });

    // Hover cho dropdown cấp con
    document.querySelectorAll('[dropdown] > li').forEach(function (li) {
      li.addEventListener('mouseenter', function () {
        var ul = li.querySelector('ul');
        if (ul) ul.style.display = 'block';
        li.classList.add('active');
      });
      li.addEventListener('mouseleave', function () {
        var ul = li.querySelector('ul');
        if (ul) ul.style.display = 'none';
        li.classList.remove('active');
      });
    });
  };
  var buttonCollapseMenu = function buttonCollapseMenu() {
    // Toggle menu desktop
    var btnCollapse = document.querySelector('.bm-collapse-admin-menu');
    if (btnCollapse) {
      btnCollapse.addEventListener('click', function (e) {
        var _document$querySelect2;
        e.preventDefault();
        document.body.classList.toggle('sidebar-collapse');
        (_document$querySelect2 = document.querySelector('.bm-admin-sidebar')) === null || _document$querySelect2 === void 0 || _document$querySelect2.classList.toggle('folded');
        var icon = btnCollapse.querySelector('.fa-solid');
        if (icon !== null && icon !== void 0 && icon.classList.contains('fa-arrow-circle-left')) {
          icon.classList.remove('fa-arrow-circle-left');
          icon.classList.add('fa-arrow-circle-right');
          localStorage.setItem('sidebar', 'true');
        } else {
          icon === null || icon === void 0 || icon.classList.remove('fa-arrow-circle-right');
          icon === null || icon === void 0 || icon.classList.add('fa-arrow-circle-left');
          localStorage.removeItem('sidebar');
        }
      });
    }

    // Toggle menu mobile
    var btnMobile = document.querySelector('.bm-collapse-menu-mobile');
    if (btnMobile) {
      btnMobile.addEventListener('click', function (e) {
        e.preventDefault();
        document.body.classList.toggle('sidebar-collapse');
        var sidebar = document.querySelector('.bm-admin-sidebar');
        sidebar === null || sidebar === void 0 || sidebar.classList.toggle('folded');
        if (sidebar !== null && sidebar !== void 0 && sidebar.classList.contains('folded')) {
          localStorage.setItem('sidebar', 'true');
        } else {
          localStorage.removeItem('sidebar');
        }
      });
    }
  };
  function sidebarCheck() {
    if (localStorage.getItem('sidebar')) {
      document.body.classList.add('sidebar-collapse');
      var sidebar = document.querySelector('.bm-admin-sidebar');
      sidebar === null || sidebar === void 0 || sidebar.classList.add('folded');
      var icon = document.querySelector('.bm-collapse-admin-menu .fa-solid');
      if (icon) {
        icon.classList.remove('fa-arrow-circle-left');
        icon.classList.add('fa-arrow-circle-right');
      }
    }
  }
  function isVisible(el) {
    if (!el) return false;
    var style = window.getComputedStyle(el);
    return style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0' && el.offsetParent !== null;
  }
  var handleDropdownSidebar = function handleDropdownSidebar() {
    // 1. Tạo duy nhất 1 hộp chứa dropdown dùng chung ngoài body (nếu chưa có)
    var sharedDropdown = document.querySelector('.dropdown-menu-sidebar[dropdown-shared]');
    if (!sharedDropdown) {
      sharedDropdown = document.createElement('ul');
      sharedDropdown.className = 'dropdown-menu-sidebar';
      sharedDropdown.setAttribute('dropdown-shared', '');
      sharedDropdown.style.position = 'absolute';
      sharedDropdown.style.display = 'none';
      document.body.appendChild(sharedDropdown);

      // Giữ dropdown luôn mở nếu người dùng rê chuột từ menu vào chính nó
      sharedDropdown.addEventListener('mouseenter', function () {
        // Xóa đếm ngược ẩn menu khi chuột đã vào trong dropdown dùng chung
        clearTimeout(window.sharedDropdownHideTimeout);
      });
      sharedDropdown.addEventListener('mouseleave', function () {
        sharedDropdown.style.display = 'none';
      });
    }

    // 2. Lắng nghe sự kiện hover trên từng mục menu chính
    document.querySelectorAll('.bm-admin-sidebar > ul > li').forEach(function (li) {
      if (li.classList.contains('active')) return;
      var subMenu = li.querySelector('.sub-menu');
      if (!subMenu) return;

      // Khi rê chuột vào mục menu cha
      li.addEventListener('mouseenter', function () {
        clearTimeout(window.sharedDropdownHideTimeout);

        // Cập nhật nội dung mới từ sub-menu hiện tại vào hộp dùng chung
        sharedDropdown.innerHTML = subMenu.innerHTML;
        sharedDropdown.classList.remove("is-turn-up"); // reset class quay lên

        // Tính toán vị trí hiển thị chuẩn xác
        var rect = li.getBoundingClientRect();
        var windowWidth = window.innerWidth;
        var windowHeight = window.innerHeight;
        var spacing = 4;

        // Hiển thị tạm để lấy kích thước thật của nội dung mới nạp vào
        sharedDropdown.style.visibility = 'hidden';
        sharedDropdown.style.display = 'block';
        var dropdownWidth = sharedDropdown.offsetWidth;
        var dropdownHeight = sharedDropdown.offsetHeight;
        sharedDropdown.style.visibility = 'visible';
        var adjustedLeft = rect.right + window.scrollX;
        var adjustedTop = rect.top + window.scrollY;

        // Xử lý tràn màn hình bên phải
        if (adjustedLeft + dropdownWidth > windowWidth) {
          adjustedLeft = windowWidth - dropdownWidth - spacing;
        }

        // Xử lý tràn màn hình phía dưới (quay ngược menu lên)
        if (windowHeight - rect.bottom < dropdownHeight) {
          sharedDropdown.classList.add("is-turn-up");
          adjustedTop = rect.bottom + window.scrollY - dropdownHeight;
        }

        // Áp dụng tọa độ thực tế
        sharedDropdown.style.top = "".concat(adjustedTop, "px");
        sharedDropdown.style.left = "".concat(adjustedLeft, "px");
      });

      // Khi rời chuột khỏi mục menu cha
      li.addEventListener('mouseleave', function () {
        // Gắn timeout vào đối tượng window để tất cả các li dùng chung 1 bộ đếm ngược duy nhất
        window.sharedDropdownHideTimeout = setTimeout(function () {
          sharedDropdown.style.display = 'none';
        }, 80); // Tăng lên 80ms để trải nghiệm di chuột mượt mà hơn, không bị hụt
      });
    });
  };

  // Dùng Polling AJAX thay thế cho SSE EventSource
  var noticeInterval = null;
  function handleNoticeAjax() {
    if (!location.pathname.startsWith('/bm-admin')) return;
    var fetchNotice = function fetchNotice() {
      // Lấy CSRF Token nếu cần
      var bodyData = new URLSearchParams({
        _token: bm_vars.csrf_token,
        action: 'admin_notice'
      });
      fetch(bm_vars.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: bodyData
      }).then(function (response) {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
      }).then(function (response) {
        var sidebar = document.querySelector(".bm-admin-sidebar");
        if (!sidebar) return;

        // 1. Xử lý Đổi Document Title
        if (response.num > 0) {
          if (!sidebar.dataset.title) {
            sidebar.dataset.title = document.title;
          }
          document.title = response.notice;
        } else if (sidebar.dataset.title) {
          document.title = sidebar.dataset.title;
          delete sidebar.dataset.title;
        }

        // 2. Cập nhật Badge trên Menu Sidebar
        if (Array.isArray(response.hooks)) {
          response.hooks.forEach(function (obj) {
            var node = document.getElementById("menu-" + obj.hook);
            if (!node) return;
            var small = node.querySelector("small");
            if (obj.notice) {
              // Nếu có thông báo mới -> Thêm hoặc thay thế badge
              if (!small) {
                var a = node.querySelector("a");
                if (a) a.insertAdjacentHTML("beforeend", obj.notice);
              } else {
                small.outerHTML = obj.notice;
              }
            } else {
              // Nếu không có thông báo -> Xóa badge
              if (small) small.remove();
            }
          });
        }
      }).catch(function (err) {
        console.error("❌ Lỗi Fetch Admin Notice:", err);
      });
    };

    // Hàm bắt đầu Polling với chu kỳ 10 giây
    var startPolling = function startPolling() {
      fetchNotice(); // Gọi ngay lập tức lần đầu
      if (noticeInterval) clearInterval(noticeInterval);
      noticeInterval = setInterval(fetchNotice, 10000); // 10 giây / lần
    };

    // Hàm dừng Polling
    var stopPolling = function stopPolling() {
      if (noticeInterval) {
        clearInterval(noticeInterval);
        noticeInterval = null;
      }
    };

    // 1. Khởi chạy Polling lần đầu tiên nếu tab đang active
    if (!document.hidden) {
      startPolling();
    }

    // 2. Lắng nghe sự kiện chuyển/ẩn tab trình duyệt
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) {
        // Tab bị ẩn / người dùng chuyển sang tab khác -> Ngừng gửi request
        stopPolling();
      } else {
        // Người dùng quay lại tab -> Kích hoạt lại ngay lập tức
        startPolling();
      }
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    hoverShowSubmenu();
    buttonCollapseMenu();
    sidebarCheck();
    handleDropdownSidebar();
    handleNoticeAjax();
    document.querySelectorAll('.bm-adminbar .dropdown-menu > li').forEach(function (item) {
      item.addEventListener('mouseenter', function () {
        var submenu = item.querySelector('.dropdown-submenu');
        if (submenu) submenu.style.display = 'block';
      });
      item.addEventListener('mouseleave', function () {
        var submenu = item.querySelector('.dropdown-submenu');
        if (submenu) submenu.style.display = 'none';
      });
    });
    window.addEventListener('resize', function () {
      // Có thể thêm xử lý nếu cần
    });
  });
})();
(function () {
  var comment = {
    replyto: function replyto(el) {
      var rowitem = el.closest("tr.row-item");
      var rowid = Number(rowitem.id.substring(4));
      var replyrow = document.getElementById("replyrow");
      if (replyrow) replyrow.remove();
      fetch(el.href, {
        method: "POST",
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': bm_vars.csrf_token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: bm_vars.csrf_token,
          id: rowid,
          action: "replyto"
        })
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        document.documentElement.scrollTo({
          top: document.getElementById("row_" + rowid).offsetTop - 40,
          behavior: "smooth"
        });
        var row = document.getElementById("row_" + response.id);
        row.insertAdjacentHTML("afterend", response.html);
        var reply = document.getElementById("replyrow");
        if (reply) {
          reply.style.opacity = 0;
          reply.style.transition = "opacity 0.3s";
          setTimeout(function () {
            return reply.style.opacity = 1;
          }, 10);
          // comment.bindReplyRowEvents(reply);
          comment.loadScripts(reply);
        }
      });
    },
    loadScripts: function loadScripts(container) {
      container.querySelectorAll('script').forEach(function (oldScript) {
        var newScript = document.createElement('script');
        if (oldScript.src) {
          newScript.src = oldScript.src;
        } else {
          // Bọc script cục bộ trong IIFE
          newScript.text = "(function(){".concat(oldScript.textContent, "})();");
        }
        document.body.appendChild(newScript);
        oldScript.remove();
      });
    },
    editjs: function editjs(e) {
      var rowitem = e.closest("tr.row-item");
      var rowid = Number(rowitem.id.substring(4));
      var replyrow = document.getElementById("replyrow");
      if (replyrow) replyrow.remove();
      core.loader(300);
      fetch(e.href, {
        method: "POST",
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': bm_vars.csrf_token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: bm_vars.csrf_token,
          id: rowid,
          action: "editjs"
        })
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        document.documentElement.scrollTo({
          top: document.getElementById("row_" + rowid).offsetTop - 40,
          behavior: "smooth"
        });
        var row = document.getElementById("row_" + response.id);
        row.insertAdjacentHTML("afterend", response.html);
        var reply = document.getElementById("replyrow");
        if (reply) {
          reply.style.opacity = 0;
          reply.style.transition = "opacity 0.3s";
          setTimeout(function () {
            return reply.style.opacity = 1;
          }, 10);
          comment.loadScripts(reply);
        }
      });
    },
    spam: function spam(e) {
      var form = e.closest("form");
      var rowitem = e.closest("tr.row-item");
      var rowid = Number(rowitem.id.substring(4));
      fetch(e.href, {
        method: "POST",
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': bm_vars.csrf_token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: bm_vars.csrf_token,
          id: rowid,
          action: "spam"
        })
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        rowitem.outerHTML = response.html;
        var newRow = document.getElementById("row_" + rowid);
        newRow.style.opacity = 0;
        newRow.style.transition = "opacity 0.3s";
        setTimeout(function () {
          return newRow.style.opacity = 1;
        }, 10);
        var sub = form.querySelector(".subsubsub");
        if (sub) sub.outerHTML = response.subsubsub;
      });
    },
    unspam: function unspam(e) {
      var form = e.closest("form");
      var rowitem = e.closest("tr.row-item");
      var rowid = Number(rowitem.id.substring(4));
      fetch(e.href, {
        method: "POST",
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': bm_vars.csrf_token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: bm_vars.csrf_token,
          id: rowid,
          action: "unspam"
        })
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        rowitem.outerHTML = response.html;
        var newRow = document.getElementById("row_" + rowid);
        newRow.style.opacity = 0;
        newRow.style.transition = "opacity 0.3s";
        setTimeout(function () {
          return newRow.style.opacity = 1;
        }, 10);
        var sub = form.querySelector(".subsubsub");
        if (sub) sub.outerHTML = response.subsubsub;
      });
    },
    approved: function approved(e) {
      var form = e.closest("form");
      var rowitem = e.closest("tr.row-item");
      var rowid = Number(rowitem.id.substring(4));
      fetch(e.href, {
        method: "POST",
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': bm_vars.csrf_token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: bm_vars.csrf_token,
          id: rowid,
          action: "approved"
        })
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        if (response.html) {
          rowitem.outerHTML = response.html;
          var newRow = document.getElementById("row_" + rowid);
          newRow.style.opacity = 0;
          newRow.style.transition = "opacity 0.3s";
          setTimeout(function () {
            return newRow.style.opacity = 1;
          }, 10);
        }
        if (response.subsubsub) {
          var sub = form.querySelector(".subsubsub");
          if (sub) sub.outerHTML = response.subsubsub;
        }
      });
    },
    unapproved: function unapproved(e) {
      var form = e.closest("form");
      var rowitem = e.closest("tr.row-item");
      var rowid = Number(rowitem.id.substring(4));
      fetch(e.href, {
        method: "POST",
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': bm_vars.csrf_token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: bm_vars.csrf_token,
          id: rowid,
          action: "unapproved"
        })
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        if (response.html) {
          rowitem.outerHTML = response.html;
          var newRow = document.getElementById("row_" + rowid);
          newRow.style.opacity = 0;
          newRow.style.transition = "opacity 0.3s";
          setTimeout(function () {
            return newRow.style.opacity = 1;
          }, 10);
        }
        if (response.subsubsub) {
          var sub = form.querySelector(".subsubsub");
          if (sub) sub.outerHTML = response.subsubsub;
        }
      });
    },
    delete: function _delete(e) {
      var form = e.closest("form");
      var rowitem = e.closest("tr.row-item");
      var rowid = Number(rowitem.id.substring(4));
      if (do_delete(rowid)) {
        fetch(e.href, {
          method: "POST",
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': bm_vars.csrf_token,
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({
            _token: bm_vars.csrf_token,
            id: rowid,
            action: "delete"
          })
        }).then(function (res) {
          return res.json();
        }).then(function (response) {
          rowitem.style.transition = "opacity 0.3s";
          rowitem.style.opacity = 0;
          setTimeout(function () {
            return rowitem.remove();
          }, 300);
          var sub = form.querySelector(".subsubsub");
          if (sub) sub.outerHTML = response;
        });
      }
    },
    init: function init() {
      var emailField = document.getElementById('is_email');
      if (emailField) {
        emailField.addEventListener('change', function (e) {
          var el = e.currentTarget;
          var field = document.getElementById('field-mailtmp');
          if (Number(el.value)) {
            field.classList.remove('hide');
          } else {
            field.classList.add('hide');
          }
        });
      }

      // Gán sự kiện click động
      document.addEventListener("click", function (e) {
        var target = e.target.closest("a");
        if (!target) return;
        if (target.classList.contains("row-action-replyto")) {
          e.preventDefault();
          var replyrow = document.getElementById("replyrow");
          if (replyrow) {
            var notice = "Bạn chắc chắn làm điều này?\nNhững bình luận mà bạn thay đổi sẽ bị mất.";
            if (!confirm(notice)) return false;
          }
          return comment.replyto(target);
        }
        if (target.classList.contains("row-action-editjs")) {
          e.preventDefault();
          return comment.editjs(target);
        }
        if (target.classList.contains("row-action-approved")) {
          e.preventDefault();
          return comment.approved(target);
        }
        if (target.classList.contains("row-action-unapproved")) {
          e.preventDefault();
          return comment.unapproved(target);
        }
        if (target.classList.contains("row-action-spam")) {
          e.preventDefault();
          return comment.spam(target);
        }
        if (target.classList.contains("row-action-unspam")) {
          e.preventDefault();
          return comment.unspam(target);
        }
        if (target.classList.contains("row-action-delete")) {
          e.preventDefault();
          return comment.delete(target);
        }
      });

      // Datepicker cơ bản (nếu bạn có lib ngoài thì thay đoạn này)
      document.querySelectorAll('.field-date > input').forEach(function (input) {
        input.addEventListener('change', function () {
          var d = new Date();
          var h = String(d.getHours()).padStart(2, '0');
          var m = String(d.getMinutes()).padStart(2, '0');
          var s = String(d.getSeconds()).padStart(2, '0');
          input.value = input.value; // placeholder cho datepicker nếu dùng lib ngoài
        });
      });

      // Làm sạch thẻ thead/tfoot
      document.querySelectorAll("thead .manage-column.column-content, tfoot .manage-column.column-content").forEach(function (el) {
        el.textContent = el.textContent;
      });
    }
  };
  document.addEventListener("DOMContentLoaded", function () {
    if (document.body.classList.contains('module-comment')) {
      comment.init();
    }
  });
})();
(function () {
  function addCommas(nStr) {
    nStr += '';
    var x = nStr.split('.');
    var x1 = x[0]; // Đổi từ const sang let ở đây
    var x2 = x.length > 1 ? '.' + x[1] : '';
    var rgx = /(\d+)(\d{3})/;
    while (rgx.test(x1)) {
      x1 = x1.replace(rgx, '$1' + ',' + '$2');
    }
    return x1 + x2;
  }
  function chartInit(canvas) {
    var ctx = document.getElementById(canvas);
    if (!ctx) {
      return;
    }
    var chartEl = document.getElementById('visitor-chart');
    if (chartEl) {
      var dates = JSON.parse(chartEl.dataset.dates);
      var guests = JSON.parse(chartEl.dataset.guests);
      var visits = JSON.parse(chartEl.dataset.visits);
      var lineChart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: dates,
          datasets: [{
            label: 'Khách',
            data: guests,
            borderColor: 'rgba(0, 156, 226, 1)',
            backgroundColor: 'rgba(0, 156, 226, 0.3)',
            fill: true,
            lineTension: 0.4,
            borderWidth: 2
          }, {
            label: 'Lược truy cập',
            data: visits,
            borderColor: 'rgba(255,111,3,1)',
            backgroundColor: 'rgba(255,111,3,0.3)',
            fill: true,
            lineTension: 0.4,
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            title: {
              display: true,
              text: 'Số lượng thống kê người truy cập'
            },
            tooltip: {
              callbacks: {
                label: function label(tooltipItem) {
                  var label = tooltipItem.dataset.label || '';
                  var value = addCommas(tooltipItem.raw);
                  return label + ': ' + value;
                }
              }
            }
          },
          interaction: {
            mode: 'index',
            intersect: false
          },
          scales: {
            x: {
              title: {
                display: true,
                text: 'Ngày'
              }
            },
            y: {
              stacked: true,
              title: {
                display: true,
                text: 'Lượt truy cập'
              },
              ticks: {
                callback: function callback(value) {
                  return addCommas(value);
                }
              }
            }
          }
        }
      });
      window.addEventListener('beforeprint', function () {
        lineChart.resize(600, 600);
      });
      window.addEventListener('afterprint', function () {
        lineChart.resize();
      });
    }
  }
  document.addEventListener('DOMContentLoaded', function (e) {
    chartInit('areaChartHits');
  });
})();
(function () {
  function handleButtonEyePwd() {
    if (document.body.classList.contains("module-login")) {
      document.addEventListener("click", function (e) {
        var button = e.target.closest(".button-eye");
        if (button) {
          e.preventDefault();

          // Tìm input cùng field
          var wrap = button.closest(".bm-form-field__wrap");
          if (!wrap) return;
          var input = wrap.querySelector("input[type=password], input[type=text]");
          var icon = button.querySelector("i");
          if (!input) return;
          if (input.type === "password") {
            input.type = "text";
            icon.className = "fa fa-eye-slash";
            button.classList.add("show-pwd");
          } else {
            input.type = "password";
            icon.className = "fa fa-eye";
            button.classList.remove("show-pwd");
          }
          input.focus();
        }
        var element = e.target;
        if (element.matches('.bm-generate-pw')) {
          var password = '';
          var fieldPwd = document.getElementById('reset-pwd');
          var charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+{}[]:;<>,.?/=|~`-';
          for (var i = 0; i < 16; i++) {
            var randomIndex = Math.floor(Math.random() * charset.length);
            password += charset[randomIndex];
          }
          fieldPwd.value = password;
          fieldPwd.focus();
          checkPasswordStrength();
        }
      });
    }
  }
  function handleLoginFormValidation() {
    // 1. Tìm đúng form (tìm theo action hoặc class field chứa nó)
    var form = document.querySelector('form[action*="bm-login"]');
    if (!form) return;

    // 2. Lấy đúng các input thực tế có trong HTML
    var inputs = [form.querySelector('[name=log]'), form.querySelector('[name=pwd]'), form.querySelector('[name=inputProtect]')].filter(Boolean); // Lọc bỏ input null nếu form không có

    // 3. Tìm đúng nút submit hoặc container nút
    var submitBtn = form.querySelector('.bm-btn-submit');
    if (!submitBtn) return;
    function updateButtonStatus() {
      // Check xem có ô nào bị trống không
      var hasEmptyField = inputs.some(function (input) {
        return input.value.trim() === '';
      });

      // Thêm/Xóa thuộc tính disabled hoặc class
      submitBtn.disabled = hasEmptyField;
      submitBtn.classList.toggle('is-disable', hasEmptyField);
    }

    // Lắng nghe sự kiện input trên form
    form.addEventListener('input', updateButtonStatus);

    // Kích hoạt kiểm tra ngay khi load (cho trường hợp trình duyệt tự điền)
    updateButtonStatus();
  }
  document.addEventListener("DOMContentLoaded", function () {
    handleButtonEyePwd();
    handleLoginFormValidation();
    var input = document.getElementById("reset-pwd");
    if (input) {
      // Kiểm tra mật khẩu khi người dùng gõ
      input.addEventListener("input", checkPasswordStrength);

      // Kiểm tra lại nếu input đã có sẵn value khi F5
      if (input.value.trim() !== "") {
        checkPasswordStrength();
      }
    }
  });
})();
(function () {
  function handleInputOTP() {
    var inputs = document.querySelectorAll('.field-otp input');
    inputs.forEach(function (input, index) {
      // --- Xử lý Chặn phím không phải là số ---
      input.addEventListener('keypress', function (e) {
        var charCode = e.which ? e.which : e.keyCode;
        // Chỉ cho phép các số từ 0-9 (charCode từ 48 đến 57)
        if (charCode > 31 && (charCode < 48 || charCode > 57)) {
          e.preventDefault();
        }
      });

      // --- Xử lý Sự kiện Paste (Dán mã) ---
      input.addEventListener('paste', function (e) {
        e.preventDefault();
        var data = e.clipboardData.getData('text').trim();
        var pasteData = data.split('').filter(function (char) {
          return !isNaN(char);
        });
        pasteData.forEach(function (char, i) {
          if (inputs[index + i]) {
            inputs[index + i].value = char;
          }
        });
        this.dispatchEvent(new Event('input', {
          bubbles: true
        }));
        var nextFocusIndex = Math.min(index + pasteData.length, inputs.length - 1);
        inputs[nextFocusIndex].focus();
      });

      // --- Xử lý Sự kiện Input ---
      input.addEventListener('input', function () {
        if (this.value.length > 1) {
          this.value = this.value.slice(0, 1);
        }
        if (this.value.length === 1) {
          var nextInput = inputs[index + 1];
          if (nextInput) {
            nextInput.focus();
          }
        }
      });

      // --- Xử lý Sự kiện Keydown ---
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !this.value) {
          var prevInput = inputs[index - 1];
          if (prevInput) {
            prevInput.focus();
          }
        }
        if (e.key === 'e' || e.key === '+' || e.key === '-' || e.key === '.') {
          e.preventDefault();
        }
      });
    });
  }
  var BaMao = {
    resendBtn: document.getElementById("resendBtn"),
    countdownSpan: document.getElementById("countdown"),
    countdownTimer: null,
    // Lưu trữ ID của setInterval tại đây để quản lý tập trung
    int: function int() {
      this.autoSubmit();
      this.autoLoadTime();
      this.countDownOTP();
    },
    autoSubmit: function autoSubmit() {
      var inputs = document.querySelectorAll('.field-otp input');
      if (!inputs.length) return;
      inputs.forEach(function (input) {
        input.addEventListener('input', function () {
          // Gom tất cả giá trị của các ô input lại
          var otpCode = Array.from(inputs).map(function (i) {
            return i.value;
          }).join('');

          // Nếu đủ 6 chữ số thì tự động Submit Form
          if (otpCode.length === 6) {
            var form = input.closest('form');
            if (form) form.submit();
          }
        });
      });
    },
    loadTime: function loadTime() {
      var _this = this;
      // Nếu đang có một bộ đếm chạy ngầm, xóa nó đi trước khi tạo mới để tránh bị lặp đúp
      if (this.countdownTimer) {
        clearInterval(this.countdownTimer);
      }
      var timeLeft = window.otpRemainingSeconds || 60;
      this.resendBtn.style.display = "none";
      this.countdownSpan.style.display = "inline";
      this.countdownSpan.innerText = "G\u1EEDi l\u1EA1i m\xE3 sau: ".concat(timeLeft, " gi\xE2y");

      // Gán vào thuộc tính của đối tượng BaMao
      this.countdownTimer = setInterval(function () {
        timeLeft--;
        _this.countdownSpan.innerText = "G\u1EEDi l\u1EA1i m\xE3 sau: ".concat(timeLeft, " gi\xE2y");
        if (timeLeft <= 0) {
          clearInterval(_this.countdownTimer);
          _this.resendBtn.style.display = "inline-block";
          _this.countdownSpan.style.display = "none";
        }
      }, 1000);
    },
    autoLoadTime: function autoLoadTime() {
      if (window.otpRemainingSeconds > 0) {
        this.loadTime();
      }
    },
    countDownOTP: function countDownOTP() {
      var _this2 = this;
      if (!this.resendBtn || !this.countdownSpan) return;
      this.resendBtn.addEventListener("click", function (e) {
        e.preventDefault();
        _this2.loadTime();
        console.log('Đang gửi lại mã...');

        // Gửi AJAX yêu cầu resend OTP
        fetch(window.otpResendUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('input[name="_token"]').value
          },
          body: JSON.stringify({})
        }).then(function (response) {
          if (response.status === 401) {
            window.location.href = '/bm-login';
            return;
          }
          return response.json();
        }).then(function (data) {
          if (!data || !data.success) {
            alert(data && data.message || "Gửi lại mã OTP thất bại.");

            // Dừng bộ đếm và hiển thị lại nút bấm nếu API báo lỗi
            clearInterval(_this2.countdownTimer);
            _this2.resendBtn.style.display = "inline-block";
            _this2.countdownSpan.style.display = "none";
          }
        }).catch(function () {
          alert("Lỗi gửi lại mã OTP.");

          // Dừng bộ đếm và hiển thị lại nút bấm nếu lỗi kết nối
          clearInterval(_this2.countdownTimer);
          _this2.resendBtn.style.display = "inline-block";
          _this2.countdownSpan.style.display = "none";
        });
      });
    }
  };
  document.addEventListener("DOMContentLoaded", function () {
    if (document.body.classList.contains('module-otp')) {
      handleInputOTP();
      BaMao.int();
    }
  });
})();
(function () {
  /**
   * Quản lý tính năng Lock/Unlock và chiếm quyền chỉnh sửa bài viết (Sử dụng AJAX)
   */
  document.addEventListener('DOMContentLoaded', function () {
    // 1. Lấy toàn bộ cấu hình từ HTML Data Attributes
    var configEl = document.getElementById('lock-module-config');
    if (!configEl) return;
    var config = {
      isLocked: configEl.dataset.isLocked === 'true',
      moduleId: configEl.dataset.moduleId,
      moduleType: configEl.dataset.moduleType,
      currentUserId: parseInt(configEl.dataset.currentUserId),
      label: configEl.dataset.label,
      cancelUrl: configEl.dataset.cancelUrl,
      ajaxUrl: typeof bm_vars !== 'undefined' ? bm_vars.ajax_url : '',
      csrfToken: typeof bm_vars !== 'undefined' ? bm_vars.csrf_token : ''
    };
    var keepLockInterval = null;
    var checkLockInterval = null;
    window.isTakingOver = false;
    window.isReloading = false;

    // ==========================================
    // TRƯỜNG HỢP 1: TRANG ĐANG BỊ KHÓA (isLocked = true)
    // ==========================================
    if (config.isLocked) {
      if (typeof BMLib !== 'undefined' && BMLib.modal) {
        BMLib.modal('modalPostLock', {
          animation: 'fade',
          position: 'center',
          backdrop: true
        });
      }
      var takeOverBtn = document.getElementById('btn-take-over');
      var cancelBtn = document.getElementById('btn-cancel');
      if (takeOverBtn) {
        takeOverBtn.addEventListener('click', function () {
          window.isTakingOver = true;

          // Chiếm quyền trực tiếp bằng cách ghi đè Lock
          fetch(config.ajaxUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
              'X-CSRF-TOKEN': config.csrfToken
            },
            body: new URLSearchParams({
              action: 'keep-locking',
              module_id: config.moduleId,
              module: config.moduleType
            })
          }).then(function (res) {
            return res.json();
          }).then(function (data) {
            if (data.success) {
              window.isReloading = true;
              location.reload();
            } else {
              throw new Error(data.message || 'Không thể chiếm quyền chỉnh sửa.');
            }
          }).catch(function (err) {
            window.isTakingOver = false;
            alert(err.message || 'Có lỗi xảy ra khi chiếm quyền chỉnh sửa.');
          });
        });
      }
      if (cancelBtn) {
        cancelBtn.addEventListener('click', function (e) {
          e.preventDefault();
          window.location.href = config.cancelUrl;
        });
      }
    }
    // ==========================================
    // TRƯỜNG HỢP 2: TRANG KHÔNG BỊ KHÓA (Sở hữu Lock)
    // ==========================================
    else {
      function keepLocking() {
        keepLockInterval = setInterval(function () {
          fetch(config.ajaxUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
              'X-CSRF-TOKEN': config.csrfToken
            },
            body: new URLSearchParams({
              action: 'keep-locking',
              module_id: config.moduleId,
              module: config.moduleType
            })
          }).then(function (response) {
            return response.json();
          }).catch(function () {
            console.warn("⚠️ Keep locking request failed");
          });
        }, 60000); // 1 phút
      }
      function checkLockStatusAjax() {
        checkLockInterval = setInterval(function () {
          fetch(config.ajaxUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
              'X-CSRF-TOKEN': config.csrfToken
            },
            body: new URLSearchParams({
              action: 'check-lock',
              module_id: config.moduleId,
              module: config.moduleType
            })
          }).then(function (res) {
            return res.json();
          }).then(function (data) {
            // Nếu bài viết đã bị chiếm quyền bởi người khác
            if (data.locked && config.currentUserId !== data.locked_by_user_id) {
              clearInterval(keepLockInterval);
              clearInterval(checkLockInterval);
              setTimeout(function () {
                alert("".concat(config.label, " \u0111ang \u0111\u01B0\u1EE3c ch\u1EC9nh s\u1EEDa b\u1EDFi: ").concat(data.locked_by, ". B\u1EA1n s\u1EBD \u0111\u01B0\u1EE3c chuy\u1EC3n v\u1EC1 danh s\xE1ch."));
                window.location.href = config.cancelUrl;
              }, 100);
            }
          }).catch(function () {
            console.warn("⚠️ Check lock request failed");
          });
        }, 5000); // 5 giây
      }
      function unlockOnLeave() {
        var isUnlocked = false;
        var sendUnlockRequest = function sendUnlockRequest() {
          if (isUnlocked || window.isReloading || window.isTakingOver) return;
          var payload = new URLSearchParams({
            action: 'unlock',
            module_id: config.moduleId,
            module: config.moduleType,
            _token: config.csrfToken
          });
          isUnlocked = true;
          if (navigator.sendBeacon) {
            navigator.sendBeacon(config.ajaxUrl, payload);
          } else {
            fetch(config.ajaxUrl, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': config.csrfToken
              },
              body: payload,
              keepalive: true
            });
          }
        };
        window.addEventListener('pagehide', sendUnlockRequest);
        document.addEventListener('click', function (e) {
          var link = e.target.closest('a');
          if (!link) return;
          var href = link.getAttribute('href');
          var target = link.getAttribute('target');
          if (!href || href.startsWith('#') || href.startsWith('javascript:') || target === '_blank') {
            return;
          }
          if (link.origin === window.location.origin) {
            e.preventDefault();
            if (!isUnlocked) {
              sendUnlockRequest();
            }
            window.location.href = href;
          }
        });
      }
      keepLocking();
      checkLockStatusAjax();
      unlockOnLeave();
    }
  });
})();
var news = {
  doAction: function doAction(event, selector, callback) {
    document.addEventListener(event, function (e) {
      var target = e.target.closest(selector);
      if (!target) return;
      e.preventDefault();
      if (typeof callback === 'function') {
        callback(target);
      } else {
        fetch(target.href).then(function (res) {
          return res.text();
        }).then(function (response) {
          // Sau khi lấy dữ liệu từ link (response)
          fetch(window.location.href).then(function (res) {
            return res.text();
          }).then(function (html) {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var newContent = doc.querySelector('.content');
            var content = document.querySelector('.content');
            if (content && newContent) {
              content.innerHTML = newContent.innerHTML;

              // Gọi lại ws.dropdown cho tất cả <select>
              content.querySelectorAll('select').forEach(function (e) {
                return ws.dropdown(e);
              });

              // Nếu response có thuộc tính "notice" thì prepend vào .content
              try {
                var json = JSON.parse(response);
                if (json.notice) {
                  var temp = document.createElement('div');
                  temp.innerHTML = json.notice;
                  content.prepend(temp.firstElementChild);
                }
              } catch (_unused) {
                // response không phải JSON => bỏ qua
              }

              // Xóa tooltip
              document.querySelectorAll('.tooltip').forEach(function (t) {
                return t.remove();
              });
            }
          });
        });
      }
    });
  },
  categoryAdder: function categoryAdder() {
    var box = document.getElementById('category-adder');
    if (!box) return;

    // Nút mở form thêm category
    var addNewBtn = box.querySelector('.taxonomy-add-new');
    if (addNewBtn) {
      addNewBtn.addEventListener('click', function () {
        var addForm = box.querySelector('.category-add');
        addForm.classList.toggle('ws-hidden-child');
        var input = box.querySelector('[name=newcategory]');
        if (input) input.focus();
      });
    }

    // Nút submit thêm category
    var submitBtn = box.querySelector('#category-add-submit');
    if (submitBtn) {
      submitBtn.addEventListener('click', function () {
        var metabox = box.closest('.metabox');
        var nameInput = box.querySelector('[name=newcategory]');
        var parentSelect = box.querySelector('[name=newcategory_parent]');
        var name = nameInput ? nameInput.value.trim() : '';
        var parentid = parentSelect && parentSelect.value ? parentSelect.value : null;
        if (!name) {
          if (nameInput) nameInput.focus();
          return;
        }

        // CHUYỂN THÀNH AJAX THUẦN (FETCH)
        var bodyData = new URLSearchParams({
          _token: bm_vars.csrf_token,
          action: 'add_category',
          taxonomy: bm_vars.taxonomy,
          screen_id: bm_vars.screen_id,
          name: name
        });
        if (parentid) bodyData.append('parentid', parentid);
        fetch(bm_vars.ajax_url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          credentials: 'include',
          body: bodyData
        }).then(function (res) {
          return res.json();
        }).then(function (response) {
          var catId = response.data.cat_id;
          var parentId = response.data.parent_id || null;

          // Tạo <li> mới
          var newItem = document.createElement('li');
          newItem.innerHTML = "\n\t\t\t\t\t\t<label>\n\t\t\t\t\t\t\t<input type=\"checkbox\" name=\"categories[]\" value=\"".concat(catId, "\" checked>\n\t\t\t\t\t\t\t<input type=\"radio\" name=\"cat_id\" value=\"").concat(catId, "\">\n\t\t\t\t\t\t\t").concat(name, "\n\t\t\t\t\t\t</label>\n\t\t\t\t\t");
          if (parentId) {
            // Tìm category cha
            var parentCheckbox = metabox.querySelector(".ul-select input[type=\"checkbox\"][value=\"".concat(parentId, "\"]"));
            if (parentCheckbox) {
              var parentLi = parentCheckbox.closest('li');
              var subMenu = parentLi.querySelector('.ul-select-sub');
              if (!subMenu) {
                subMenu = document.createElement('ul');
                subMenu.classList.add('ul-select-sub');
                parentLi.appendChild(subMenu);
              }
              subMenu.appendChild(newItem);
            }
          } else {
            // Thêm vào root list
            var rootList = metabox.querySelector('.ul-select');
            if (rootList) rootList.prepend(newItem);
          }

          // Reset form thêm category
          if (nameInput) {
            nameInput.value = '';
            nameInput.focus();
          }
          if (parentSelect) {
            // Hủy SlimSelect cũ nếu có
            if (parentSelect.slim) {
              parentSelect.slim.destroy();
            }

            // Thay thế select mới
            parentSelect.outerHTML = response.data.list_cat;

            // Khởi tạo lại dropdown
            var newSelect = document.getElementById('newcategory_parent');
            if (newSelect) ws.dropdown(newSelect);
          }
        }).catch(function (err) {
          return console.error('Fetch Error:', err);
        });
      });
    }
  },
  tagAdder: function tagAdder() {
    var metabox = document.getElementById('post-tag');
    var jaxtag = document.getElementById('jaxtag');
    if (!metabox || !jaxtag) return;
    var taglist = jaxtag.querySelector('.jaxtag__list');

    // Click ngoài danh sách tag thì xóa
    document.addEventListener('click', function (e) {
      if (taglist && !taglist.contains(e.target)) {
        taglist.remove();
      }
    });

    // Thêm tag mới
    document.addEventListener('click', function (e) {
      if (!e.target.classList.contains('tagadd')) return;
      var tagInput = jaxtag.querySelector('.bm-form-control');
      var tagchecklist = metabox.querySelector('.tagchecklist');
      if (!tagInput.value) {
        tagInput.focus();
        return;
      }
      var tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(function (el) {
        return el.value;
      });

      // CHUYỂN THÀNH AJAX THUẦN (FETCH)
      var list = jaxtag.querySelector('.jaxtag__list');
      if (list) list.remove();
      var bodyData = new URLSearchParams({
        _token: bm_vars.csrf_token,
        action: 'add-tag',
        taxonomy: bm_vars.taxonomy,
        screen_id: bm_vars.screen_id,
        name: tagInput.value
      });
      tag_ids.forEach(function (id) {
        return bodyData.append('tag_ids[]', id);
      });
      fetch(bm_vars.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        credentials: 'include',
        body: bodyData
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        tagInput.value = '';
        tagInput.focus();
        tagchecklist.outerHTML = response.data.list_tag;
      }).catch(function (err) {
        return console.error('Fetch Error:', err);
      });
    });

    // Xóa tag
    document.addEventListener('click', function (e) {
      if (!e.target.classList.contains('remove-tag-icon')) return;
      var item = e.target.parentNode;
      item.style.opacity = '0';
      setTimeout(function () {
        return item.remove();
      }, 100);
    });

    // Gợi ý tag khi gõ (sử dụng debounce gốc)
    document.addEventListener('keyup', core.delay(function (e) {
      if (e.target.name !== 'newtag') return;
      var value = e.target.value;
      if (value.length > 1) {
        var tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(function (el) {
          return el.value;
        });
        e.target.classList.add('is-loading-input');

        // CHUYỂN THÀNH AJAX THUẦN (FETCH)
        var bodyData = new URLSearchParams({
          _token: bm_vars.csrf_token,
          action: 'add-tag',
          taxonomy: bm_vars.taxonomy,
          screen_id: bm_vars.screen_id,
          name: value,
          type: 'search'
        });
        tag_ids.forEach(function (id) {
          return bodyData.append('tag_ids[]', id);
        });
        fetch(bm_vars.ajax_url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          credentials: 'include',
          body: bodyData
        }).then(function (res) {
          return res.json();
        }).then(function (response) {
          var oldList = jaxtag.querySelector('.jaxtag__list');
          if (response.data.list) {
            if (oldList) oldList.outerHTML = response.data.list;else jaxtag.insertAdjacentHTML('beforeend', response.data.list);
          }
          e.target.classList.remove('is-loading-input');
        }).catch(function (err) {
          console.error('Fetch Error:', err);
          e.target.classList.remove('is-loading-input');
        });
      } else {
        var oldList = jaxtag.querySelector('.jaxtag__list');
        if (oldList) oldList.remove();
      }
    }));

    // Click vào gợi ý tag
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.jaxtag__list button')) return;
      var btn = e.target.closest('.jaxtag__list button');
      var value = btn.textContent + ', ';
      jaxtag.querySelector('.jaxtag__inner [name="newtag"]').value = value;
      var list = jaxtag.querySelector('.jaxtag__list');
      if (list) list.remove();
    });

    // Mở danh sách tag cloud
    document.addEventListener('click', function (e) {
      if (!e.target.classList.contains('tagcloud-link')) return;
      var box = e.target.parentNode;
      var tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(function (el) {
        return el.value;
      });
      if (box.classList.contains('is-open')) {
        box.classList.remove('is-open');
        var divSelect = box.querySelector('.div-select');
        if (divSelect) divSelect.remove();
      } else {
        e.target.classList.add('is-loading');
        var list = jaxtag.querySelector('.jaxtag__list');
        if (list) list.remove();

        // CHUYỂN THÀNH AJAX THUẦN (FETCH)
        var bodyData = new URLSearchParams({
          _token: bm_vars.csrf_token,
          action: 'add-tag',
          taxonomy: bm_vars.taxonomy,
          screen_id: bm_vars.screen_id,
          type: 'list'
        });
        tag_ids.forEach(function (id) {
          return bodyData.append('tag_ids[]', id);
        });
        fetch(bm_vars.ajax_url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          credentials: 'include',
          body: bodyData
        }).then(function (res) {
          return res.json();
        }).then(function (response) {
          box.classList.add('is-open');
          if (response.data.list) {
            box.insertAdjacentHTML('beforeend', response.data.list);
          }
          e.target.classList.remove('is-loading');
        }).catch(function (err) {
          console.error('Fetch Error:', err);
          e.target.classList.remove('is-loading');
        });
      }
    });

    // Click vào tag trong tag cloud
    document.addEventListener('click', function (e) {
      if (!e.target.classList.contains('tag-cloud-link')) return;
      var name = e.target.textContent;
      var tagchecklist = metabox.querySelector('.tagchecklist');
      var input = jaxtag.querySelector('[name="newtag"]');
      input.focus();
      var tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(function (el) {
        return el.value;
      });

      // CHUYỂN THÀNH AJAX THUẦN (FETCH)
      var bodyData = new URLSearchParams({
        _token: bm_vars.csrf_token,
        action: 'add-tag',
        taxonomy: bm_vars.taxonomy,
        screen_id: bm_vars.screen_id,
        name: name
      });
      tag_ids.forEach(function (id) {
        return bodyData.append('tag_ids[]', id);
      });
      fetch(bm_vars.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        credentials: 'include',
        body: bodyData
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        tagchecklist.outerHTML = response.data.list_tag;
        var list = jaxtag.querySelector('.jaxtag__list');
        if (list) list.remove();
      }).catch(function (err) {
        return console.error('Fetch Error:', err);
      });
    });
  },
  init: function init() {
    news.categoryAdder();
    news.tagAdder();
    news.doAction('click', '.row-action-editjs', function (el) {
      var rowitem = el.closest('tr.row-item');
      var tablelist = rowitem.closest('table');
      var colspan = rowitem.querySelectorAll('td').length;
      var rowid = Number(rowitem.id.replace('row_', ''));
      var editjs = document.getElementById('editjs');
      var autoStyle = function autoStyle(tablelist) {
        var action = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : 'remove';
        if (tablelist) {
          tablelist.querySelectorAll('thead th').forEach(function (th) {
            if (action === 'set') {
              th.style.width = "".concat(th.offsetWidth, "px");
            } else {
              th.removeAttribute('style');
            }
          });
        }
      };

      // POST bằng fetch
      autoStyle(tablelist, 'set');
      fetch(el.href, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': bm_vars.csrf_token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: bm_vars.csrf_token,
          colspan: colspan,
          action: "editjs"
        })
      }).then(function (res) {
        return res.json();
      }).then(function (response) {
        if (editjs) {
          document.querySelectorAll('tr.hide').forEach(function (tr) {
            return tr.classList.remove('hide');
          });
          editjs.remove();
        }
        var row = document.getElementById('row_' + rowid);
        row.insertAdjacentHTML('afterend', response.template);
        editjs = document.getElementById('editjs');
        var firstInput = editjs.querySelector('input');
        if (firstInput) firstInput.focus();
        editjs.querySelectorAll('select').forEach(function (s) {
          return ws.dropdown(s);
        });
        row.classList.add('hide');

        // Nút cancel
        var cancelBtn = editjs.querySelector('.btn-cancel');
        if (cancelBtn) {
          cancelBtn.addEventListener('click', function (ev) {
            ev.preventDefault();
            editjs.style.transition = 'opacity 0.2s';
            editjs.style.opacity = '0';
            setTimeout(function () {
              editjs.remove();
              var msg = document.getElementById('message');
              if (msg) msg.remove();
              document.querySelectorAll('tr.hide').forEach(function (tr) {
                return tr.classList.remove('hide');
              });
              autoStyle(tablelist, 'remove');
            }, 200);
          });
        }

        // Nút submit
        var submitBtn = editjs.querySelector('.btn-submit');
        if (submitBtn) {
          submitBtn.addEventListener('click', function (ev) {
            ev.preventDefault();
            var form = submitBtn.closest('form');
            var formData = new FormData(form);
            formData.append('_token', bm_vars.csrf_token);
            fetch(response.action, {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: formData
            }).then(function (res) {
              return res.json();
            }).then(function () {
              fetch(window.location.href).then(function (res) {
                return res.text();
              }).then(function (doc) {
                var parser = new DOMParser();
                var newDoc = parser.parseFromString(doc, 'text/html');
                var newContent = newDoc.querySelector('.bm-admin-content');
                var content = document.querySelector('.bm-admin-content');
                if (newContent && content) {
                  content.innerHTML = newContent.innerHTML;
                  content.querySelectorAll('select').forEach(function (s) {
                    return ws.dropdown(s);
                  });
                  autoStyle(tablelist, 'remove');
                }
              });
            });
          });
        }

        // Enter / Escape key
        document.addEventListener('keydown', function (ev) {
          var editjs = document.getElementById('editjs');
          if (editjs) {
            if (ev.key === "Enter") {
              var _editjs$querySelector;
              ev.preventDefault();
              (_editjs$querySelector = editjs.querySelector('.btn-submit')) === null || _editjs$querySelector === void 0 || _editjs$querySelector.click();
            }
            if (ev.key === "Escape") {
              var _editjs$querySelector2;
              (_editjs$querySelector2 = editjs.querySelector('.btn-cancel')) === null || _editjs$querySelector2 === void 0 || _editjs$querySelector2.click();
            }
          }
        });
      });
    });
  }
};

// Khi DOM sẵn sàng
document.addEventListener('DOMContentLoaded', function () {
  if (document.body.classList.contains('module-post') || document.body.classList.contains('module-page')) {
    news.init();
  }
});
document.addEventListener("DOMContentLoaded", function () {
  UPLOAD.init();
  UPLOAD.popup('gallery');
});
var UPLOAD = {
  box: function box(name) {
    return document.querySelector('#gallery-box-' + name);
  },
  popup: function popup(name) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var btn = box.querySelector('.btn-popup');
    if (!btn) return;
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var fileManagerUrl = this.getAttribute('href');
      var iframe = document.getElementById('bm-filemanager-iframe');
      if (iframe && window.BMLib) {
        iframe.src = fileManagerUrl;
        BMLib.modal('bm-filemanager-modal', {
          show: true,
          backdrop: true,
          animation: 'fade',
          onClose: function onClose() {
            iframe.src = ''; // Reset iframe khi đóng
          }
        });
      }
    });
  },
  change: function change(name) {
    var input = document.getElementById(name);
    if (!input) return;
    var str = input.value.trim();
    var arr = [];
    if (str.startsWith('[')) {
      arr = JSON.parse(str);
    } else if (str) {
      arr.push(str);
    }
    UPLOAD.html(name, arr);
    UPLOAD.setVal(name);
  },
  html: function html(name, arr) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var galleries = box.querySelector('.galleries');
    if (!galleries) {
      galleries = document.createElement('div');
      galleries.className = 'galleries';
      box.prepend(galleries);
    }
    var count = galleries.querySelectorAll('.gallery-item').length;
    arr.forEach(function (v, i) {
      i += count;
      var val = v.replace(UPLOAD_URL, '');
      var cls = 'gallery-item gallery-item-' + i;
      var item = document.createElement('div');
      item.className = cls;
      var title = v.replace(/^.*?([^\/]+)\..+?$/, '$1');
      var inner = document.createElement('div');
      inner.className = 'inner';
      var img = document.createElement('img');
      img.src = v;
      var btn = document.createElement('button');
      btn.className = 'del button';
      btn.addEventListener('click', function () {
        return UPLOAD.del(name, i);
      });
      var inputTitle = document.createElement('input');
      inputTitle.type = 'hidden';
      inputTitle.value = title;
      inputTitle.name = name + '[' + i + '][title]';
      var inputVal = document.createElement('input');
      inputVal.type = 'hidden';
      inputVal.value = val;
      inputVal.name = name + '[' + i + '][value]';
      inner.appendChild(img);
      inner.appendChild(btn);
      inner.appendChild(inputTitle);
      inner.appendChild(inputVal);
      item.appendChild(inner);
      galleries.appendChild(item);
    });
  },
  del: function del(name, id) {
    var box = UPLOAD.box(name);
    if (!box) return;
    if (id !== 'all') {
      var item = box.querySelector('.gallery-item-' + id);
      if (item) item.remove();
    } else {
      var galleries = box.querySelector('.galleries');
      if (galleries) galleries.remove();
    }
    UPLOAD.setVal(name);
  },
  setVal: function setVal(name) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var items = box.querySelectorAll('.gallery-item');
    var input = box.querySelector('#' + name);
    if (!input) return;
    if (items.length) {
      var arr = [];
      items.forEach(function (e, i) {
        var img = e.querySelector('img');
        img.onclick = function () {
          UPLOAD.editName(name, i);
        };
        var btn = e.querySelector('.button');
        btn.onclick = function () {
          UPLOAD.del(name, i);
        };
        e.className = 'gallery-item gallery-item-' + i;
        var inputTitle = e.querySelector('input[type="hidden"]:nth-of-type(1)');
        var inputValue = e.querySelector('input[type="hidden"]:nth-of-type(2)');
        inputTitle.name = 'gallery[' + i + '][title]';
        inputValue.name = 'gallery[' + i + '][value]';
        var src = img.getAttribute('src');
        var picture = src.replace(UPLOAD_URL, '');
        arr.push(picture);
      });
      input.value = arr.join();
    } else {
      input.value = '';
      var galleries = box.querySelector('.galleries');
      if (galleries) galleries.remove();
    }
    UPLOAD.setBtn(name);
  },
  setBtn: function setBtn(name) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var btnSubmit = box.querySelector('.btn-submit');
    if (!btnSubmit) return;
    if (box.querySelectorAll('.gallery-item').length) {
      if (!box.querySelector('.btn-del-all')) {
        var uploadBtn = box.querySelector('.upload-btn');
        if (!uploadBtn) return;
        var btnDelAll = btnSubmit.cloneNode(true);
        btnDelAll.textContent = 'Xoá tất cả ảnh';
        btnDelAll.href = 'javascript:void(0);';
        btnDelAll.className = 'button btn-del-all';
        btnDelAll.addEventListener('click', function () {
          return UPLOAD.del(name, 'all');
        });
        uploadBtn.appendChild(btnDelAll);
      }
    } else {
      var btnDelAll = box.querySelector('.btn-del-all');
      if (btnDelAll) btnDelAll.remove();
    }
  },
  setName: function setName(f, name, id) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var item = box.querySelector('.gallery-item-' + id);
    if (item) {
      var input = item.querySelector('input[type="hidden"]');
      if (input) input.value = f.value;
    }
    if (document.activeElement) {
      document.activeElement.blur();
    }

    // Đóng modal sửa tiêu đề nếu có
    if (window.BMLib) {
      BMLib.modal('bm-edit-title-modal', 'hide');
    }
  },
  editName: function editName(name, id) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var item = box.querySelector('.gallery-item-' + id);
    if (!item) return;

    // Tạo hoặc lấy modal dùng chung cho việc sửa tiêu đề
    var modalEl = document.getElementById('bm-edit-title-modal');
    if (!modalEl) {
      modalEl = document.createElement('div');
      modalEl.className = 'bm-modal fade';
      modalEl.id = 'bm-edit-title-modal';
      modalEl.innerHTML = "\n\t\t\t\t<div class=\"bm-modal-content\" style=\"max-width: 500px;\">\n\t\t\t\t\t<div class=\"bm-modal-head\">\n\t\t\t\t\t\t<h5 class=\"modal-title\">S\u1EEDa ti\xEAu \u0111\u1EC1 \u1EA3nh</h5>\n\t\t\t\t\t\t<span class=\"bm-close\"><i class=\"bm-close__icon\"></i></span>\n\t\t\t\t\t</div>\n\t\t\t\t\t<div class=\"bm-modal-body\" id=\"bm-edit-title-body\"></div>\n\t\t\t\t</div>\n\t\t\t";
      document.body.appendChild(modalEl);
    }
    var clone = item.cloneNode(true);
    clone.querySelectorAll('.del, .edit-name').forEach(function (el) {
      return el.remove();
    });
    var group = document.createElement('div');
    group.className = 'input-group';
    group.style.marginTop = '15px';
    var input = document.createElement('input');
    input.className = 'bm-form-control edit-name';
    input.type = 'text';
    input.value = clone.querySelector('input[type="hidden"]').value;
    input.addEventListener('change', function () {
      UPLOAD.setName(this, name, id);
    });
    var label = document.createElement('label');
    label.className = 'input-group-addon bg-gray';
    label.textContent = 'Tiêu đề';
    group.appendChild(label);
    group.appendChild(input);
    clone.appendChild(group);
    var modalBody = modalEl.querySelector('#bm-edit-title-body');
    modalBody.innerHTML = '';
    modalBody.appendChild(clone);
    if (window.BMLib) {
      BMLib.modal('bm-edit-title-modal', 'show');
    }
  },
  init: function init() {
    document.querySelectorAll('.gallery-box').forEach(function (e) {
      var name = e.id.substring(12);
      UPLOAD.setVal(name);
    });
  }
};
var handlEmailTest = function handlEmailTest() {
  var testMailCheckbox = document.getElementById('testmail');
  var testMailFields = document.querySelectorAll('.testmail');
  var sendTestMailButton = document.getElementById('send-test-mail');
  if (testMailCheckbox) {
    testMailCheckbox.addEventListener('change', function () {
      if (testMailCheckbox.checked) {
        console.log('aaaaa');
        testMailFields.forEach(function (field) {
          field.classList.remove('hide');
          // Đợi một chút để DOM cập nhật, rồi resize
          setTimeout(function () {
            var textarea = document.getElementById('smtp_test_mess');
            ws.autoResize(textarea);
          }, 10); // delay nhỏ để browser kịp render
        });
      } else {
        testMailFields.forEach(function (field) {
          return field.classList.add('hide');
        });
      }
    });
  }
  if (sendTestMailButton) {
    sendTestMailButton.addEventListener('click', function () {
      var to = document.getElementById('smtp_test_to').value;
      var message = document.getElementById('smtp_test_mess').value;
      if (!to || !message) {
        alert('Vui lòng nhập địa chỉ email và nội dung.');
        return;
      }
      console.log(BASE_URL + '/bm-admin/email/send-test');

      // Gửi yêu cầu Ajax
      fetch(BASE_URL + '/bm-admin/email/send-test', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          to: to,
          message: message
        })
      }).then(function (response) {
        console.log('Response status:', response.status);
        return response.text(); // Đọc phản hồi dưới dạng text thay vì JSON
      }).then(function (text) {
        console.log('Response text:', text);
        var data = JSON.parse(text); // Thử parse JSON
        if (data.success) {
          alert('Gửi mail test thành công!');
        } else {
          alert('Gửi mail test thất bại: ' + data.message);
        }
      }).catch(function (error) {
        alert('Đã xảy ra lỗi: ' + error.message);
      });
    });
  }
};
document.addEventListener('DOMContentLoaded', function () {
  handlEmailTest();
});
var handlChangeBlogName = function handlChangeBlogName() {
  var blogname = document.getElementById('blogname');
  if (blogname) {
    blogname.addEventListener('input', function () {
      var selectors = ['a.site-name .title', '.site-icon-preview-site-title'];
      selectors.forEach(function (sel) {
        var element = document.querySelector(sel);
        // Kiểm tra nếu element khác null thì mới gán giá trị
        if (element) {
          element.textContent = blogname.value;
        }
      });
    });
  }
};
document.addEventListener('DOMContentLoaded', function () {
  handlChangeBlogName();
});
(function () {
  "use strict";

  // Màn hình Menu, hoạt động theo nav-menu.js của WordPress:
  // mọi thay đổi chỉ nằm trên trang cho tới khi nhấn "Lưu menu".
  var INDENT = 30;
  var MAX_DEPTH = 11;
  document.addEventListener('DOMContentLoaded', function () {
    var frame = document.getElementById('nav-menus-frame');
    if (!frame) return;
    var list = document.getElementById('menu-to-edit');
    var form = document.getElementById('update-nav-menu');
    initScreenOptions();
    initSources();
    if (!list) return; // Đang ở màn hình tạo menu mới

    var dirty = false;
    var newId = 0;

    /* ------------------------------------------------ Cây menu */

    var items = function items() {
      return Array.from(list.querySelectorAll(':scope > .menu-item'));
    };
    var depthOf = function depthOf(li) {
      return parseInt(li.dataset.depth, 10) || 0;
    };
    var field = function field(li, name) {
      return li.querySelector("[data-field=\"".concat(name, "\"]"));
    };
    var titleOf = function titleOf(li) {
      return field(li, 'title').value.trim() || li.querySelector('.menu-item-original a').textContent || '(không có tiêu đề)';
    };
    function setDepth(li, depth) {
      li.classList.remove("menu-item-depth-".concat(depthOf(li)));
      li.dataset.depth = depth;
      li.classList.add("menu-item-depth-".concat(depth));
    }

    // Mục và toàn bộ mục con cháu của nó
    function branch(li) {
      var result = [li];
      for (var next = li.nextElementSibling; next && depthOf(next) > depthOf(li); next = next.nextElementSibling) {
        result.push(next);
      }
      return result;
    }
    function parentOf(li) {
      for (var prev = li.previousElementSibling; prev; prev = prev.previousElementSibling) {
        if (depthOf(prev) < depthOf(li)) return prev;
      }
      return null;
    }
    var siblings = function siblings(li) {
      return items().filter(function (other) {
        return depthOf(other) === depthOf(li) && parentOf(other) === parentOf(li);
      });
    };

    // Chuyển cả nhánh tới trước refNode (null = cuối danh sách) với độ sâu mới
    function moveBranch(li, refNode, depth) {
      var nodes = branch(li);
      var diff = depth - depthOf(li);
      if (nodes.some(function (node) {
        return depthOf(node) + diff > MAX_DEPTH;
      })) return;
      nodes.forEach(function (node) {
        setDepth(node, depthOf(node) + diff);
        list.insertBefore(node, refNode);
      });
      changed();
    }
    function removeItem(li) {
      // Giống WordPress: mục con được đẩy lên một cấp chứ không bị xóa theo
      branch(li).slice(1).forEach(function (child) {
        return setDepth(child, depthOf(child) - 1);
      });
      li.remove();
      changed();
    }
    function changed() {
      dirty = true;
      refresh();
    }

    // Cập nhật mọi thứ phụ thuộc vào vị trí của các mục
    function refresh() {
      var all = items();
      form.classList.toggle('is-empty', all.length === 0);
      all.forEach(function (li) {
        li.querySelector('.is-submenu').hidden = depthOf(li) === 0;
        if (li.classList.contains('is-open')) refreshControls(li);
      });
      refreshBulk();
    }

    // Ô chọn mục cha, thứ tự và các nút di chuyển (chỉ tính khi mục đang mở)
    function refreshControls(li) {
      var own = branch(li);
      var parent = parentOf(li);
      var group = siblings(li);
      var index = group.indexOf(li);
      var parentSelect = li.querySelector('[data-control="parent"]');
      parentSelect.replaceChildren(new Option('Không có mục cha', '', false, !parent));
      items().filter(function (other) {
        return !own.includes(other);
      }).forEach(function (other) {
        parentSelect.add(new Option('— '.repeat(depthOf(other)) + titleOf(other), other.dataset.id, false, other === parent));
      });
      var orderSelect = li.querySelector('[data-control="order"]');
      orderSelect.replaceChildren.apply(orderSelect, _toConsumableArray(group.map(function (_, i) {
        return new Option("".concat(i + 1, " tr\xEAn ").concat(group.length), i, false, i === index);
      })));
      var button = function button(name) {
        return li.querySelector("[data-move=\"".concat(name, "\"]"));
      };
      var toggle = function toggle(name, visible, label) {
        button(name).hidden = !visible;
        if (visible && label) button(name).textContent = label;
      };
      toggle('up', index > 0);
      toggle('down', index < group.length - 1);
      toggle('top', all0() !== li);
      toggle('in', index > 0, index > 0 ? "\u0110\u1EB7t d\u01B0\u1EDBi ".concat(titleOf(group[index - 1])) : '');
      toggle('out', !!parent, parent ? "\u0110\u01B0a ra kh\u1ECFi ".concat(titleOf(parent)) : '');
      li.querySelector('.menu-item-move').hidden = items().length < 2;
    }
    var all0 = function all0() {
      return list.querySelector(':scope > .menu-item');
    };
    var afterBranch = function afterBranch(li) {
      return branch(li).pop().nextElementSibling;
    };
    var moves = {
      up: function up(li) {
        return moveBranch(li, siblings(li)[siblings(li).indexOf(li) - 1], depthOf(li));
      },
      down: function down(li) {
        return moveBranch(li, afterBranch(siblings(li)[siblings(li).indexOf(li) + 1]), depthOf(li));
      },
      top: function top(li) {
        return moveBranch(li, all0(), 0);
      },
      in: function _in(li) {
        return moveBranch(li, afterBranch(li), depthOf(li) + 1);
      },
      out: function out(li) {
        return moveBranch(li, afterBranch(parentOf(li)), depthOf(li) - 1);
      }
    };

    /* ------------------------------------------------ Mở / sửa / xóa mục */

    var snapshots = new WeakMap();
    var readFields = function readFields(li) {
      return {
        url: field(li, 'url').value.trim(),
        title: field(li, 'title').value.trim(),
        target: field(li, 'target').checked ? '_blank' : '',
        class: field(li, 'class').value.trim(),
        attr_title: field(li, 'attr_title').value.trim(),
        rel: field(li, 'rel').value.trim(),
        description: field(li, 'description').value.trim()
      };
    };
    function toggleItem(li, open) {
      open = open !== null && open !== void 0 ? open : !li.classList.contains('is-open');
      li.classList.toggle('is-open', open);
      li.querySelector('.menu-item-toggle').setAttribute('aria-expanded', open);
      if (open) {
        snapshots.set(li, readFields(li));
        refreshControls(li);
      }
    }
    var updateTitle = function updateTitle(li) {
      li.querySelector('.menu-item-title-text').textContent = titleOf(li);
    };
    list.addEventListener('click', function (e) {
      var li = e.target.closest('.menu-item');
      if (!li) return;
      if (e.target.closest('.menu-item-toggle')) {
        toggleItem(li);
      } else if (e.target.closest('.menu-item-delete')) {
        removeItem(li);
      } else if (e.target.closest('.menu-item-cancel')) {
        // Hủy: trả các ô về giá trị lúc mở rồi đóng lại
        var old = snapshots.get(li);
        Object.entries(old).forEach(function (_ref) {
          var _ref2 = _slicedToArray(_ref, 2),
            name = _ref2[0],
            value = _ref2[1];
          if (name === 'target') field(li, name).checked = value === '_blank';else field(li, name).value = value;
        });
        updateTitle(li);
        toggleItem(li, false);
      } else if (e.target.closest('[data-move]')) {
        var button = e.target.closest('[data-move]');
        moves[button.dataset.move](li);
        if (!button.hidden) button.focus();
        li.scrollIntoView({
          block: 'nearest'
        });
      } else if (e.target.closest('.remove-thumbnail')) {
        dirty = true;
      }
    });
    list.addEventListener('input', function (e) {
      var li = e.target.closest('.menu-item');
      if (e.target.dataset.field) dirty = true;
      if (e.target.dataset.field === 'title') updateTitle(li);
    });
    list.addEventListener('change', function (e) {
      var li = e.target.closest('.menu-item');
      if (e.target.classList.contains('menu-item-checkbox')) {
        refreshBulk();
      } else if (e.target.dataset.control === 'parent') {
        var parent = items().find(function (other) {
          return other.dataset.id === e.target.value;
        });
        parent ? moveBranch(li, afterBranch(parent), depthOf(parent) + 1) : moveBranch(li, null, 0);
        refreshControls(li);
      } else if (e.target.dataset.control === 'order') {
        var group = siblings(li);
        var from = group.indexOf(li);
        var to = parseInt(e.target.value, 10);
        moveBranch(li, to < from ? group[to] : afterBranch(group[to]), depthOf(li));
      }
    });

    // Enter trong một mục không được gửi cả form khi đang sửa dở
    list.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && e.target.matches('input[data-field]')) {
        e.preventDefault();
        toggleItem(e.target.closest('.menu-item'), false);
      }
    });

    /* ------------------------------------------------ Chọn hàng loạt */

    var bulkToggles = form.querySelectorAll('.menu-bulk__toggle');
    var bulkButtons = form.querySelectorAll('.menu-bulk__remove');
    var bulkPending = form.querySelector('.menu-bulk__pending');
    var checkedItems = function checkedItems() {
      return items().filter(function (li) {
        return li.querySelector('.menu-item-checkbox').checked;
      });
    };
    function refreshBulk() {
      var on = form.classList.contains('is-bulk');
      var chosen = on ? checkedItems() : [];
      bulkButtons.forEach(function (button) {
        button.disabled = chosen.length === 0;
      });
      bulkPending.hidden = chosen.length === 0;
      bulkPending.querySelector('em').textContent = chosen.map(titleOf).join(', ');
    }
    bulkToggles.forEach(function (toggle) {
      return toggle.addEventListener('change', function () {
        bulkToggles.forEach(function (other) {
          other.checked = toggle.checked;
        });
        form.classList.toggle('is-bulk', toggle.checked);
        if (!toggle.checked) items().forEach(function (li) {
          li.querySelector('.menu-item-checkbox').checked = false;
        });
        refreshBulk();
      });
    });
    bulkButtons.forEach(function (button) {
      return button.addEventListener('click', function () {
        checkedItems().forEach(removeItem);
      });
    });

    /* ------------------------------------------------ Thêm mục */

    frame.addEventListener('menu:add', function (e) {
      var template = document.getElementById('menu-item-template').innerHTML;
      e.detail.forEach(function (data) {
        var holder = document.createElement('template');
        holder.innerHTML = template.replaceAll('__ID__', "new_".concat(++newId)).trim();
        var li = holder.content.firstElementChild;
        li.dataset.type = data.type;
        li.dataset.objectId = data.object_id || '';
        li.classList.add('is-pending');
        li.querySelector('.menu-item-type').textContent = data.type_label;
        field(li, 'title').value = data.title;
        field(li, 'url').value = data.url;
        var original = li.querySelector('.menu-item-original a');
        original.textContent = data.type === 'custom' ? '' : data.title;
        original.href = data.url;
        updateTitle(li);
        list.appendChild(li);
      });
      changed();
    });

    /* ------------------------------------------------ Kéo thả */

    initDrag();
    function initDrag() {
      var drag = null;
      var hold = null;
      list.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 || !e.isPrimary || drag) return;
        if (!e.target.closest('.menu-item-bar') || e.target.closest('button, input')) return;
        var li = e.target.closest('.menu-item');
        drag = {
          li: li,
          startX: e.clientX,
          startY: e.clientY,
          x: e.clientX,
          y: e.clientY,
          active: false,
          touch: e.pointerType === 'touch'
        };
        // Màn hình cảm ứng: giữ một chút mới kéo, để vẫn cuộn trang được
        if (drag.touch) hold = setTimeout(begin, 250);
      });
      document.addEventListener('pointermove', function (e) {
        if (!drag || !e.isPrimary) return;
        drag.x = e.clientX;
        drag.y = e.clientY;
        if (!drag.active) {
          var moved = Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 5;
          if (!moved) return;
          if (drag.touch) return cancelHold();
          begin();
        }
        update();
      });
      document.addEventListener('pointerup', function () {
        return finish(true);
      });
      document.addEventListener('pointercancel', function () {
        return finish(false);
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') finish(false);
      });
      list.addEventListener('touchmove', function (e) {
        if (drag && drag.active) e.preventDefault();
      }, {
        passive: false
      });
      function cancelHold() {
        clearTimeout(hold);
        drag = null;
      }
      function begin() {
        var nodes = branch(drag.li);
        var rect = drag.li.getBoundingClientRect();
        var listRect = list.getBoundingClientRect();
        drag.active = true;
        drag.nodes = nodes;
        drag.depth = drag.originDepth = depthOf(drag.li);
        drag.subDepth = Math.max.apply(Math, _toConsumableArray(nodes.map(depthOf))) - drag.originDepth;
        drag.origin = nodes[nodes.length - 1].nextElementSibling;
        drag.barHeight = drag.li.querySelector('.menu-item-bar').offsetHeight;
        var placeholder = document.createElement('li');
        placeholder.className = 'menu-item-placeholder';
        placeholder.style.height = nodes[nodes.length - 1].getBoundingClientRect().bottom - rect.top + 'px';
        list.insertBefore(placeholder, drag.li);
        var ghost = document.createElement('ul');
        ghost.className = 'menu-edit-list menu-item-dragging';
        ghost.style.cssText = "left:".concat(listRect.left, "px;top:").concat(rect.top, "px;width:").concat(listRect.width, "px");
        ghost.append.apply(ghost, _toConsumableArray(nodes));
        list.appendChild(ghost);
        drag.placeholder = placeholder;
        drag.ghost = ghost;
        document.body.classList.add('is-dragging-menu');
        update();
        autoScroll();
      }
      function update() {
        var _drag = drag,
          placeholder = _drag.placeholder,
          ghost = _drag.ghost;
        var dx = drag.x - drag.startX;
        ghost.style.transform = "translate(".concat(dx, "px, ").concat(drag.y - drag.startY, "px)");

        // Vị trí dọc: so tâm thanh đang kéo với tâm từng mục còn lại
        var center = drag.li.getBoundingClientRect().top + drag.barHeight / 2;
        var next = items().find(function (li) {
          var rect = li.getBoundingClientRect();
          return center < rect.top + rect.height / 2;
        }) || ghost;
        if (placeholder.nextElementSibling !== next) list.insertBefore(placeholder, next);

        // Độ sâu: theo khoảng kéo ngang, giới hạn bởi mục ngay trước và ngay sau
        var prev = placeholder.previousElementSibling;
        var max = prev ? Math.min(depthOf(prev) + 1, MAX_DEPTH - drag.subDepth) : 0;
        var min = next !== ghost ? depthOf(next) : 0;
        drag.depth = Math.max(min, Math.min(max, Math.round((drag.originDepth * INDENT + dx) / INDENT)));
        placeholder.style.marginLeft = drag.depth * INDENT + 'px';
      }
      function autoScroll() {
        if (!drag || !drag.active) return;
        var edge = 60;
        var speed = drag.y < edge ? drag.y - edge : Math.max(0, drag.y - (window.innerHeight - edge));
        if (speed) {
          window.scrollBy(0, speed / 4);
          update();
        }
        requestAnimationFrame(autoScroll);
      }
      function finish(commit) {
        clearTimeout(hold);
        if (!drag) return;
        var _drag2 = drag,
          active = _drag2.active,
          nodes = _drag2.nodes,
          placeholder = _drag2.placeholder,
          ghost = _drag2.ghost,
          origin = _drag2.origin,
          originDepth = _drag2.originDepth,
          depth = _drag2.depth;
        drag = null;
        if (!active) return;
        nodes.forEach(function (node) {
          return list.insertBefore(node, commit ? placeholder : origin && origin !== ghost ? origin : ghost);
        });
        placeholder.remove();
        ghost.remove();
        document.body.classList.remove('is-dragging-menu');
        if (commit) {
          nodes.forEach(function (node) {
            return setDepth(node, depthOf(node) + depth - originDepth);
          });
          if (depth !== originDepth || nodes[nodes.length - 1].nextElementSibling !== origin) dirty = true;
        }
        refresh();
      }
    }

    /* ------------------------------------------------ Lưu / xóa menu */

    form.addEventListener('input', function (e) {
      if (e.target.name) dirty = true;
    });
    form.addEventListener('submit', function (e) {
      // Nút "Xóa menu" thuộc form khác nên không đi qua đây
      form.elements.menu_data.value = JSON.stringify(items().map(function (li) {
        return _objectSpread({
          id: li.dataset.id,
          type: li.dataset.type,
          object_id: li.dataset.objectId,
          depth: depthOf(li),
          icon: li.querySelector('.menu-field-icon input[type="hidden"]').value
        }, readFields(li));
      }));
      dirty = false;
    });
    document.getElementById('delete-nav-menu').addEventListener('submit', function (e) {
      if (!confirm('Bạn sắp xóa vĩnh viễn menu này.\n“Hủy” để dừng, “OK” để xóa.')) {
        e.preventDefault();
        return;
      }
      dirty = false;
    });
    window.addEventListener('beforeunload', function (e) {
      if (dirty) {
        e.preventDefault();
        e.returnValue = '';
      }
    });
    refresh();

    /* ================================================ Cột trái */

    function initSources() {
      frame.querySelectorAll('.menu-source').forEach(function (source) {
        var type = source.dataset.source;
        var typeLabel = source.dataset.typeLabel;
        var add = function add(entries) {
          return frame.dispatchEvent(new CustomEvent('menu:add', {
            detail: entries
          }));
        };
        if (type === 'custom') {
          var url = document.getElementById('custom-menu-url');
          var title = document.getElementById('custom-menu-title');
          var submit = function submit() {
            url.classList.toggle('form-invalid', !url.value.trim());
            title.classList.toggle('form-invalid', !title.value.trim());
            if (!url.value.trim() || !title.value.trim()) return;
            add([{
              type: type,
              type_label: typeLabel,
              title: title.value.trim(),
              url: url.value.trim()
            }]);
            url.value = title.value = '';
          };
          source.querySelector('.menu-source__add').addEventListener('click', submit);
          [url, title].forEach(function (input) {
            return input.addEventListener('keydown', function (e) {
              if (e.key === 'Enter') submit();
            });
          });
          return;
        }
        var panel = function panel(name) {
          return source.querySelector("[data-source-panel=\"".concat(name, "\"]"));
        };
        var activePanel = function activePanel() {
          return source.querySelector('.menu-source__panel:not([hidden])');
        };
        var selectAll = source.querySelector('.menu-source__all');
        var allLoaded = false;
        source.querySelectorAll('[data-source-tab]').forEach(function (tab) {
          return tab.addEventListener('click', function () {
            source.querySelectorAll('[data-source-tab]').forEach(function (other) {
              return other.classList.toggle('active', other === tab);
            });
            source.querySelectorAll('.menu-source__panel').forEach(function (p) {
              p.hidden = p.dataset.sourcePanel !== tab.dataset.sourceTab;
            });
            selectAll.checked = false;
            if (tab.dataset.sourceTab === 'all' && !allLoaded) {
              allLoaded = true;
              load('all', 1);
            }
            if (tab.dataset.sourceTab === 'search') panel('search').querySelector('input[type="search"]').focus();
          });
        });
        var request = 0;
        function load(tab, page, keyword) {
          var current = ++request;
          var ul = panel(tab).querySelector('.menu-source__list');
          ul.replaceChildren(message('Đang tải…'));
          var query = new URLSearchParams({
            type: type,
            tab: tab,
            page: page,
            lang: frame.dataset.lang
          });
          if (keyword !== undefined) query.set('s', keyword);
          fetch("".concat(frame.dataset.itemsUrl, "?").concat(query), {
            headers: {
              Accept: 'application/json'
            },
            credentials: 'same-origin'
          }).then(function (response) {
            if (!response.ok) throw new Error(response.status);
            return response.json();
          }).then(function (data) {
            if (current !== request) return; // Đã có lượt tìm mới hơn
            ul.replaceChildren.apply(ul, _toConsumableArray(data.items.length ? data.items.map(row) : [message('Không tìm thấy kết quả nào.')]));
            if (tab === 'all') pagination(data);
          }).catch(function () {
            if (current !== request) return;
            if (tab === 'all') allLoaded = false;
            ul.replaceChildren(message('Không tải được danh sách. Vui lòng thử lại.'));
          });
        }
        function message(text) {
          var li = document.createElement('li');
          li.className = 'menu-source__empty';
          li.textContent = text;
          return li;
        }
        function row(entry) {
          var li = document.createElement('li');
          var label = document.createElement('label');
          var input = document.createElement('input');
          input.type = 'checkbox';
          input.value = entry.id;
          input.dataset.title = entry.title;
          input.dataset.url = entry.url;
          label.append(input, ' ' + entry.title + (entry.front ? ' — Trang chủ' : ''));
          li.style.paddingLeft = entry.depth * 18 + 'px';
          li.append(label);
          return li;
        }
        function pagination(data) {
          var _panel$querySelector;
          var buttons = [];
          var _loop = function _loop(i) {
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = i;
            button.disabled = i === data.page;
            button.addEventListener('click', function () {
              return load('all', i);
            });
            buttons.push(button);
          };
          for (var i = 1; data.pages > 1 && i <= data.pages; i++) {
            _loop(i);
          }
          (_panel$querySelector = panel('all').querySelector('.menu-source__pages')).replaceChildren.apply(_panel$querySelector, buttons);
        }
        var timer;
        var search = panel('search').querySelector('input[type="search"]');
        search.addEventListener('input', function () {
          clearTimeout(timer);
          timer = setTimeout(function () {
            var keyword = search.value.trim();
            if (keyword) return load('search', 1, keyword);
            request++;
            panel('search').querySelector('.menu-source__list').replaceChildren();
          }, 300);
        });
        selectAll.addEventListener('change', function () {
          activePanel().querySelectorAll('.menu-source__list input').forEach(function (input) {
            input.checked = selectAll.checked;
          });
        });
        source.querySelector('.menu-source__add').addEventListener('click', function () {
          var checked = Array.from(activePanel().querySelectorAll('.menu-source__list input:checked'));
          if (!checked.length) return;
          add(checked.map(function (input) {
            return {
              type: type,
              type_label: typeLabel,
              object_id: input.value,
              title: input.dataset.title,
              url: input.dataset.url
            };
          }));
          checked.forEach(function (input) {
            input.checked = false;
          });
          selectAll.checked = false;
        });
      });
    }

    /* ================================================ Tùy chọn hiển thị */

    function initScreenOptions() {
      var STORE = 'bm_menu_screen_options';
      var button = document.querySelector('.menu-screen-options__toggle');
      var options = document.getElementById('menu-screen-options');
      var saved = {};
      try {
        saved = JSON.parse(localStorage.getItem(STORE)) || {};
      } catch (e) {/* trình duyệt chặn localStorage */}
      button.addEventListener('click', function () {
        options.hidden = !options.hidden;
        button.setAttribute('aria-expanded', !options.hidden);
      });
      var nameOf = function nameOf(input) {
        return input.dataset.screenBox ? "box-".concat(input.dataset.screenBox) : "column-".concat(input.dataset.screenColumn);
      };
      function apply(input) {
        if (input.dataset.screenBox) {
          frame.querySelector("[data-source=\"".concat(input.dataset.screenBox, "\"]")).hidden = !input.checked;
        } else {
          // Dùng class trên khung để áp dụng cho cả mục được thêm sau
          frame.classList.toggle("hide-column-".concat(input.dataset.screenColumn), !input.checked);
        }
      }
      options.querySelectorAll('input').forEach(function (input) {
        var _saved$nameOf;
        input.checked = (_saved$nameOf = saved[nameOf(input)]) !== null && _saved$nameOf !== void 0 ? _saved$nameOf : input.checked;
        apply(input);
        input.addEventListener('change', function () {
          apply(input);
          saved[nameOf(input)] = input.checked;
          try {
            localStorage.setItem(STORE, JSON.stringify(saved));
          } catch (e) {/* bỏ qua */}
        });
      });
    }
  });
})();

// const themes = [
//     {
//         img: './images/screenshot.png',
//         title: 'PetStore',
//         version: '1.0',
//         author: 'Cầm Bá Mão',
//         description: [
//             'Pet Store là giao diện thiết kế tối ưu cho các cửa hàng bán sản phẩm thú cưng.',
//             'Giao diện hỗ trợ trải nghiệm mượt mà trên mọi thiết bị...',
//             'Phù hợp cho các shop thú cưng, spa, doanh nghiệp...'
//         ]
//     },
//     {
//         img: './images/screenshot.png',
//         title: 'Twenty Twenty-Four',
//         version: '2.1',
//         author: 'WordPress Team',
//         description: [
//             'Một theme hiện đại, đa mục đích...',
//             'Thiết kế linh hoạt, tối ưu Gutenberg...',
//         ]
//     },
//     {
//         img: './images/screenshot.png',
//         title: 'Twenty Twenty-Three',
//         version: '2.0',
//         author: 'WordPress Team',
//         description: [
//             'Theme nhẹ, tối ưu tốc độ...',
//             'Phù hợp blog và các trang đơn giản...',
//         ]
//     }
// ];
var themes = window.themeData;
function modalTheme() {
  var modal = document.querySelector('.bm-single-theme');
  var themeItems = document.querySelectorAll('.bm-theme-item');
  var btnClose = document.querySelector('.bm-single-theme__close');
  var btnPrev = document.querySelector('.bm-single-theme__arrow--prev');
  var btnNext = document.querySelector('.bm-single-theme__arrow--next');

  // Các element trong modal
  var imgEl = document.querySelector('.theme-screenshots img');
  var nameEl = document.querySelector('.theme-name');
  var versionEl = document.querySelector('.theme-version');
  var authorEl = document.querySelector('.theme-author a');
  var descBox = document.querySelector('.theme-description');
  var currentLabel = document.querySelector('.current-label');
  var bottomBtn = document.querySelector('.bm-single-theme__bottom .bm-btn');
  if (!modal || !themeItems.length || !imgEl || !nameEl || !versionEl || !authorEl || !descBox || !currentLabel || !bottomBtn) {
    // console.warn('Theme modal elements missing!');
    return;
  }
  var currentIndex = 0;

  // Hàm render theme vào modal
  function loadTheme(index) {
    var t = themes[index];
    console.log(t);
    imgEl.src = t.screenshot;
    nameEl.childNodes[0].nodeValue = t.name + " "; // giữ span version
    versionEl.textContent = "Phiên bản: " + t.version;
    authorEl.textContent = t.author;
    authorEl.href = t.author_uri || "#";

    // render description <p>
    descBox.innerHTML = "";
    t.description.forEach(function (p) {
      var el = document.createElement('p');
      el.textContent = p;
      descBox.appendChild(el);
    });

    // Nút activate
    if (t.is_active) {
      bottomBtn.textContent = "Đang kích hoạt";
      bottomBtn.classList.add("disabled");
      bottomBtn.onclick = null;
    } else {
      bottomBtn.textContent = "Kích hoạt";
      bottomBtn.classList.remove("disabled");
      bottomBtn.onclick = function () {
        var _document$querySelect3;
        var form = (_document$querySelect3 = document.querySelector("form input[value=\"".concat(t.slug, "\"]"))) === null || _document$querySelect3 === void 0 ? void 0 : _document$querySelect3.closest("form");
        if (form) form.submit();
      };
    }

    // ⭐ Ẩn/hiện current-label
    currentLabel.style.display = t.is_active ? "inline-block" : "none";
  }

  // Click từng theme → mở modal
  themeItems.forEach(function (item) {
    item.addEventListener('click', function (e) {
      // Nếu click vào form hoặc button trong form thì không mở modal
      if (e.target.closest('form')) return;
      currentIndex = parseInt(item.dataset.index) || 0;
      loadTheme(currentIndex);
      modal.classList.add('active');
    });
  });

  // Close modal
  btnClose.addEventListener('click', function () {
    modal.classList.remove('active');
  });

  // Click ngoài modal
  modal.addEventListener('click', function (e) {
    if (e.target === modal) {
      modal.classList.remove('active');
    }
  });

  // Prev / Next
  btnPrev.addEventListener('click', function () {
    currentIndex = (currentIndex - 1 + themes.length) % themes.length;
    loadTheme(currentIndex);
  });
  btnNext.addEventListener('click', function () {
    currentIndex = (currentIndex + 1) % themes.length;
    loadTheme(currentIndex);
  });
}
document.addEventListener('DOMContentLoaded', function () {
  if (document.body.classList.contains('module-themes')) {
    modalTheme();
  }
});
document.querySelectorAll('input[name="admin_color"]').forEach(function (radio) {
  radio.addEventListener('change', function (e) {
    var selectedTheme = e.target.value;
    if (selectedTheme === 'default') {
      // Quay về theme mặc định thì xóa attribute
      document.documentElement.removeAttribute('data-theme');
    } else {
      // Áp dụng theme mới lên thẻ <html>
      document.documentElement.setAttribute('data-theme', selectedTheme);
    }
  });
});
var users = {
  password: function password(btn, action) {
    var _document$getElementB, _document$getElementB2, _document$getElementB3;
    var node = btn.parentNode;
    switch (action) {
      default:
        // Gửi AJAX POST (dùng fetch)
        fetch(ajaxUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded"
          },
          body: new URLSearchParams({
            _token: bm_vars.csrf_token
          })
        }).then(function (response) {
          return response.text();
        }).then(function (data) {
          btn.style.display = "none"; // ẩn nút "Tạo mật khẩu"

          var length = 12;
          var charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+";
          var password = "";
          for (var i = 0; i < length; i++) {
            var randomIndex = Math.floor(Math.random() * charset.length);
            password += charset[randomIndex];
          }
          var container = node.querySelector("#generated-password-field");
          if (container && !document.getElementById("password")) {
            container.innerHTML = "\n\t\t\t\t\t\t\t\t<div class=\"password-input-wrapper\">\n\t\t\t\t\t\t\t\t\t<input type=\"text\" name=\"user_pass\" value=\"".concat(password, "\" id=\"password\" minlength=\"8\" required class=\"bm-form-control check-pwd regular-text\">\n\t\t\t\t\t\t\t\t\t<div id=\"pass-strength-result\"></div>\n\t\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t\t<button name=\"hide-pw\" type=\"button\" id=\"hide-pw\" class=\"bm-btn\">\n\t\t\t\t\t\t\t\t\t<i class=\"fa-solid fa-eye-slash\"></i>\u1EA8n \u0111i\n\t\t\t\t\t\t\t\t</button>\n\t\t\t\t\t\t\t\t<button name=\"cancel-pw\" type=\"button\" id=\"cancel-pw\" class=\"bm-btn\">H\u1EE7y</button>\n\t\t\t\t\t\t\t");
          }
          var pwdInput = document.getElementById("password");
          if (pwdInput) {
            checkPasswordStrength(); // kiểm tra ban đầu
            pwdInput.focus();
            pwdInput.addEventListener("input", checkPasswordStrength);
          }
        }).catch(function (err) {
          return console.error("❌ error", err);
        });
        break;
      case "cancel":
        (_document$getElementB = document.getElementById("hide-pw")) === null || _document$getElementB === void 0 || _document$getElementB.remove();
        (_document$getElementB2 = document.getElementById("password")) === null || _document$getElementB2 === void 0 || _document$getElementB2.remove();
        (_document$getElementB3 = document.getElementById("pass-strength-result")) === null || _document$getElementB3 === void 0 || _document$getElementB3.remove();
        btn.remove();
        var generateBtn = document.getElementById("generate-pw");
        if (generateBtn) generateBtn.style.display = "inline-block";
        break;
      case "hide":
        var pw = document.getElementById("password");
        var icon = btn.querySelector("i");
        if (!pw || !icon) return;
        if (icon.classList.contains("fa-eye")) {
          icon.classList.remove("fa-eye");
          icon.classList.add("fa-eye-slash");
          pw.type = "text";
          btn.innerHTML = '<i class="fa-solid fa-eye-slash"></i>Ẩn đi';
        } else {
          icon.classList.remove("fa-eye-slash");
          icon.classList.add("fa-eye");
          pw.type = "password";
          btn.innerHTML = '<i class="fa-solid fa-eye"></i>Hiển thị';
        }
        break;
    }
  },
  rowActions: function rowActions(action) {
    document.addEventListener("click", function (e) {
      var target = e.target.closest(".row-action-" + action);
      if (!target) return;
      var row = target.closest("tr.row-item");
      if (!row) return;
      var rowid = Number(row.id.replace("row-", ""));
      if (action === "delete" && !confirm(jLang.user_delete_mess)) {
        e.preventDefault();
        return false;
      }
      return rowid;
    });
  },
  bulkActions: function bulkActions(tag) {
    var action = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : false;
    var form = tag.form;
    var name = tag.name;
    var selected = tag.value;
    if (!name.includes("2")) {
      name += "2";
    } else {
      name = name.replace("2", "");
    }
    var sel = document.getElementById(name);
    if (sel) {
      // Gán value cho select
      sel.value = selected;
      if (typeof ws !== "undefined" && ws.dropdown) {
        ws.dropdown(sel);
      }
    }
    if (form && form.querySelector("[name='action']")) {
      form.querySelector("[name='action']").value = action;
    }
  },
  init: function init() {
    document.addEventListener("click", function (e) {
      if (e.target.matches("#hide-pw")) {
        e.preventDefault();
        users.password(e.target, "hide");
      }
      if (e.target.matches("#cancel-pw")) {
        e.preventDefault();
        users.password(e.target, "cancel");
      }
      if (e.target.matches("#generate-pw")) {
        e.preventDefault();
        users.password(e.target, "generate");
      }
      if (e.target.matches(".btn-search")) {
        users.bulkActions(e.target, "search");
      }
      if (e.target.matches(".bulkactions input")) {
        var node = e.target.parentNode;
        var select = node.querySelector("select");
        if (select) {
          users.bulkActions(e.target, select.value);
        }
      }
      if (e.target.matches(".bulknewrole input")) {
        users.bulkActions(e.target, "new_role");
      }
    });
    document.addEventListener("keyup", function (e) {
      if (e.target.matches(".text-search")) {
        users.bulkActions(e.target, "search");
      }
    });
    document.addEventListener("change", function (e) {
      if (e.target.matches(".bulkactions select")) {
        users.bulkActions(e.target, e.target.value);
      }
      if (e.target.matches(".bulknewrole select")) {
        users.bulkActions(e.target, "new_role");
      }
    });
  }
};

// Khởi tạo khi DOM sẵn sàng
document.addEventListener("DOMContentLoaded", function () {
  users.init();
});