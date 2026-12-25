"use strict";

// zxcvbn nặng hơn 800KB nên chỉ tải khi thật sự cần chấm mật khẩu
let zxcvbnLoading = null;
function loadZxcvbn() {
  if (typeof window.zxcvbn === 'function') return Promise.resolve();
  if (!zxcvbnLoading) {
    zxcvbnLoading = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = BASE_URL + '/bm-admin/html/dist/js/zxcvbn.min.js';
      script.onload = resolve;
      script.onerror = () => {
        zxcvbnLoading = null;
        reject(new Error('Không tải được zxcvbn.min.js'));
      };
      document.head.appendChild(script);
    });
  }
  return zxcvbnLoading;
}
function checkPasswordStrength() {
  loadZxcvbn().then(() => {
    const input = document.querySelector(".check-pwd");
    const el = document.getElementById("pass-strength-result");
    if (!input || !el) return;
    const pwd = input.value.trim();
    el.className = "";
    input.classList.remove("short", "bad", "good", "strong");
    if (pwd === "") {
      el.classList.add("hide");
      el.textContent = "";
      return;
    }
    const score = zxcvbn(pwd).score;
    const strengthClass = ["short", "bad", "bad", "good", "strong"][score];
    el.classList.add(strengthClass);
    input.classList.add(strengthClass);
    el.textContent = ["Rất yếu", "Yếu", "Trung bình", "Tốt", "Mạnh"][score];
  }).catch(err => console.error(err));
}

// Tạo mật khẩu bằng bộ sinh số ngẫu nhiên an toàn của trình duyệt
function generatePassword(length, charset) {
  return Array.from(crypto.getRandomValues(new Uint32Array(length)), n => charset[n % charset.length]).join('');
}
var POST = {
  slugStr: str => {
    let slug = str.toLowerCase();
    slug = slug.replace(/á|à|ả|ạ|ã|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ/gi, 'a').replace(/é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ/gi, 'e').replace(/i|í|ì|ỉ|ĩ|ị/gi, 'i').replace(/ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ/gi, 'o').replace(/ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự/gi, 'u').replace(/ý|ỳ|ỷ|ỹ|ỵ/gi, 'y').replace(/đ/gi, 'd').replace(/\`|\~|\!|\@|\#|\||\$|\%|\^|\&|\*|\(|\)|\+|\=|\,|\.|\/|\?|\>|\<|\'|\"|\:|\;|_/gi, '').replace(/ /gi, "-").replace(/\-+/g, '-');
    slug = '@' + slug + '@';
    slug = slug.replace(/\@\-|\-\@|\@/gi, '');
    return slug;
  },
  handleSlugButtons: () => {
    document.addEventListener('click', e => {
      const target = e.target;
      const box = document.querySelector('#edit-slug-box');
      if (!box || !box.contains(target)) return;

      // ----- 1️⃣ Bấm "Chỉnh sửa" -----
      if (target.classList.contains('edit-slug')) {
        const hiddenInput = box.querySelector('input[type="hidden"][name="slug"]');
        const slugFromHidden = hiddenInput ? hiddenInput.value : '';
        const slugFromView = (box.querySelector('#editable-post-name')?.textContent || '').trim();
        const currentSlug = slugFromHidden || slugFromView || '';
        const link = box.querySelector('#sample-permalink a');
        let prefix = box.dataset.prefix;
        let hasTrailingSlash = box.dataset.trailingSlash;
        let queryString = box.dataset.queryString || '';
        if (!prefix && link) {
          const fullHref = link.getAttribute('href') || '';

          // Tách Query String (?...) hoặc Anchor (#...) ra khỏi URL chính
          const qIndex = fullHref.search(/[?#]/);
          let baseUrl = fullHref;
          if (qIndex !== -1) {
            baseUrl = fullHref.substring(0, qIndex);
            queryString = fullHref.substring(qIndex);
          }

          // Kiểm tra xem URL gốc có chứa dấu / ở cuối trước Query String hay không
          hasTrailingSlash = baseUrl.endsWith('/') ? '1' : '0';
          box.dataset.trailingSlash = hasTrailingSlash;
          box.dataset.queryString = queryString;

          // Tách prefix chính xác bằng cách bỏ slash cuối (nếu có) rồi lấy vị trí slash cuối cùng
          const cleanPath = baseUrl.replace(/\/$/, '');
          prefix = cleanPath.substring(0, cleanPath.lastIndexOf('/') + 1);
          box.dataset.prefix = prefix;
        }
        box.dataset.slug = currentSlug;
        target.textContent = 'Ok';
        target.className = 'save bm-btn';
        if (!box.querySelector('.cancel')) {
          const btns = box.querySelector('#edit-slug-buttons');
          if (btns) btns.insertAdjacentHTML('beforeend', '<button type="button" class="cancel bm-btn">Hủy</button>');
        }
        const trailingSlash = hasTrailingSlash === '1' || box.dataset.trailingSlash === '1' ? '/' : '';
        const currentQuery = queryString || box.dataset.queryString || '';

        // Render giao diện chỉnh sửa inline (Plain Text + Input + Slash + Query String)
        box.querySelector('#sample-permalink').innerHTML = `
					${prefix}<span id="editable-post-name"><input class="post-slug bm-form-control" type="text" name="slug" value="${currentSlug}" autocomplete="off"></span>${trailingSlash}${currentQuery}
				`;
        const inputEl = box.querySelector('input.post-slug');
        if (inputEl) {
          inputEl.focus();

          // Bắt sự kiện phím Enter (Lưu) & Esc (Hủy) trong ô input
          inputEl.addEventListener('keydown', evt => {
            if (evt.key === 'Enter') {
              evt.preventDefault();
              box.querySelector('.save')?.click();
            } else if (evt.key === 'Escape') {
              evt.preventDefault();
              box.querySelector('.cancel')?.click();
            }
          });
        }
        return;
      }

      // ----- 2️⃣ Bấm "Ok" (Lưu) -----
      if (target.classList.contains('save')) {
        const input = box.querySelector('input.post-slug');
        let newSlug = (input?.value || '').trim();
        const oldSlug = box.dataset.slug || '';
        const prefix = box.dataset.prefix || '';
        const hasTrailingSlash = box.dataset.trailingSlash === '1';
        const trailingSlash = hasTrailingSlash ? '/' : '';
        const queryString = box.dataset.queryString || '';

        // Nếu người dùng để trống ô slug -> Lấy tiêu đề bài viết làm fallback
        if (!newSlug) {
          const titleInput = document.querySelector('input[name="title"]') || document.querySelector('#title');
          const postTitle = (titleInput?.value || '').trim();
          newSlug = postTitle || oldSlug; // Nếu tiêu đề cũng trống thì lấy slug cũ
        }

        // Tối ưu slug (chuyển tiếng Việt có dấu thành chao-tat-ca-moi-nguoi)
        const slug = typeof POST !== 'undefined' && POST.slugStr ? POST.slugStr(newSlug) : newSlug;
        const permalink = `${prefix}${slug}${trailingSlash}${queryString}`;
        box.dataset.edited = '1';

        // Render lại giao diện thẻ <a> hiển thị link mới
        box.querySelector('#sample-permalink').innerHTML = `<a href="${permalink}" target="_blank">${prefix}<span id="editable-post-name">${slug}</span>${trailingSlash}${queryString}</a>`;

        // Cập nhật giá trị slug (sạch hoặc rỗng tùy theo logic backend nhận)
        let hidden = box.querySelector('input[type="hidden"][name="slug"]');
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
        const cancelBtn = box.querySelector('.cancel');
        if (cancelBtn) cancelBtn.remove();
        delete box.dataset.slug;
        delete box.dataset.prefix;
        delete box.dataset.trailingSlash;
        delete box.dataset.queryString;
        return;
      }

      // ----- 3️⃣ Bấm "Hủy" -----
      if (target.classList.contains('cancel')) {
        const slug = box.dataset.slug || '';
        const prefix = box.dataset.prefix || '';
        const hasTrailingSlash = box.dataset.trailingSlash === '1';
        const trailingSlash = hasTrailingSlash ? '/' : '';
        const queryString = box.dataset.queryString || '';
        const permalink = `${prefix}${slug}${trailingSlash}${queryString}`;
        box.querySelector('#sample-permalink').innerHTML = `<a href="${permalink}" target="_blank">${prefix}<span id="editable-post-name">${slug}</span>${trailingSlash}${queryString}</a>`;
        const saveBtn = box.querySelector('.save');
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
  slugAdd: () => {
    if (typeof bm_vars !== 'undefined' && bm_vars.screen_id === 'post_create') {
      const title = document.querySelector('#title');
      if (!title) return;
      title.addEventListener('keyup', () => {
        let val = title.value;
        let slug = POST.slugStr(val);
        let box = document.querySelector('#edit-slug-box');
        if (!box) return;
        if (box.dataset.edited == '1') return;
        if (val) box.style.removeProperty('z-index');else box.style.zIndex = -1;
        const saveBtn = box.querySelector('.save');
        if (saveBtn) saveBtn.click();
        const hidden = box.querySelector('input[name="slug"]');
        if (hidden) hidden.value = slug;
        const editable = box.querySelector('#editable-post-name');
        if (editable) editable.textContent = slug;

        // Chữ của liên kết chính là đường dẫn đầy đủ
        const link = box.querySelector('#sample-permalink a');
        if (link) link.href = link.textContent.trim();
      });
    }
  },
  init: function () {
    core.init();
    POST.slugAdd();
    POST.handleSlugButtons(); // ✅ chỉ còn 1 listener cho cả edit/save/cancel
  }
};
function changeUpload(field_id, type = 'picture') {
  let obj = typeof field_id === 'string' ? document.querySelector(field_id) : field_id;
  if (!obj) return;
  let parent = obj.parentElement;
  if (!parent) return;
  let rawSrc = obj.value.trim();
  if (!rawSrc) return;

  // Chuẩn hóa URL hiển thị (fullUrl) và URL lưu database (relativeUrl)
  let fullUrl = rawSrc;
  let relativeUrl = rawSrc;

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
  let oldPreview = parent.querySelector('.bm-upload-button__picture');
  if (oldPreview) oldPreview.remove();

  // Tạo thẻ chứa preview mới
  let picWrap = document.createElement('div');
  picWrap.classList.add('bm-upload-button__picture');
  picWrap.style.marginBottom = '10px';
  parent.prepend(picWrap);
  switch (type) {
    case 'video':
      picWrap.innerHTML = `
                <div class="embed-video embed-responsive embed-responsive-16by9">
                    <video controls preload="metadata" src="${fullUrl}"></video>
                </div>
            `;
      break;
    default:
      const box = document.getElementById('site-icon-preview');
      if (box && field_id === '#favicon') {
        box.classList.remove('hide');
        let appIcon = document.getElementById('app-icon-preview');
        let browserIcon = document.getElementById('browser-icon-preview');
        let siteIconUrl = document.getElementById('site-icon-url');
        if (appIcon) appIcon.src = fullUrl;
        if (browserIcon) browserIcon.src = fullUrl;
        if (siteIconUrl) siteIconUrl.textContent = `:root{--site-icon-url: url('${fullUrl}')}`;
      }
      let img = document.createElement('img');
      img.src = fullUrl;
      picWrap.appendChild(img);
      break;
  }

  // Cập nhật trạng thái nút bấm
  let setThumb = parent.querySelector('.set-thumbnail');
  if (setThumb) setThumb.classList.add('hide');
  let removeThumb = parent.querySelector('.remove-thumbnail');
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
  number = String(number).replace(/[.,]/g, '');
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
  let notice = "Bạn có chắc chắn xóa ID: " + id;
  notice += '\n\n"Hủy bỏ" để dừng lại. "OK" để tiếp tục?';
  if (confirm(notice)) {
    // Tìm form ẩn theo ID và submit để gửi phương thức DELETE
    let form = document.getElementById('delete-form-' + id);
    if (form) {
      form.submit();
    } else {
      alert('Không tìm thấy form xóa cho ID này!');
    }
  }
  return false; // Trả về false để thẻ <a> không tự nhảy link GET mặc định
}

// is_num
function is_num(event) {
  // Chỉ cho gõ chữ số; phím điều khiển (Enter, Ctrl+V...) vẫn dùng được
  return event.ctrlKey || event.metaKey || event.key.length > 1 || /\d/.test(event.key);
}

// do_submit
const do_submit = function (action, mess = "") {
  document.manage.action.value = action;
  if (selected_item()) {
    if (action == "delete" || action == "del") {
      if (!mess) {
        mess = "Bạn có chắc chắn xóa dữ liệu?";
        mess += '\n\n"Hủy bỏ" để dừng lại. "OK" để tiếp tục?';
      }
      if (!confirm(mess)) return false;
    }
    document.manage.submit();
  }
  return false;
};

// do_check
function do_check(id) {
  const row = document.getElementById('row_' + id);
  if (!row) return;

  // Tìm input có class "checkbox" bên trong
  const checkbox = row.querySelector('.checkbox');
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
var selected_item = function () {
  let ok = 0;
  const checkboxes = document.querySelectorAll("table.bm-table-list tbody input.checkbox");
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

// Chọn dòng trong bảng: nghe trên document nên chạy cả với dòng nạp bằng ajax
var checkAll = function () {
  document.addEventListener("change", function (e) {
    const target = e.target;
    if (target.matches('input[name=checkall]')) {
      const table = target.closest('table');
      table.querySelectorAll('input[name=checkall]').forEach(chk => chk.checked = target.checked);
      table.querySelectorAll('input.checkbox').forEach(cb => {
        cb.checked = target.checked;
        cb.closest('tr').classList.toggle('checked', target.checked);
      });
    } else if (target.matches('input.checkbox')) {
      target.closest('tr')?.classList.toggle('checked', target.checked);
      allCheck(target);
    }
  });
};

// allCheck
function allCheck(obj) {
  const table = obj.closest('.bm-table-list');
  if (!table) return;
  const isAll = !table.querySelector('tbody input.checkbox:not(:checked)');
  table.querySelectorAll('input[name=checkall]').forEach(input => input.checked = isAll);
}

//==========
document.addEventListener('DOMContentLoaded', () => {
  // Khi click .btn-upload mới load Fancybox
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-upload');
    if (!btn) return;
    e.preventDefault();
    const fileManagerUrl = btn.getAttribute('data-src');
    const iframe = document.getElementById('bm-filemanager-iframe');
    if (iframe) {
      // Đổi URL iframe thành đường dẫn dialog
      iframe.src = fileManagerUrl;

      // Mở modal thông qua BMLib.modal
      BMLib.modal('bm-filemanager-modal', {
        show: true,
        backdrop: true,
        animation: 'fade',
        onClose: () => {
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
      const el = e.target.closest('.remove-thumbnail');
      const parent = el.closest('.bm-upload-button');
      el.classList.add('hide');
      const input = parent.querySelector('input');
      if (input) input.value = '';
      const picture = parent.querySelector('.bm-upload-button__picture');
      if (picture) picture.remove();
      const setThumbnail = parent.querySelector('.set-thumbnail');
      if (setThumbnail) setThumbnail.classList.remove('hide');
      const field = el.closest('.site-icon-section');
      if (field) {
        const siteIconUrl = field.querySelector('#site-icon-url');
        if (siteIconUrl) siteIconUrl.innerHTML = '';
        const preview = field.querySelector('.site-icon-preview');
        if (preview) preview.classList.add('hide');
      }
      return false;
    }

    // --- Sự kiện: click vào .bm-upload-button__picture ---
    const pictureWrap = e.target.closest('.bm-upload-button__picture');
    if (pictureWrap) {
      const parent = pictureWrap.closest('.bm-upload-button');
      const btn = parent.querySelector('.btn-upload');
      if (btn) btn.click();
      return;
    }

    // --- 1. Xử lý click nút đóng thông báo ---
    if (e.target.matches('button.notice-dismiss')) {
      const el = e.target.parentNode;

      // Hiệu ứng fadeOut thủ công (400ms)
      el.style.transition = 'opacity 0.4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
      return;
    }

    // --- 2. Xử lý click metabox ---
    if (e.target.matches('.metabox .metabox__btn')) {
      const self = e.target;
      const node = self.closest('.metabox'); // Dùng closest để an toàn hơn parentNode nếu cấu trúc HTML thay đổi
      const inside = node.querySelector('.metabox__inside');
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

  //edit slug post
  POST.init();
});
var ws = {
  dropdown: function (sel) {
    let el = typeof sel === 'string' ? document.querySelector(sel) : sel;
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
    let optionCount = el.options.length;
    BMSelect(el, {
      showSearch: optionCount >= 10,
      floating: true,
      dropdownAutoWidth: true
    });

    // đánh dấu đã init
    el.dataset.bmSelectInit = '1';
  },
  autoResize: function (el) {
    el.style.height = "auto";
    el.style.overflow = "hidden";
    if (el.scrollHeight > 0) {
      el.style.height = el.scrollHeight + 2 + "px";
    }
  },
  bulkActions: function (doactionTopId = "doaction", doactionBottomId = "doaction2") {
    const topSel = document.getElementById(doactionTopId);
    const bottomSel = document.getElementById(doactionBottomId);
    if (!topSel || !bottomSel) return;
    const form = topSel.form;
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
    topSel.addEventListener("change", () => syncSelect(topSel, bottomSel));
    bottomSel.addEventListener("change", () => syncSelect(bottomSel, topSel));
    const submitBtns = form.querySelectorAll(".bulkactions input[type=submit]");
    submitBtns.forEach(btn => {
      btn.addEventListener("click", function (e) {
        let action = form.action.value;
        if (action) {
          e.preventDefault();
          form.submit();
        }
        form.action.value = "search";
      });
    });
  },
  init: function () {
    // Khởi tạo bulk action nếu có
    if (document.getElementById("doaction")) {
      ws.bulkActions("doaction", "doaction2");
    }

    // Khởi tạo dropdowns hàng loạt
    document.querySelectorAll("select").forEach(sel => {
      // 1. Bỏ qua select của Flatpickr
      if (sel.closest('.flatpickr-calendar')) return;

      // 2. Bỏ qua select cờ
      if (sel.id === 'flag_list' || sel.classList.contains('flag_list')) return;

      // 3. Kiểm tra xem select này có nằm trong bảng điều khiển (tablenav) hay không
      // Các select trong .tablenav-top hoặc .bulkactions mới cần bật dropdownAutoWidth
      let isTableNavSelect = sel.closest('.tablenav, .bulkactions, .bulkfilters') !== null;
      let optionCount = sel.options.length;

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
    document.querySelectorAll("textarea").forEach(area => ws.autoResize(area));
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
  function initDatepicker(selector = '.initDatepicker') {
    const lang = document.documentElement.lang || 'vi';

    // Locale VI
    const locale_vi = {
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
      const mode = input.dataset.mode === "range" ? "range" : "single";
      const useTime = input.dataset.time === "true"; // <input data-time="true">
      const dateFormat = useTime ? "d/m/Y H:i" : "d/m/Y";
      const fp = flatpickr(input, {
        mode: mode,
        enableTime: useTime,
        time_24hr: true,
        dateFormat: dateFormat,
        locale: locale_vi,
        showMonths: 1,
        onReady: function (selectedDates, dateStr, instance) {
          // Chỉ hiển thị Header tùy chỉnh (Từ ngày - Đến ngày) nếu là chế độ RANGE
          if (mode === "range") {
            const customHeaderHTML = `
							<div class="fp-custom-header">
								<div class="fp-input-group">
									<label>Từ ngày</label>
									<div class="fp-input-group__wrap">
										<input type="text" class="start-date-display" readonly placeholder="Chọn">
										<div class="fp-input-group__btn-clear" style="display: none;">
											<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path fill-rule="evenodd" clip-rule="evenodd" d="M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z" fill="#A1A1AA"/>
											</svg>
										</div>
									</div>
								</div>
								<div class="fp-input-group">
									<label>Đến ngày</label>
									<div class="fp-input-group__wrap">
										<input type="text" class="end-date-display" readonly placeholder="Chọn">
										<div class="fp-input-group__btn-clear" style="display: none;">
											<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path fill-rule="evenodd" clip-rule="evenodd" d="M0.833252 10C0.833252 4.93743 4.93731 0.833374 9.99992 0.833374C15.0625 0.833374 19.1666 4.93743 19.1666 10C19.1666 15.0627 15.0625 19.1667 9.99992 19.1667C4.93731 19.1667 0.833252 15.0627 0.833252 10ZM7.67252 6.49412C7.34708 6.16868 6.81944 6.16868 6.49401 6.49412C6.16857 6.81955 6.16857 7.34719 6.49401 7.67263L8.82142 10L6.49401 12.3275C6.16857 12.6529 6.16857 13.1805 6.49401 13.506C6.81944 13.8314 7.34708 13.8314 7.67252 13.506L9.99993 11.1786L12.3273 13.506C12.6528 13.8314 13.1804 13.8314 13.5058 13.506C13.8313 13.1805 13.8313 12.6529 13.5058 12.3275L11.1784 10L13.5058 7.67263C13.8313 7.34719 13.8313 6.81955 13.5058 6.49412C13.1804 6.16868 12.6528 6.16868 12.3273 6.49412L9.99993 8.82153L7.67252 6.49412Z" fill="#A1A1AA"/>
											</svg>
										</div>
									</div>
								</div>
							</div>
						`;
            const container = instance.calendarContainer;
            // Tránh chèn header nhiều lần
            if (!container.querySelector('.fp-custom-header')) {
              container.insertAdjacentHTML('afterbegin', customHeaderHTML);
            }

            // LOGIC CLICK CHO NÚT CLEAR
            container.querySelectorAll('.fp-input-group__btn-clear').forEach(btn => {
              btn.addEventListener('click', function (e) {
                e.stopPropagation(); // Ngăn chặn đóng lịch ngoài ý muốn
                instance.clear(); // Xóa tất cả ngày đã chọn
                instance.open(); // Giữ lịch mở để chọn lại
              });
            });
          }
        },
        onChange: function (selectedDates, dateStr, instance) {
          const container = instance.calendarContainer;
          // LOGIC CHO CHẾ ĐỘ RANGE
          if (mode === "range") {
            const startInput = container.querySelector('.start-date-display');
            const endInput = container.querySelector('.end-date-display');

            // Tìm các nút clear tương ứng
            const startClearBtn = startInput ? startInput.nextElementSibling : null;
            const endClearBtn = endInput ? endInput.nextElementSibling : null;

            // Cập nhật text và hiển thị nút Clear cho Ngày bắt đầu
            if (startInput) {
              const hasStart = selectedDates[0] !== undefined;
              startInput.value = hasStart ? instance.formatDate(selectedDates[0], "d/m/Y") : "";
              if (startClearBtn) startClearBtn.style.display = hasStart ? "block" : "none";
            }

            // Cập nhật text và hiển thị nút Clear cho Ngày kết thúc
            if (endInput) {
              const hasEnd = selectedDates[1] !== undefined;
              endInput.value = hasEnd ? instance.formatDate(selectedDates[1], "d/m/Y") : "";
              if (endClearBtn) endClearBtn.style.display = hasEnd ? "block" : "none";
            }

            // 2. LOGIC CẬP NHẬT LABEL HIỂN THỊ
            if (selectedDates.length === 2) {
              const formattedRange = `${instance.formatDate(selectedDates[0], "d/m/Y")} - ${instance.formatDate(selectedDates[1], "d/m/Y")}`;

              // 'instance.element' chính là input #hidden-datepicker
              const wrapper = instance.element.closest('.select-time') || instance.element.parentNode;

              // Tìm phần tử hiển thị label
              const displayLabel = wrapper.querySelector('.bm-single-text');

              // Tìm option "Tùy chọn ngày" để cập nhật value ngầm nếu cần
              const selectElement = wrapper.querySelector('.time-filter-select');
              const customOption = selectElement ? selectElement.querySelector('option[value="select_date"]') : null;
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
  dd: function (params, isClear) {
    if (isClear === true) console.clear();
    console.log(params);
  },
  delay: function (cb, ms) {
    let timer = 0;
    return function () {
      const context = this,
        args = arguments;
      clearTimeout(timer);
      timer = setTimeout(() => cb.apply(context, args), ms || 300);
    };
  },
  element: function (tag, options, cb) {
    const node = document.createElement(tag);

    // options là string → innerHTML
    if (typeof options === 'string') {
      node.innerHTML = options;
    }

    // options là object → attributes
    else if (options && typeof options === 'object') {
      if (options.content !== undefined) {
        node.innerHTML = options.content;
      }
      for (let name in options) {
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
  loader: function (time = 300, cb) {
    const loader = core.element('div', {
      class: 'bm-admin-loader'
    });
    const appLoader = core.element('div', {
      class: 'bm-admin-loader__wrap'
    });
    const loading = core.element('div', {
      class: 'bm-admin-loader__wrap--icon'
    });
    appLoader.appendChild(loading);
    loader.appendChild(appLoader);
    document.body.appendChild(loader);

    // FadeOut bằng requestAnimationFrame
    let start = null;
    function fade(timestamp) {
      if (!start) start = timestamp;
      const progress = timestamp - start;
      const opacity = Math.max(1 - progress / time, 0);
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
  init: function () {
    core.loader(300, () => {
      const main = document.querySelector('main');
      if (main) {
        main.style.transition = 'opacity 0.3s ease';
        main.style.opacity = 1;
      }
    });
  }
};

// Lớp dùng chung cho mọi ô soạn thảo trong admin (.editor-full, .editor-short, .editor-note).
// Loại editor lấy từ Cài đặt > Tổng quan (bm_vars.editor), script do admin_layout nạp.
window.BMEditor = function () {
  const SELECTOR = 'textarea.editor-full, textarea.editor-short, textarea.editor-note';
  const listeners = {};
  let autoId = 0;
  const modeOf = el => ['full', 'short', 'note'].find(mode => el.classList.contains('editor-' + mode));

  // Gọi mỗi khi nội dung đổi: đưa nội dung về textarea rồi báo cho nơi đang theo dõi
  function changed(el, content) {
    el.value = content;
    (listeners[el.id] || []).forEach(callback => callback(content));
  }
  const ckClosing = new WeakMap();

  // Nút "Chọn từ Media": mở trình quản lý file, chọn xong thì chèn vào vị trí con trỏ
  function ckMediaPlugin(editor) {
    editor.ui.componentFactory.add('bmMedia', locale => {
      const button = new CKEDITOR.ButtonView(locale);
      button.set({
        label: 'Chọn từ Media',
        icon: CKEDITOR.IconBrowseFiles,
        tooltip: true
      });
      button.on('execute', () => pickFile(url => ckInsertFile(editor, url)));
      return button;
    });
  }

  // Không ghi mã nội bộ data-list-item-id vào nội dung
  function ckCleanOutput(editor) {
    editor.data.on('get', (evt, args) => {
      args[0] = {
        ...args[0],
        skipListItemIds: true
      };
    }, {
      priority: 'highest'
    });
  }

  // Bảng mới chèn có sẵn viền mảnh, ghi thẳng vào style nên email và website đều hiện
  function ckNewTableBorder(editor) {
    editor.on('ready', () => {
      editor.commands.get('insertTable').on('execute', () => {
        const table = editor.model.document.selection.getFirstPosition()?.findAncestor('table');
        if (!table) return;
        editor.model.change(writer => {
          writer.setAttribute('htmlTableAttributes', {
            styles: {
              'border-collapse': 'collapse'
            }
          }, table);
          for (const item of writer.createRangeIn(table).getItems()) {
            if (!item.is('element', 'tableCell')) continue;
            writer.setAttributes({
              tableCellBorderStyle: 'solid',
              tableCellBorderColor: '#bfbfbf',
              tableCellBorderWidth: '1px',
              tableCellPadding: '6px'
            }, item);
          }
        });
      }, {
        priority: 'low'
      });
    });
  }

  // Bảng cũ kiểu <table border="1">: CKEditor 5 đổi thành border-width mà thiếu border-style nên mất viền
  function ckOldTableBorder(editor) {
    editor.data.upcastDispatcher.on('element', (evt, data) => {
      const {
        name
      } = data.viewItem;
      if (!['table', 'td', 'th'].includes(name)) return;
      const table = name === 'table' ? data.viewItem : data.viewItem.findAncestor('table');
      if (!(parseFloat(table?.getAttribute('border')) > 0)) return;
      const element = data.modelRange?.start.nodeAfter;
      const prefix = name === 'table' ? 'tableBorder' : 'tableCellBorder';
      if (element?.hasAttribute(prefix + 'Width') && !element.hasAttribute(prefix + 'Style')) {
        editor.model.change(writer => writer.setAttribute(prefix + 'Style', 'solid', element));
      }
    }, {
      priority: 'lowest'
    });
  }
  function pickFile(callback) {
    const width = Math.round(screen.availWidth * 0.8);
    const height = Math.round(screen.availHeight * 0.7);
    const popup = window.open(`${BASE_URL}/bm-admin/filemanager/dialog.php?type=all&editor=ckeditor&fldr=${MODULEJS}`, 'bm-filemanager', `width=${width},height=${height},left=${Math.round((screen.availWidth - width) / 2)},top=60,resizable=yes,scrollbars=yes`);
    if (!popup) {
      alert('Trình duyệt đang chặn cửa sổ bật lên. Hãy cho phép để chọn file.');
      return;
    }
    window.addEventListener('message', function onMessage(e) {
      if (e.source !== popup || e.origin !== location.origin) return;
      if (e.data?.source !== 'bm-filemanager' || e.data.action !== 'select_file') return;
      window.removeEventListener('message', onMessage);

      // Bỏ tên miền, chỉ giữ /uploads/... giống TinyMCE
      const url = new URL(e.data.url, BASE_URL + '/');
      callback(url.origin === location.origin ? url.pathname + url.search : url.href);
    });
  }
  function ckInsertFile(editor, url) {
    const path = url.split('?')[0];
    const safeUrl = url.replace(/"/g, '&quot;');
    if (/\.(jpe?g|png|gif|webp|svg|avif|bmp|ico)$/i.test(path)) {
      editor.execute('insertImage', {
        source: url
      });
    } else if (/\.(mp4|webm|ogv|mov)$/i.test(path)) {
      ckInsertHtml(editor, `<video controls src="${safeUrl}"></video>`);
    } else if (editor.model.document.selection.isCollapsed) {
      editor.model.change(writer => {
        const name = decodeURIComponent(path.split('/').pop());
        editor.model.insertContent(writer.createText(name, {
          linkHref: url
        }));
      });
    } else {
      editor.execute('link', url);
    }
    editor.editing.view.focus();
  }
  function ckInsertHtml(editor, html) {
    editor.model.insertContent(editor.data.toModel(editor.data.processor.toView(html)));
  }
  function ckConfig(mode) {
    const C = CKEDITOR;
    const compact = ['bold', 'italic', 'underline', 'fontColor', 'fontBackgroundColor', '|', 'bulletedList', 'numberedList', '|', 'alignment', 'link'];
    const noBorder = {
      borderStyle: 'none',
      borderColor: '',
      borderWidth: ''
    };
    const toolbars = {
      full: ['undo', 'redo', 'findAndReplace', '|', 'heading', 'fontFamily', 'fontSize', '|', 'bold', 'italic', 'underline', 'strikethrough', 'subscript', 'superscript', 'removeFormat', '|', 'fontColor', 'fontBackgroundColor', '|', 'alignment', 'bulletedList', 'numberedList', 'outdent', 'indent', '|', 'link', 'bookmark', 'bmMedia', 'insertImage', 'mediaEmbed', 'insertTable', '|', 'blockQuote', 'horizontalLine', 'pageBreak', 'codeBlock', 'htmlEmbed', 'specialCharacters', 'emoji', '|', 'showBlocks', 'sourceEditing', 'fullscreen'],
      short: [...compact, '|', 'sourceEditing'],
      note: compact
    };
    return {
      licenseKey: 'GPL',
      // bản tự lưu trữ, mã nguồn mở
      language: 'vi',
      plugins: [C.Essentials, C.Paragraph, C.Heading, C.Autoformat, C.PasteFromOffice, C.Bold, C.Italic, C.Underline, C.Strikethrough, C.Subscript, C.Superscript, C.RemoveFormat, C.FontFamily, C.FontSize, C.FontColor, C.FontBackgroundColor, C.Alignment, C.List, C.ListProperties, C.Indent, C.IndentBlock, C.BlockQuote, C.HorizontalLine, C.PageBreak, C.Link, C.LinkImage, C.AutoLink, C.Bookmark, C.ImageBlock, C.ImageInline, C.ImageToolbar, C.ImageCaption, C.ImageStyle, C.ImageResize, C.ImageTextAlternative, C.ImageInsertViaUrl, C.Table, C.TableToolbar, C.TableProperties, C.TableCellProperties, C.TableColumnResize, C.TableCaption, C.PlainTableOutput, C.MediaEmbed, C.HtmlEmbed, C.CodeBlock, C.SpecialCharacters, C.SpecialCharactersEssentials, C.Mention, C.Emoji, C.FindAndReplace, C.SourceEditing, C.ShowBlocks, C.Fullscreen, C.GeneralHtmlSupport, C.HtmlComment, ckMediaPlugin, ckCleanOutput, ckNewTableBorder, ckOldTableBorder],
      toolbar: {
        items: toolbars[mode],
        shouldNotGroupWhenFull: true
      },
      ui: {
        viewportOffset: {
          top: 40
        }
      },
      // chừa thanh admin phía trên
      heading: {
        options: [{
          model: 'paragraph',
          title: 'Đoạn văn',
          class: 'ck-heading_paragraph'
        }, ...[1, 2, 3, 4, 5, 6].map(level => ({
          model: 'heading' + level,
          view: 'h' + level,
          title: 'Tiêu đề ' + level,
          class: 'ck-heading_heading' + level
        }))]
      },
      fontFamily: {
        supportAllValues: true,
        options: ['default', 'Arial, Helvetica, sans-serif', 'Courier New, Courier, monospace', 'Georgia, serif', 'Tahoma, Geneva, sans-serif', 'Times New Roman, Times, serif', 'Verdana, Geneva, sans-serif', 'Roboto, sans-serif', 'Open Sans, sans-serif']
      },
      fontSize: {
        supportAllValues: true,
        options: [10, 12, 14, 'default', 18, 20, 24, 28, 36, 48]
      },
      list: {
        properties: {
          styles: true,
          startIndex: true,
          reversed: true
        }
      },
      link: {
        decorators: {
          newTab: {
            mode: 'manual',
            label: 'Mở trong tab mới',
            attributes: {
              target: '_blank',
              rel: 'noopener'
            }
          }
        }
      },
      image: {
        insert: {
          integrations: ['url']
        },
        resizeUnit: 'px',
        toolbar: ['imageStyle:inline', 'imageStyle:alignLeft', 'imageStyle:alignCenter', 'imageStyle:alignRight', '|', 'toggleImageCaption', 'imageTextAlternative', 'resizeImage', 'linkImage']
      },
      table: {
        contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties', 'toggleTableCaption'],
        // Mặc định là không viền để mọi viền trong bài đều được ghi ra HTML
        tableProperties: {
          defaultProperties: noBorder
        },
        tableCellProperties: {
          defaultProperties: noBorder
        }
      },
      mediaEmbed: {
        previewsInData: true
      },
      // lưu sẵn iframe để ngoài web hiện được video
      // Giữ nguyên HTML có sẵn trong bài, giống allowedContent của bản cũ
      htmlSupport: {
        allow: [{
          name: /.*/,
          attributes: true,
          classes: true,
          styles: true
        }],
        allowEmpty: ['i', 'span', 'em', 'b', 'a'] // giữ thẻ rỗng như icon Font Awesome
      }
    };
  }
  const drivers = {
    tinymce: {
      ready: () => typeof tinymce !== 'undefined',
      all: () => tinymce.get().map(editor => ({
        el: editor.getElement(),
        destroy: () => editor.remove()
      })),
      get: id => tinymce.get(id),
      content: editor => editor.initialized ? editor.getContent() : null,
      create: function (el) {
        const baseUrl = BASE_URL;
        const short = 'bold italic underline forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link';
        const modes = {
          full: {
            height: 600
          },
          short: {
            height: 300,
            toolbar: short + ' | code'
          },
          note: {
            height: 200,
            toolbar: short,
            menubar: false
          }
        };
        tinymce.init(Object.assign({
          target: el,
          menubar: 'file edit view insert format tools table help',
          resize: true,
          language: 'vi',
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
          toolbar: ['undo redo | blocks fontfamily fontsize | bold italic underline strikethrough subscript superscript | forecolor backcolor | removeformat visualblocks', 'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote div hr pagebreak | ltr rtl', 'link unlink anchor | image media table codesample emoticons charmap | searchreplace code preview fullscreen'].join(' | '),
          paste_as_text: false,
          table_default_attributes: {
            border: '1'
          },
          media_live_embeds: true,
          // Tích hợp FileManager (Responsive Filemanager)
          file_picker_callback: function (callback, value, meta) {
            let type = meta.filetype === 'image' ? 1 : 2;
            let fieldName = meta.fieldname || 'url_input';
            let cmsURL = `${baseUrl}/bm-admin/filemanager/dialog.php?type=${type}&editor=tinymce&fldr=${MODULEJS}&field_id=${fieldName}`;
            let instanceApi = tinymce.activeEditor.windowManager.openUrl({
              title: 'BM Media Manager',
              url: cmsURL,
              width: Math.round(window.innerWidth * 0.92),
              height: Math.round(window.innerHeight * 0.88),
              onMessage: function (api, message) {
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
          setup: function (editor) {
            // Đồng bộ dữ liệu ra Textarea realtime
            editor.on('keyup change Undo Redo ExecCommand', () => {
              changed(el, editor.getContent());
            });
          }
        }, modes[modeOf(el)]));
      }
    },
    ckeditor: {
      records: new Map(),
      ready: () => typeof CKEDITOR !== 'undefined' && typeof CKEDITOR.ClassicEditor === 'function',
      all() {
        return [...this.records.values()].map(record => ({
          el: record.el,
          destroy: () => this.destroy(record)
        }));
      },
      get(id) {
        return [...this.records.values()].find(record => record.el.id === id);
      },
      content: record => record.editor ? record.editor.getData() : null,
      create(el) {
        const record = {
          el,
          editor: null,
          removed: false
        };
        this.records.set(el, record);

        // Editor cũ trên cùng ô có thể chưa gỡ xong, chờ nó rồi mới tạo
        record.done = Promise.resolve(ckClosing.get(el)).then(() => record.removed ? null : CKEDITOR.ClassicEditor.create(el, ckConfig(modeOf(el)))).then(editor => {
          if (!editor) return;

          // Bị gỡ trong lúc đang khởi tạo: đóng lại, không để nó ghi đè textarea
          if (record.removed) {
            const value = el.value;
            const closed = editor.destroy();
            el.value = value;
            return closed;
          }
          record.editor = editor;
          const update = () => changed(el, editor.getData());
          editor.model.document.on('change:data', update);
          // Chế độ mã HTML không phát sự kiện change:data
          editor.ui.view.element.addEventListener('input', e => {
            if (e.target.closest('.ck-source-editing-area')) update();
          });
        }).catch(error => {
          this.records.delete(el);
          console.error('Không mở được CKEditor:', error);
        });
      },
      destroy(record) {
        record.removed = true;
        this.records.delete(record.el);
        // destroy() trả nội dung về textarea ngay, phần dọn dẹp còn lại chạy sau
        ckClosing.set(record.el, record.editor ? record.editor.destroy().catch(() => {}) : record.done);
      }
    }
  };
  const driver = drivers[window.bm_vars?.editor] || drivers.tinymce; // trang mẫu tĩnh không có bm_vars

  // Gỡ các editor nằm trong root (nội dung được trả về textarea)
  function remove(root) {
    if (!driver.ready()) return;
    driver.all().filter(item => root.contains(item.el)).forEach(item => item.destroy());
  }

  // Bật editor cho mọi ô soạn thảo trong root
  function init(root = document) {
    const fields = root.querySelectorAll(SELECTOR);
    if (!fields.length) return;
    if (!driver.ready()) {
      console.error('Chưa tải được trình soạn thảo');
      return;
    }

    // Dọn editor cũ mà ô soạn thảo không còn trên trang
    driver.all().filter(item => !document.contains(item.el)).forEach(item => item.destroy());
    fields.forEach(el => {
      if (!el.id) el.id = 'bm_editor_' + ++autoId;
      if (!driver.get(el.id)) driver.create(el);
    });
  }

  // Nội dung hiện tại; editor chưa sẵn sàng thì lấy từ textarea
  function getContent(id) {
    const editor = driver.ready() ? driver.get(id) : null;
    return (editor ? driver.content(editor) : null) ?? document.getElementById(id)?.value ?? '';
  }
  function onChange(id, callback) {
    (listeners[id] = listeners[id] || []).push(callback);
  }
  return {
    init,
    remove,
    getContent,
    onChange
  };
}();
document.addEventListener('DOMContentLoaded', () => BMEditor.init());
(function () {
  function DemoAdminBarMode() {
    const enableAdminBar = document.querySelector('#enable-admin-bar');
    if (!enableAdminBar) return;
    enableAdminBar.addEventListener('change', function () {
      const adminBarModeStatus = this.checked;
      if (adminBarModeStatus) {
        document.documentElement.classList.add('admin-bar-html');
        document.body.classList.add('admin-bar');

        // Tạo admin bar nếu chưa có
        if (!document.querySelector('#wpadminbar')) {
          const adminBar = document.createElement('div');
          adminBar.id = 'wpadminbar';
          adminBar.textContent = 'WP Admin bar';
          document.body.appendChild(adminBar);
        }
      } else {
        document.documentElement.classList.remove('admin-bar-html');
        document.body.classList.remove('admin-bar');
        const adminBar = document.querySelector('#wpadminbar');
        if (adminBar) adminBar.remove();
        document.querySelectorAll('.js-bm-navbar').forEach(el => {
          el.style.marginTop = '';
        });
      }

      // Chỉ chạy logic scroll nếu màn hình nhỏ hơn hoặc bằng 600px
      if (window.innerWidth <= 600) {
        DemoNavbarMove();
        window.addEventListener('scroll', DemoNavbarMove);
      }
      function DemoNavbarMove() {
        const top = window.scrollY;
        const offsetTop = 46 - top > 0 ? 46 - top : 0;
        const wpadminbar = document.querySelector('#wpadminbar');
        const navbars = document.querySelectorAll('.js-bm-navbar');
        if (wpadminbar && navbars.length) {
          navbars.forEach(el => {
            el.style.marginTop = `${offsetTop}px`;
          });
        } else {
          navbars.forEach(el => {
            el.style.marginTop = '';
          });
        }
      }
    });
  }
  document.addEventListener('DOMContentLoaded', () => {
    DemoAdminBarMode();
  });
})();
(function () {
  const hoverShowSubmenu = function () {
    // Hover cho dropdown cấp con
    document.querySelectorAll('[dropdown] > li').forEach(li => {
      li.addEventListener('mouseenter', () => {
        const ul = li.querySelector('ul');
        if (ul) ul.style.display = 'block';
        li.classList.add('active');
      });
      li.addEventListener('mouseleave', () => {
        const ul = li.querySelector('ul');
        if (ul) ul.style.display = 'none';
        li.classList.remove('active');
      });
    });
  };
  const buttonCollapseMenu = () => {
    // Toggle menu desktop
    const btnCollapse = document.querySelector('.bm-collapse-admin-menu');
    if (btnCollapse) {
      btnCollapse.addEventListener('click', e => {
        e.preventDefault();
        document.body.classList.toggle('sidebar-collapse');
        document.querySelector('.bm-admin-sidebar')?.classList.toggle('folded');
        const icon = btnCollapse.querySelector('.fa-solid');
        if (icon?.classList.contains('fa-arrow-circle-left')) {
          icon.classList.remove('fa-arrow-circle-left');
          icon.classList.add('fa-arrow-circle-right');
          localStorage.setItem('sidebar', 'true');
        } else {
          icon?.classList.remove('fa-arrow-circle-right');
          icon?.classList.add('fa-arrow-circle-left');
          localStorage.removeItem('sidebar');
        }
      });
    }

    // Toggle menu mobile
    const btnMobile = document.querySelector('.bm-collapse-menu-mobile');
    if (btnMobile) {
      btnMobile.addEventListener('click', e => {
        e.preventDefault();
        document.body.classList.toggle('sidebar-collapse');
        const sidebar = document.querySelector('.bm-admin-sidebar');
        sidebar?.classList.toggle('folded');
        if (sidebar?.classList.contains('folded')) {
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
      const sidebar = document.querySelector('.bm-admin-sidebar');
      sidebar?.classList.add('folded');
      const icon = document.querySelector('.bm-collapse-admin-menu .fa-solid');
      if (icon) {
        icon.classList.remove('fa-arrow-circle-left');
        icon.classList.add('fa-arrow-circle-right');
      }
    }
  }
  const handleDropdownSidebar = () => {
    // 1. Tạo duy nhất 1 hộp chứa dropdown dùng chung ngoài body (nếu chưa có)
    let sharedDropdown = document.querySelector('.dropdown-menu-sidebar[dropdown-shared]');
    if (!sharedDropdown) {
      sharedDropdown = document.createElement('ul');
      sharedDropdown.className = 'dropdown-menu-sidebar';
      sharedDropdown.setAttribute('dropdown-shared', '');
      sharedDropdown.style.position = 'absolute';
      sharedDropdown.style.display = 'none';
      document.body.appendChild(sharedDropdown);

      // Giữ dropdown luôn mở nếu người dùng rê chuột từ menu vào chính nó
      sharedDropdown.addEventListener('mouseenter', () => {
        // Xóa đếm ngược ẩn menu khi chuột đã vào trong dropdown dùng chung
        clearTimeout(window.sharedDropdownHideTimeout);
      });
      sharedDropdown.addEventListener('mouseleave', () => {
        sharedDropdown.style.display = 'none';
      });
    }

    // 2. Lắng nghe sự kiện hover trên từng mục menu chính
    document.querySelectorAll('.bm-admin-sidebar > ul > li').forEach(li => {
      if (li.classList.contains('active')) return;
      const subMenu = li.querySelector('.sub-menu');
      if (!subMenu) return;

      // Khi rê chuột vào mục menu cha
      li.addEventListener('mouseenter', () => {
        clearTimeout(window.sharedDropdownHideTimeout);

        // Cập nhật nội dung mới từ sub-menu hiện tại vào hộp dùng chung
        sharedDropdown.innerHTML = subMenu.innerHTML;
        sharedDropdown.classList.remove("is-turn-up"); // reset class quay lên

        // Tính toán vị trí hiển thị chuẩn xác
        const rect = li.getBoundingClientRect();
        const windowWidth = window.innerWidth;
        const windowHeight = window.innerHeight;
        const spacing = 4;

        // Hiển thị tạm để lấy kích thước thật của nội dung mới nạp vào
        sharedDropdown.style.visibility = 'hidden';
        sharedDropdown.style.display = 'block';
        const dropdownWidth = sharedDropdown.offsetWidth;
        const dropdownHeight = sharedDropdown.offsetHeight;
        sharedDropdown.style.visibility = 'visible';
        let adjustedLeft = rect.right + window.scrollX;
        let adjustedTop = rect.top + window.scrollY;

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
        sharedDropdown.style.top = `${adjustedTop}px`;
        sharedDropdown.style.left = `${adjustedLeft}px`;
      });

      // Khi rời chuột khỏi mục menu cha
      li.addEventListener('mouseleave', () => {
        // Gắn timeout vào đối tượng window để tất cả các li dùng chung 1 bộ đếm ngược duy nhất
        window.sharedDropdownHideTimeout = setTimeout(() => {
          sharedDropdown.style.display = 'none';
        }, 80); // Tăng lên 80ms để trải nghiệm di chuột mượt mà hơn, không bị hụt
      });
    });
  };

  // Dùng Polling AJAX thay thế cho SSE EventSource
  let noticeInterval = null;
  function handleNoticeAjax() {
    if (!location.pathname.startsWith('/bm-admin')) return;
    const fetchNotice = () => {
      // Lấy CSRF Token nếu cần
      const bodyData = new URLSearchParams({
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
      }).then(response => {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
      }).then(response => {
        const sidebar = document.querySelector(".bm-admin-sidebar");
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
          response.hooks.forEach(obj => {
            const node = document.getElementById("menu-" + obj.hook);
            if (!node) return;
            let small = node.querySelector("small");
            if (obj.notice) {
              // Nếu có thông báo mới -> Thêm hoặc thay thế badge
              if (!small) {
                let a = node.querySelector("a");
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
      }).catch(err => {
        console.error("❌ Lỗi Fetch Admin Notice:", err);
      });
    };

    // Hàm bắt đầu Polling với chu kỳ 10 giây
    const startPolling = () => {
      fetchNotice(); // Gọi ngay lập tức lần đầu
      if (noticeInterval) clearInterval(noticeInterval);
      noticeInterval = setInterval(fetchNotice, 10000); // 10 giây / lần
    };

    // Hàm dừng Polling
    const stopPolling = () => {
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
    document.addEventListener("visibilitychange", () => {
      if (document.hidden) {
        // Tab bị ẩn / người dùng chuyển sang tab khác -> Ngừng gửi request
        stopPolling();
      } else {
        // Người dùng quay lại tab -> Kích hoạt lại ngay lập tức
        startPolling();
      }
    });
  }
  document.addEventListener('DOMContentLoaded', () => {
    hoverShowSubmenu();
    buttonCollapseMenu();
    sidebarCheck();
    handleDropdownSidebar();
    handleNoticeAjax();
    document.querySelectorAll('.bm-adminbar .dropdown-menu > li').forEach(function (item) {
      item.addEventListener('mouseenter', function () {
        const submenu = item.querySelector('.dropdown-submenu');
        if (submenu) submenu.style.display = 'block';
      });
      item.addEventListener('mouseleave', function () {
        const submenu = item.querySelector('.dropdown-submenu');
        if (submenu) submenu.style.display = 'none';
      });
    });
  });
})();
(function () {
  var comment = {
    // Gửi thao tác của một dòng bình luận lên máy chủ
    request: function (el, action) {
      const rowid = Number(el.closest("tr.row-item").id.substring(4));
      return fetch(el.href, {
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
          action: action
        })
      }).then(res => res.json());
    },
    fadeIn: function (el) {
      if (!el) return;
      el.style.opacity = 0;
      el.style.transition = "opacity 0.3s";
      setTimeout(() => el.style.opacity = 1, 10);
    },
    // Mở khung trả lời / sửa nhanh ngay dưới dòng
    openRow: function (el, action) {
      const opened = document.getElementById("replyrow");
      if (opened) {
        BMEditor.remove(opened);
        opened.remove();
      }
      comment.request(el, action).then(response => {
        const row = document.getElementById("row_" + response.id);
        if (!row) return;
        document.documentElement.scrollTo({
          top: row.offsetTop - 40,
          behavior: "smooth"
        });
        row.insertAdjacentHTML("afterend", response.html);
        const reply = document.getElementById("replyrow");
        if (reply) {
          comment.fadeIn(reply);
          comment.loadScripts(reply);
          BMEditor.init(reply);
        }
      }).catch(err => console.error(err));
    },
    // Đổi trạng thái: approved, unapproved, spam, unspam
    changeStatus: function (el, action) {
      const form = el.closest("form");
      const row = el.closest("tr.row-item");
      const rowId = row.id;
      comment.request(el, action).then(response => {
        if (response.html) {
          row.outerHTML = response.html;
          comment.fadeIn(document.getElementById(rowId));
        }
        if (response.subsubsub) {
          const sub = form.querySelector(".subsubsub");
          if (sub) sub.outerHTML = response.subsubsub;
        }
      }).catch(err => console.error(err));
    },
    loadScripts: function (container) {
      container.querySelectorAll('script').forEach(oldScript => {
        const newScript = document.createElement('script');
        if (oldScript.src) {
          newScript.src = oldScript.src;
        } else {
          // Bọc script cục bộ trong IIFE
          newScript.text = `(function(){${oldScript.textContent}})();`;
        }
        document.body.appendChild(newScript);
        oldScript.remove();
      });
    },
    init: function () {
      const emailField = document.getElementById('is_email');
      if (emailField) {
        emailField.addEventListener('change', e => {
          const el = e.currentTarget;
          const field = document.getElementById('field-mailtmp');
          if (Number(el.value)) {
            field.classList.remove('hide');
          } else {
            field.classList.add('hide');
          }
        });
      }

      // Gán sự kiện click động (nút xóa dùng do_delete() ngay trong HTML)
      document.addEventListener("click", function (e) {
        const target = e.target.closest("a.row-action");
        if (!target) return;
        if (target.classList.contains("row-action-replyto")) {
          e.preventDefault();
          const notice = "Bạn chắc chắn làm điều này?\nNhững bình luận mà bạn thay đổi sẽ bị mất.";
          if (document.getElementById("replyrow") && !confirm(notice)) return;
          comment.openRow(target, "replyto");
          return;
        }
        if (target.classList.contains("row-action-editjs")) {
          e.preventDefault();
          core.loader(300);
          comment.openRow(target, "editjs");
          return;
        }
        const action = ["approved", "unapproved", "spam", "unspam"].find(name => target.classList.contains("row-action-" + name));
        if (action) {
          e.preventDefault();
          comment.changeStatus(target, action);
        }
      });

      // Làm sạch thẻ thead/tfoot
      document.querySelectorAll("thead .manage-column.column-content, tfoot .manage-column.column-content").forEach(el => {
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
    const x = nStr.split('.');
    let x1 = x[0]; // Đổi từ const sang let ở đây
    const x2 = x.length > 1 ? '.' + x[1] : '';
    const rgx = /(\d+)(\d{3})/;
    while (rgx.test(x1)) {
      x1 = x1.replace(rgx, '$1' + ',' + '$2');
    }
    return x1 + x2;
  }
  function chartInit(canvas) {
    const ctx = document.getElementById(canvas);
    if (!ctx) {
      return;
    }
    const chartEl = document.getElementById('visitor-chart');
    if (chartEl) {
      const dates = JSON.parse(chartEl.dataset.dates);
      const guests = JSON.parse(chartEl.dataset.guests);
      const visits = JSON.parse(chartEl.dataset.visits);
      const lineChart = new Chart(ctx, {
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
                label: function (tooltipItem) {
                  const label = tooltipItem.dataset.label || '';
                  const value = addCommas(tooltipItem.raw);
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
                callback: function (value) {
                  return addCommas(value);
                }
              }
            }
          }
        }
      });
      window.addEventListener('beforeprint', () => {
        lineChart.resize(600, 600);
      });
      window.addEventListener('afterprint', () => {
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
        const button = e.target.closest(".button-eye");
        if (button) {
          e.preventDefault();

          // Tìm input cùng field
          const wrap = button.closest(".bm-form-field__wrap");
          if (!wrap) return;
          const input = wrap.querySelector("input[type=password], input[type=text]");
          const icon = button.querySelector("i");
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
        const element = e.target;
        if (element.matches('.bm-generate-pw')) {
          const fieldPwd = document.getElementById('reset-pwd');
          const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+{}[]:;<>,.?/=|~`-';
          fieldPwd.value = generatePassword(16, charset);
          fieldPwd.focus();
          checkPasswordStrength();
        }
      });
    }
  }
  function handleLoginFormValidation() {
    // 1. Tìm đúng form (tìm theo action hoặc class field chứa nó)
    const form = document.querySelector('form[action*="bm-login"]');
    if (!form) return;

    // 2. Lấy đúng các input thực tế có trong HTML
    const inputs = [form.querySelector('[name=log]'), form.querySelector('[name=pwd]'), form.querySelector('[name=inputProtect]')].filter(Boolean); // Lọc bỏ input null nếu form không có

    // 3. Tìm đúng nút submit hoặc container nút
    const submitBtn = form.querySelector('.bm-btn-submit');
    if (!submitBtn) return;
    function updateButtonStatus() {
      // Check xem có ô nào bị trống không
      const hasEmptyField = inputs.some(input => input.value.trim() === '');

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
    const input = document.getElementById("reset-pwd");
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
    const inputs = document.querySelectorAll('.field-otp input');
    inputs.forEach((input, index) => {
      // --- Xử lý Chặn phím không phải là số ---
      input.addEventListener('keypress', function (e) {
        const charCode = e.which ? e.which : e.keyCode;
        // Chỉ cho phép các số từ 0-9 (charCode từ 48 đến 57)
        if (charCode > 31 && (charCode < 48 || charCode > 57)) {
          e.preventDefault();
        }
      });

      // --- Xử lý Sự kiện Paste (Dán mã) ---
      input.addEventListener('paste', function (e) {
        e.preventDefault();
        const data = e.clipboardData.getData('text').trim();
        const pasteData = data.split('').filter(char => !isNaN(char));
        pasteData.forEach((char, i) => {
          if (inputs[index + i]) {
            inputs[index + i].value = char;
          }
        });
        this.dispatchEvent(new Event('input', {
          bubbles: true
        }));
        const nextFocusIndex = Math.min(index + pasteData.length, inputs.length - 1);
        inputs[nextFocusIndex].focus();
      });

      // --- Xử lý Sự kiện Input ---
      input.addEventListener('input', function () {
        if (this.value.length > 1) {
          this.value = this.value.slice(0, 1);
        }
        if (this.value.length === 1) {
          const nextInput = inputs[index + 1];
          if (nextInput) {
            nextInput.focus();
          }
        }
      });

      // --- Xử lý Sự kiện Keydown ---
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !this.value) {
          const prevInput = inputs[index - 1];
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
  const BaMao = {
    resendBtn: document.getElementById("resendBtn"),
    countdownSpan: document.getElementById("countdown"),
    countdownTimer: null,
    // Lưu trữ ID của setInterval tại đây để quản lý tập trung

    int() {
      this.autoSubmit();
      this.autoLoadTime();
      this.countDownOTP();
    },
    autoSubmit() {
      const inputs = document.querySelectorAll('.field-otp input');
      if (!inputs.length) return;
      inputs.forEach(input => {
        input.addEventListener('input', () => {
          // Gom tất cả giá trị của các ô input lại
          const otpCode = Array.from(inputs).map(i => i.value).join('');

          // Nếu đủ 6 chữ số thì tự động Submit Form
          if (otpCode.length === 6) {
            const form = input.closest('form');
            if (form) form.submit();
          }
        });
      });
    },
    loadTime() {
      // Nếu đang có một bộ đếm chạy ngầm, xóa nó đi trước khi tạo mới để tránh bị lặp đúp
      if (this.countdownTimer) {
        clearInterval(this.countdownTimer);
      }
      let timeLeft = window.otpRemainingSeconds || 60;
      this.resendBtn.style.display = "none";
      this.countdownSpan.style.display = "inline";
      this.countdownSpan.innerText = `Gửi lại mã sau: ${timeLeft} giây`;

      // Gán vào thuộc tính của đối tượng BaMao
      this.countdownTimer = setInterval(() => {
        timeLeft--;
        this.countdownSpan.innerText = `Gửi lại mã sau: ${timeLeft} giây`;
        if (timeLeft <= 0) {
          clearInterval(this.countdownTimer);
          this.resendBtn.style.display = "inline-block";
          this.countdownSpan.style.display = "none";
        }
      }, 1000);
    },
    autoLoadTime() {
      if (window.otpRemainingSeconds > 0) {
        this.loadTime();
      }
    },
    countDownOTP() {
      if (!this.resendBtn || !this.countdownSpan) return;
      this.resendBtn.addEventListener("click", e => {
        e.preventDefault();
        this.loadTime();

        // Gửi AJAX yêu cầu resend OTP
        fetch(window.otpResendUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('input[name="_token"]').value
          },
          body: JSON.stringify({})
        }).then(response => {
          if (response.status === 401) {
            window.location.href = '/bm-login';
            return;
          }
          return response.json();
        }).then(data => {
          if (!data || !data.success) {
            alert(data && data.message || "Gửi lại mã OTP thất bại.");

            // Dừng bộ đếm và hiển thị lại nút bấm nếu API báo lỗi
            clearInterval(this.countdownTimer);
            this.resendBtn.style.display = "inline-block";
            this.countdownSpan.style.display = "none";
          }
        }).catch(() => {
          alert("Lỗi gửi lại mã OTP.");

          // Dừng bộ đếm và hiển thị lại nút bấm nếu lỗi kết nối
          clearInterval(this.countdownTimer);
          this.resendBtn.style.display = "inline-block";
          this.countdownSpan.style.display = "none";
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
  document.addEventListener('DOMContentLoaded', () => {
    // 1. Lấy toàn bộ cấu hình từ HTML Data Attributes
    const configEl = document.getElementById('lock-module-config');
    if (!configEl) return;
    const config = {
      isLocked: configEl.dataset.isLocked === 'true',
      moduleId: configEl.dataset.moduleId,
      moduleType: configEl.dataset.moduleType,
      currentUserId: parseInt(configEl.dataset.currentUserId),
      label: configEl.dataset.label,
      cancelUrl: configEl.dataset.cancelUrl,
      ajaxUrl: typeof bm_vars !== 'undefined' ? bm_vars.ajax_url : '',
      csrfToken: typeof bm_vars !== 'undefined' ? bm_vars.csrf_token : ''
    };
    let keepLockInterval = null;
    let checkLockInterval = null;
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
      const takeOverBtn = document.getElementById('btn-take-over');
      const cancelBtn = document.getElementById('btn-cancel');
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
          }).then(res => res.json()).then(data => {
            if (data.success) {
              window.isReloading = true;
              location.reload();
            } else {
              throw new Error(data.message || 'Không thể chiếm quyền chỉnh sửa.');
            }
          }).catch(err => {
            window.isTakingOver = false;
            alert(err.message || 'Có lỗi xảy ra khi chiếm quyền chỉnh sửa.');
          });
        });
      }
      if (cancelBtn) {
        cancelBtn.addEventListener('click', e => {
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
        keepLockInterval = setInterval(() => {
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
          }).then(response => response.json()).catch(() => {
            console.warn("⚠️ Keep locking request failed");
          });
        }, 60000); // 1 phút
      }
      function checkLockStatusAjax() {
        checkLockInterval = setInterval(() => {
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
          }).then(res => res.json()).then(data => {
            // Nếu bài viết đã bị chiếm quyền bởi người khác
            if (data.locked && config.currentUserId !== data.locked_by_user_id) {
              clearInterval(keepLockInterval);
              clearInterval(checkLockInterval);
              setTimeout(() => {
                alert(`${config.label} đang được chỉnh sửa bởi: ${data.locked_by}. Bạn sẽ được chuyển về danh sách.`);
                window.location.href = config.cancelUrl;
              }, 100);
            }
          }).catch(() => {
            console.warn("⚠️ Check lock request failed");
          });
        }, 5000); // 5 giây
      }
      function unlockOnLeave() {
        let isUnlocked = false;
        const sendUnlockRequest = () => {
          if (isUnlocked || window.isReloading || window.isTakingOver) return;
          const payload = new URLSearchParams({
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
        document.addEventListener('click', e => {
          // Link đã được xử lý chỗ khác, hoặc mở tab mới
          if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey) return;
          const link = e.target.closest('a');
          if (!link) return;
          const href = link.getAttribute('href');
          const target = link.getAttribute('target');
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
  doAction: (event, selector, callback) => {
    document.addEventListener(event, function (e) {
      const target = e.target.closest(selector);
      if (!target) return;
      e.preventDefault();
      if (typeof callback === 'function') {
        callback(target);
      } else {
        fetch(target.href).then(res => res.text()).then(response => {
          // Sau khi lấy dữ liệu từ link (response)
          fetch(window.location.href).then(res => res.text()).then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContent = doc.querySelector('.content');
            const content = document.querySelector('.content');
            if (content && newContent) {
              content.innerHTML = newContent.innerHTML;

              // Gọi lại ws.dropdown cho tất cả <select>
              content.querySelectorAll('select').forEach(e => ws.dropdown(e));

              // Nếu response có thuộc tính "notice" thì prepend vào .content
              try {
                const json = JSON.parse(response);
                if (json.notice) {
                  const temp = document.createElement('div');
                  temp.innerHTML = json.notice;
                  content.prepend(temp.firstElementChild);
                }
              } catch {
                // response không phải JSON => bỏ qua
              }

              // Xóa tooltip
              document.querySelectorAll('.tooltip').forEach(t => t.remove());
            }
          });
        });
      }
    });
  },
  categoryAdder: () => {
    const box = document.getElementById('category-adder');
    if (!box) return;

    // Nút mở form thêm category
    const addNewBtn = box.querySelector('.taxonomy-add-new');
    if (addNewBtn) {
      addNewBtn.addEventListener('click', () => {
        const addForm = box.querySelector('.category-add');
        addForm.classList.toggle('ws-hidden-child');
        const input = box.querySelector('[name=newcategory]');
        if (input) input.focus();
      });
    }

    // Nút submit thêm category
    const submitBtn = box.querySelector('#category-add-submit');
    if (submitBtn) {
      submitBtn.addEventListener('click', () => {
        const metabox = box.closest('.metabox');
        const nameInput = box.querySelector('[name=newcategory]');
        const parentSelect = box.querySelector('[name=newcategory_parent]');
        const name = nameInput ? nameInput.value.trim() : '';
        const parentid = parentSelect && parentSelect.value ? parentSelect.value : null;
        if (!name) {
          if (nameInput) nameInput.focus();
          return;
        }

        // CHUYỂN THÀNH AJAX THUẦN (FETCH)
        const bodyData = new URLSearchParams({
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
        }).then(res => res.json()).then(response => {
          const catId = response.data.cat_id;
          const parentId = response.data.parent_id || null;

          // Tạo <li> mới
          const newItem = document.createElement('li');
          newItem.innerHTML = `
						<label>
							<input type="checkbox" name="categories[]" value="${catId}" checked>
							<input type="radio" name="cat_id" value="${catId}">
						</label>
					`;
          newItem.querySelector('label').append(name);
          if (parentId) {
            // Tìm category cha
            const parentCheckbox = metabox.querySelector(`.ul-select input[type="checkbox"][value="${parentId}"]`);
            if (parentCheckbox) {
              let parentLi = parentCheckbox.closest('li');
              let subMenu = parentLi.querySelector('.ul-select-sub');
              if (!subMenu) {
                subMenu = document.createElement('ul');
                subMenu.classList.add('ul-select-sub');
                parentLi.appendChild(subMenu);
              }
              subMenu.appendChild(newItem);
            }
          } else {
            // Thêm vào root list
            const rootList = metabox.querySelector('.ul-select');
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
            const newSelect = document.getElementById('newcategory_parent');
            if (newSelect) ws.dropdown(newSelect);
          }
        }).catch(err => console.error('Fetch Error:', err));
      });
    }
  },
  tagAdder: () => {
    const metabox = document.getElementById('post-tag');
    const jaxtag = document.getElementById('jaxtag');
    if (!metabox || !jaxtag) return;

    // Click ngoài danh sách gợi ý thì xóa (danh sách được nạp sau nên phải tìm lúc click)
    document.addEventListener('click', e => {
      const taglist = jaxtag.querySelector('.jaxtag__list');
      if (taglist && !taglist.contains(e.target)) {
        taglist.remove();
      }
    });

    // Thêm tag mới
    document.addEventListener('click', e => {
      if (!e.target.classList.contains('tagadd')) return;
      const tagInput = jaxtag.querySelector('.bm-form-control');
      const tagchecklist = metabox.querySelector('.tagchecklist');
      if (!tagInput.value) {
        tagInput.focus();
        return;
      }
      const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);

      // CHUYỂN THÀNH AJAX THUẦN (FETCH)
      const list = jaxtag.querySelector('.jaxtag__list');
      if (list) list.remove();
      const bodyData = new URLSearchParams({
        _token: bm_vars.csrf_token,
        action: 'add-tag',
        taxonomy: bm_vars.taxonomy,
        screen_id: bm_vars.screen_id,
        name: tagInput.value
      });
      tag_ids.forEach(id => bodyData.append('tag_ids[]', id));
      fetch(bm_vars.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        credentials: 'include',
        body: bodyData
      }).then(res => res.json()).then(response => {
        tagInput.value = '';
        tagInput.focus();
        tagchecklist.outerHTML = response.data.list_tag;
      }).catch(err => console.error('Fetch Error:', err));
    });

    // Xóa tag
    document.addEventListener('click', e => {
      if (!e.target.classList.contains('remove-tag-icon')) return;
      const item = e.target.parentNode;
      item.style.opacity = '0';
      setTimeout(() => item.remove(), 100);
    });

    // Gợi ý tag khi gõ (sử dụng debounce gốc)
    document.addEventListener('keyup', core.delay(function (e) {
      if (e.target.name !== 'newtag') return;
      const value = e.target.value;
      if (value.length > 1) {
        const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);
        e.target.classList.add('is-loading-input');

        // CHUYỂN THÀNH AJAX THUẦN (FETCH)
        const bodyData = new URLSearchParams({
          _token: bm_vars.csrf_token,
          action: 'add-tag',
          taxonomy: bm_vars.taxonomy,
          screen_id: bm_vars.screen_id,
          name: value,
          type: 'search'
        });
        tag_ids.forEach(id => bodyData.append('tag_ids[]', id));
        fetch(bm_vars.ajax_url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          credentials: 'include',
          body: bodyData
        }).then(res => res.json()).then(response => {
          const oldList = jaxtag.querySelector('.jaxtag__list');
          if (response.data.list) {
            if (oldList) oldList.outerHTML = response.data.list;else jaxtag.insertAdjacentHTML('beforeend', response.data.list);
          }
          e.target.classList.remove('is-loading-input');
        }).catch(err => {
          console.error('Fetch Error:', err);
          e.target.classList.remove('is-loading-input');
        });
      } else {
        const oldList = jaxtag.querySelector('.jaxtag__list');
        if (oldList) oldList.remove();
      }
    }));

    // Click vào gợi ý tag
    document.addEventListener('click', e => {
      if (!e.target.closest('.jaxtag__list button')) return;
      const btn = e.target.closest('.jaxtag__list button');
      const value = btn.textContent + ', ';
      jaxtag.querySelector('.jaxtag__inner [name="newtag"]').value = value;
      const list = jaxtag.querySelector('.jaxtag__list');
      if (list) list.remove();
    });

    // Mở danh sách tag cloud
    document.addEventListener('click', e => {
      if (!e.target.classList.contains('tagcloud-link')) return;
      const box = e.target.parentNode;
      const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);
      if (box.classList.contains('is-open')) {
        box.classList.remove('is-open');
        const divSelect = box.querySelector('.div-select');
        if (divSelect) divSelect.remove();
      } else {
        e.target.classList.add('is-loading');
        const list = jaxtag.querySelector('.jaxtag__list');
        if (list) list.remove();

        // CHUYỂN THÀNH AJAX THUẦN (FETCH)
        const bodyData = new URLSearchParams({
          _token: bm_vars.csrf_token,
          action: 'add-tag',
          taxonomy: bm_vars.taxonomy,
          screen_id: bm_vars.screen_id,
          type: 'list'
        });
        tag_ids.forEach(id => bodyData.append('tag_ids[]', id));
        fetch(bm_vars.ajax_url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          credentials: 'include',
          body: bodyData
        }).then(res => res.json()).then(response => {
          box.classList.add('is-open');
          if (response.data.list) {
            box.insertAdjacentHTML('beforeend', response.data.list);
          }
          e.target.classList.remove('is-loading');
        }).catch(err => {
          console.error('Fetch Error:', err);
          e.target.classList.remove('is-loading');
        });
      }
    });

    // Click vào tag trong tag cloud
    document.addEventListener('click', e => {
      if (!e.target.classList.contains('tag-cloud-link')) return;
      const name = e.target.textContent;
      const tagchecklist = metabox.querySelector('.tagchecklist');
      const input = jaxtag.querySelector('[name="newtag"]');
      input.focus();
      const tag_ids = Array.from(document.querySelectorAll('[name="tag_ids[]"]')).map(el => el.value);

      // CHUYỂN THÀNH AJAX THUẦN (FETCH)
      const bodyData = new URLSearchParams({
        _token: bm_vars.csrf_token,
        action: 'add-tag',
        taxonomy: bm_vars.taxonomy,
        screen_id: bm_vars.screen_id,
        name: name
      });
      tag_ids.forEach(id => bodyData.append('tag_ids[]', id));
      fetch(bm_vars.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        credentials: 'include',
        body: bodyData
      }).then(res => res.json()).then(response => {
        tagchecklist.outerHTML = response.data.list_tag;
        const list = jaxtag.querySelector('.jaxtag__list');
        if (list) list.remove();
      }).catch(err => console.error('Fetch Error:', err));
    });
  },
  init: () => {
    news.categoryAdder();
    news.tagAdder();

    // Enter / Escape trong khung sửa nhanh: chỉ đăng ký một lần
    document.addEventListener('keydown', ev => {
      const editjs = document.getElementById('editjs');
      if (!editjs) return;
      if (ev.key === 'Enter' && ev.target.tagName !== 'TEXTAREA') {
        ev.preventDefault();
        editjs.querySelector('.btn-submit')?.click();
      } else if (ev.key === 'Escape') {
        editjs.querySelector('.btn-cancel')?.click();
      }
    });
    news.doAction('click', '.row-action-editjs', el => {
      const rowitem = el.closest('tr.row-item');
      const tablelist = rowitem.closest('table');
      const colspan = rowitem.querySelectorAll('td').length;
      let rowid = Number(rowitem.id.replace('row_', ''));
      let editjs = document.getElementById('editjs');
      const autoStyle = (tablelist, action = 'remove') => {
        if (tablelist) {
          tablelist.querySelectorAll('thead th').forEach(th => {
            if (action === 'set') {
              th.style.width = `${th.offsetWidth}px`;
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
      }).then(res => res.json()).then(response => {
        if (editjs) {
          document.querySelectorAll('tr.hide').forEach(tr => tr.classList.remove('hide'));
          editjs.remove();
        }
        const row = document.getElementById('row_' + rowid);
        row.insertAdjacentHTML('afterend', response.template);
        editjs = document.getElementById('editjs');
        const firstInput = editjs.querySelector('input');
        if (firstInput) firstInput.focus();
        editjs.querySelectorAll('select').forEach(s => ws.dropdown(s));
        row.classList.add('hide');

        // Nút cancel
        const cancelBtn = editjs.querySelector('.btn-cancel');
        if (cancelBtn) {
          cancelBtn.addEventListener('click', ev => {
            ev.preventDefault();
            editjs.style.transition = 'opacity 0.2s';
            editjs.style.opacity = '0';
            setTimeout(() => {
              editjs.remove();
              const msg = document.getElementById('message');
              if (msg) msg.remove();
              document.querySelectorAll('tr.hide').forEach(tr => tr.classList.remove('hide'));
              autoStyle(tablelist, 'remove');
            }, 200);
          });
        }

        // Nút submit
        const submitBtn = editjs.querySelector('.btn-submit');
        if (submitBtn) {
          submitBtn.addEventListener('click', ev => {
            ev.preventDefault();
            const form = submitBtn.closest('form');
            const formData = new FormData(form);
            formData.append('_token', bm_vars.csrf_token);
            fetch(response.action, {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: formData
            }).then(res => res.json()).then(() => {
              fetch(window.location.href).then(res => res.text()).then(doc => {
                const parser = new DOMParser();
                const newDoc = parser.parseFromString(doc, 'text/html');
                const newContent = newDoc.querySelector('.bm-admin-content');
                const content = document.querySelector('.bm-admin-content');
                if (newContent && content) {
                  content.innerHTML = newContent.innerHTML;
                  content.querySelectorAll('select').forEach(s => ws.dropdown(s));
                  autoStyle(tablelist, 'remove');
                }
              });
            });
          });
        }
      });
    });
  }
};

// Khi DOM sẵn sàng
document.addEventListener('DOMContentLoaded', () => {
  if (document.body.classList.contains('module-post') || document.body.classList.contains('module-page')) {
    news.init();
  }
});
document.addEventListener("DOMContentLoaded", function () {
  UPLOAD.init();
  UPLOAD.popup('gallery');
});
var UPLOAD = {
  box: function (name) {
    return document.querySelector('#gallery-box-' + name);
  },
  popup: function (name) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var btn = box.querySelector('.btn-popup');
    if (!btn) return;
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      const fileManagerUrl = this.getAttribute('href');
      const iframe = document.getElementById('bm-filemanager-iframe');
      if (iframe && window.BMLib) {
        iframe.src = fileManagerUrl;
        BMLib.modal('bm-filemanager-modal', {
          show: true,
          backdrop: true,
          animation: 'fade',
          onClose: () => {
            iframe.src = ''; // Reset iframe khi đóng
          }
        });
      }
    });
  },
  change: function (name) {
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
  html: function (name, arr) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var galleries = box.querySelector('.galleries');
    if (!galleries) {
      galleries = document.createElement('div');
      galleries.className = 'galleries';
      box.prepend(galleries);
    }
    var count = galleries.querySelectorAll('.gallery-item').length;
    arr.forEach((v, i) => {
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
      btn.type = 'button';
      btn.className = 'del button'; // setVal() gắn sự kiện xóa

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
  del: function (name, id) {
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
  setVal: function (name) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var items = box.querySelectorAll('.gallery-item');
    var input = box.querySelector('#' + name);
    if (!input) return;
    if (items.length) {
      var arr = [];
      items.forEach((e, i) => {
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
  setBtn: function (name) {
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
        btnDelAll.addEventListener('click', () => UPLOAD.del(name, 'all'));
        uploadBtn.appendChild(btnDelAll);
      }
    } else {
      var btnDelAll = box.querySelector('.btn-del-all');
      if (btnDelAll) btnDelAll.remove();
    }
  },
  setName: function (f, name, id) {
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
  editName: function (name, id) {
    var box = UPLOAD.box(name);
    if (!box) return;
    var item = box.querySelector('.gallery-item-' + id);
    if (!item) return;

    // Tạo hoặc lấy modal dùng chung cho việc sửa tiêu đề
    let modalEl = document.getElementById('bm-edit-title-modal');
    if (!modalEl) {
      modalEl = document.createElement('div');
      modalEl.className = 'bm-modal fade';
      modalEl.id = 'bm-edit-title-modal';
      modalEl.innerHTML = `
				<div class="bm-modal-content" style="max-width: 500px;">
					<div class="bm-modal-head">
						<h5 class="modal-title">Sửa tiêu đề ảnh</h5>
						<span class="bm-close"><i class="bm-close__icon"></i></span>
					</div>
					<div class="bm-modal-body" id="bm-edit-title-body"></div>
				</div>
			`;
      document.body.appendChild(modalEl);
    }
    var clone = item.cloneNode(true);
    clone.querySelectorAll('.del, .edit-name').forEach(el => el.remove());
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
    const modalBody = modalEl.querySelector('#bm-edit-title-body');
    modalBody.innerHTML = '';
    modalBody.appendChild(clone);
    if (window.BMLib) {
      BMLib.modal('bm-edit-title-modal', 'show');
    }
  },
  init: function () {
    document.querySelectorAll('.gallery-box').forEach(e => {
      var name = e.id.substring(12);
      UPLOAD.setVal(name);
    });
  }
};
const handlEmailTest = () => {
  const testMailCheckbox = document.getElementById('testmail');
  const testMailFields = document.querySelectorAll('.testmail');
  if (testMailCheckbox) {
    testMailCheckbox.addEventListener('change', function () {
      if (testMailCheckbox.checked) {
        testMailFields.forEach(field => {
          field.classList.remove('hide');
          // Đợi một chút để DOM cập nhật, rồi resize
          setTimeout(function () {
            const textarea = document.getElementById('smtp_test_mess');
            ws.autoResize(textarea);
          }, 10); // delay nhỏ để browser kịp render
        });
      } else {
        testMailFields.forEach(field => field.classList.add('hide'));
      }
    });
  }
};
document.addEventListener('DOMContentLoaded', () => {
  handlEmailTest();
});
const handlChangeBlogName = () => {
  const blogname = document.getElementById('blogname');
  if (blogname) {
    blogname.addEventListener('input', () => {
      const selectors = ['a.site-name .title', '.site-icon-preview-site-title'];
      selectors.forEach(sel => {
        const element = document.querySelector(sel);
        // Kiểm tra nếu element khác null thì mới gán giá trị
        if (element) {
          element.textContent = blogname.value;
        }
      });
    });
  }
};
document.addEventListener('DOMContentLoaded', () => {
  handlChangeBlogName();
});
(function () {
  "use strict";

  // Màn hình Menu, hoạt động theo nav-menu.js của WordPress:
  // mọi thay đổi chỉ nằm trên trang cho tới khi nhấn "Lưu menu".
  const INDENT = 30;
  const MAX_DEPTH = 11;
  document.addEventListener('DOMContentLoaded', function () {
    const frame = document.getElementById('nav-menus-frame');
    if (!frame) return;
    const list = document.getElementById('menu-to-edit');
    const form = document.getElementById('update-nav-menu');
    initScreenOptions();
    initSources();
    if (!list) return; // Đang ở màn hình tạo menu mới

    let dirty = false;
    let newId = 0;

    /* ------------------------------------------------ Cây menu */

    const items = () => Array.from(list.querySelectorAll(':scope > .menu-item'));
    const depthOf = li => parseInt(li.dataset.depth, 10) || 0;
    const field = (li, name) => li.querySelector(`[data-field="${name}"]`);
    const titleOf = li => field(li, 'title').value.trim() || li.querySelector('.menu-item-original a').textContent || '(không có tiêu đề)';
    function setDepth(li, depth) {
      li.classList.remove(`menu-item-depth-${depthOf(li)}`);
      li.dataset.depth = depth;
      li.classList.add(`menu-item-depth-${depth}`);
    }

    // Mục và toàn bộ mục con cháu của nó
    function branch(li) {
      const result = [li];
      for (let next = li.nextElementSibling; next && depthOf(next) > depthOf(li); next = next.nextElementSibling) {
        result.push(next);
      }
      return result;
    }
    function parentOf(li) {
      for (let prev = li.previousElementSibling; prev; prev = prev.previousElementSibling) {
        if (depthOf(prev) < depthOf(li)) return prev;
      }
      return null;
    }
    const siblings = li => items().filter(other => depthOf(other) === depthOf(li) && parentOf(other) === parentOf(li));

    // Chuyển cả nhánh tới trước refNode (null = cuối danh sách) với độ sâu mới
    function moveBranch(li, refNode, depth) {
      const nodes = branch(li);
      const diff = depth - depthOf(li);
      if (nodes.some(node => depthOf(node) + diff > MAX_DEPTH)) return;
      nodes.forEach(node => {
        setDepth(node, depthOf(node) + diff);
        list.insertBefore(node, refNode);
      });
      changed();
    }
    function removeItem(li) {
      // Giống WordPress: mục con được đẩy lên một cấp chứ không bị xóa theo
      branch(li).slice(1).forEach(child => setDepth(child, depthOf(child) - 1));
      li.remove();
      changed();
    }
    function changed() {
      dirty = true;
      refresh();
    }

    // Cập nhật mọi thứ phụ thuộc vào vị trí của các mục
    function refresh() {
      const all = items();
      form.classList.toggle('is-empty', all.length === 0);
      all.forEach(li => {
        li.querySelector('.is-submenu').hidden = depthOf(li) === 0;
        if (li.classList.contains('is-open')) refreshControls(li);
      });
      refreshBulk();
    }

    // Ô chọn mục cha, thứ tự và các nút di chuyển (chỉ tính khi mục đang mở)
    function refreshControls(li) {
      const own = branch(li);
      const parent = parentOf(li);
      const group = siblings(li);
      const index = group.indexOf(li);
      const parentSelect = li.querySelector('[data-control="parent"]');
      parentSelect.replaceChildren(new Option('Không có mục cha', '', false, !parent));
      items().filter(other => !own.includes(other)).forEach(other => {
        parentSelect.add(new Option('— '.repeat(depthOf(other)) + titleOf(other), other.dataset.id, false, other === parent));
      });
      const orderSelect = li.querySelector('[data-control="order"]');
      orderSelect.replaceChildren(...group.map((_, i) => new Option(`${i + 1} trên ${group.length}`, i, false, i === index)));
      const button = name => li.querySelector(`[data-move="${name}"]`);
      const toggle = (name, visible, label) => {
        button(name).hidden = !visible;
        if (visible && label) button(name).textContent = label;
      };
      toggle('up', index > 0);
      toggle('down', index < group.length - 1);
      toggle('top', all0() !== li);
      toggle('in', index > 0, index > 0 ? `Đặt dưới ${titleOf(group[index - 1])}` : '');
      toggle('out', !!parent, parent ? `Đưa ra khỏi ${titleOf(parent)}` : '');
      li.querySelector('.menu-item-move').hidden = items().length < 2;
    }
    const all0 = () => list.querySelector(':scope > .menu-item');
    const afterBranch = li => branch(li).pop().nextElementSibling;
    const moves = {
      up: li => moveBranch(li, siblings(li)[siblings(li).indexOf(li) - 1], depthOf(li)),
      down: li => moveBranch(li, afterBranch(siblings(li)[siblings(li).indexOf(li) + 1]), depthOf(li)),
      top: li => moveBranch(li, all0(), 0),
      in: li => moveBranch(li, afterBranch(li), depthOf(li) + 1),
      out: li => moveBranch(li, afterBranch(parentOf(li)), depthOf(li) - 1)
    };

    /* ------------------------------------------------ Mở / sửa / xóa mục */

    const snapshots = new WeakMap();
    const readFields = li => ({
      url: field(li, 'url').value.trim(),
      title: field(li, 'title').value.trim(),
      target: field(li, 'target').checked ? '_blank' : '',
      class: field(li, 'class').value.trim(),
      attr_title: field(li, 'attr_title').value.trim(),
      rel: field(li, 'rel').value.trim(),
      description: field(li, 'description').value.trim()
    });
    function toggleItem(li, open) {
      open = open ?? !li.classList.contains('is-open');
      li.classList.toggle('is-open', open);
      li.querySelector('.menu-item-toggle').setAttribute('aria-expanded', open);
      if (open) {
        snapshots.set(li, readFields(li));
        refreshControls(li);
      }
    }
    const updateTitle = li => {
      li.querySelector('.menu-item-title-text').textContent = titleOf(li);
    };
    list.addEventListener('click', function (e) {
      const li = e.target.closest('.menu-item');
      if (!li) return;
      if (e.target.closest('.menu-item-toggle')) {
        toggleItem(li);
      } else if (e.target.closest('.menu-item-delete')) {
        removeItem(li);
      } else if (e.target.closest('.menu-item-cancel')) {
        // Hủy: trả các ô về giá trị lúc mở rồi đóng lại
        const old = snapshots.get(li);
        Object.entries(old).forEach(([name, value]) => {
          if (name === 'target') field(li, name).checked = value === '_blank';else field(li, name).value = value;
        });
        updateTitle(li);
        toggleItem(li, false);
      } else if (e.target.closest('[data-move]')) {
        const button = e.target.closest('[data-move]');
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
      const li = e.target.closest('.menu-item');
      if (e.target.dataset.field) dirty = true;
      if (e.target.dataset.field === 'title') updateTitle(li);
    });
    list.addEventListener('change', function (e) {
      const li = e.target.closest('.menu-item');
      if (e.target.classList.contains('menu-item-checkbox')) {
        refreshBulk();
      } else if (e.target.dataset.control === 'parent') {
        const parent = items().find(other => other.dataset.id === e.target.value);
        parent ? moveBranch(li, afterBranch(parent), depthOf(parent) + 1) : moveBranch(li, null, 0);
        refreshControls(li);
      } else if (e.target.dataset.control === 'order') {
        const group = siblings(li);
        const from = group.indexOf(li);
        const to = parseInt(e.target.value, 10);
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

    const bulkToggles = form.querySelectorAll('.menu-bulk__toggle');
    const bulkButtons = form.querySelectorAll('.menu-bulk__remove');
    const bulkPending = form.querySelector('.menu-bulk__pending');
    const checkedItems = () => items().filter(li => li.querySelector('.menu-item-checkbox').checked);
    function refreshBulk() {
      const on = form.classList.contains('is-bulk');
      const chosen = on ? checkedItems() : [];
      bulkButtons.forEach(button => {
        button.disabled = chosen.length === 0;
      });
      bulkPending.hidden = chosen.length === 0;
      bulkPending.querySelector('em').textContent = chosen.map(titleOf).join(', ');
    }
    bulkToggles.forEach(toggle => toggle.addEventListener('change', function () {
      bulkToggles.forEach(other => {
        other.checked = toggle.checked;
      });
      form.classList.toggle('is-bulk', toggle.checked);
      if (!toggle.checked) items().forEach(li => {
        li.querySelector('.menu-item-checkbox').checked = false;
      });
      refreshBulk();
    }));
    bulkButtons.forEach(button => button.addEventListener('click', function () {
      checkedItems().forEach(removeItem);
    }));

    /* ------------------------------------------------ Thêm mục */

    frame.addEventListener('menu:add', function (e) {
      const template = document.getElementById('menu-item-template').innerHTML;
      e.detail.forEach(data => {
        const holder = document.createElement('template');
        holder.innerHTML = template.replaceAll('__ID__', `new_${++newId}`).trim();
        const li = holder.content.firstElementChild;
        li.dataset.type = data.type;
        li.dataset.objectId = data.object_id || '';
        li.classList.add('is-pending');
        li.querySelector('.menu-item-type').textContent = data.type_label;
        field(li, 'title').value = data.title;
        field(li, 'url').value = data.url;
        const original = li.querySelector('.menu-item-original a');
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
      let drag = null;
      let hold = null;
      list.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 || !e.isPrimary || drag) return;
        if (!e.target.closest('.menu-item-bar') || e.target.closest('button, input')) return;
        const li = e.target.closest('.menu-item');
        drag = {
          li,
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
          const moved = Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 5;
          if (!moved) return;
          if (drag.touch) return cancelHold();
          begin();
        }
        update();
      });
      document.addEventListener('pointerup', () => finish(true));
      document.addEventListener('pointercancel', () => finish(false));
      document.addEventListener('keydown', e => {
        if (e.key === 'Escape') finish(false);
      });
      list.addEventListener('touchmove', e => {
        if (drag && drag.active) e.preventDefault();
      }, {
        passive: false
      });
      function cancelHold() {
        clearTimeout(hold);
        drag = null;
      }
      function begin() {
        const nodes = branch(drag.li);
        const rect = drag.li.getBoundingClientRect();
        const listRect = list.getBoundingClientRect();
        drag.active = true;
        drag.nodes = nodes;
        drag.depth = drag.originDepth = depthOf(drag.li);
        drag.subDepth = Math.max(...nodes.map(depthOf)) - drag.originDepth;
        drag.origin = nodes[nodes.length - 1].nextElementSibling;
        drag.barHeight = drag.li.querySelector('.menu-item-bar').offsetHeight;
        const placeholder = document.createElement('li');
        placeholder.className = 'menu-item-placeholder';
        placeholder.style.height = nodes[nodes.length - 1].getBoundingClientRect().bottom - rect.top + 'px';
        list.insertBefore(placeholder, drag.li);
        const ghost = document.createElement('ul');
        ghost.className = 'menu-edit-list menu-item-dragging';
        ghost.style.cssText = `left:${listRect.left}px;top:${rect.top}px;width:${listRect.width}px`;
        ghost.append(...nodes);
        list.appendChild(ghost);
        drag.placeholder = placeholder;
        drag.ghost = ghost;
        document.body.classList.add('is-dragging-menu');
        update();
        autoScroll();
      }
      function update() {
        const {
          placeholder,
          ghost
        } = drag;
        const dx = drag.x - drag.startX;
        ghost.style.transform = `translate(${dx}px, ${drag.y - drag.startY}px)`;

        // Vị trí dọc: so tâm thanh đang kéo với tâm từng mục còn lại
        const center = drag.li.getBoundingClientRect().top + drag.barHeight / 2;
        const next = items().find(li => {
          const rect = li.getBoundingClientRect();
          return center < rect.top + rect.height / 2;
        }) || ghost;
        if (placeholder.nextElementSibling !== next) list.insertBefore(placeholder, next);

        // Độ sâu: theo khoảng kéo ngang, giới hạn bởi mục ngay trước và ngay sau
        const prev = placeholder.previousElementSibling;
        const max = prev ? Math.min(depthOf(prev) + 1, MAX_DEPTH - drag.subDepth) : 0;
        const min = next !== ghost ? depthOf(next) : 0;
        drag.depth = Math.max(min, Math.min(max, Math.round((drag.originDepth * INDENT + dx) / INDENT)));
        placeholder.style.marginLeft = drag.depth * INDENT + 'px';
      }
      function autoScroll() {
        if (!drag || !drag.active) return;
        const edge = 60;
        const speed = drag.y < edge ? drag.y - edge : Math.max(0, drag.y - (window.innerHeight - edge));
        if (speed) {
          window.scrollBy(0, speed / 4);
          update();
        }
        requestAnimationFrame(autoScroll);
      }
      function finish(commit) {
        clearTimeout(hold);
        if (!drag) return;
        const {
          active,
          nodes,
          placeholder,
          ghost,
          origin,
          originDepth,
          depth
        } = drag;
        drag = null;
        if (!active) return;
        nodes.forEach(node => list.insertBefore(node, commit ? placeholder : origin && origin !== ghost ? origin : ghost));
        placeholder.remove();
        ghost.remove();
        document.body.classList.remove('is-dragging-menu');
        if (commit) {
          nodes.forEach(node => setDepth(node, depthOf(node) + depth - originDepth));
          if (depth !== originDepth || nodes[nodes.length - 1].nextElementSibling !== origin) dirty = true;
        }
        refresh();
      }
    }

    /* ------------------------------------------------ Lưu / xóa menu */

    form.addEventListener('input', e => {
      if (e.target.name) dirty = true;
    });
    form.addEventListener('submit', function (e) {
      // Nút "Xóa menu" thuộc form khác nên không đi qua đây
      form.elements.menu_data.value = JSON.stringify(items().map(li => ({
        id: li.dataset.id,
        type: li.dataset.type,
        object_id: li.dataset.objectId,
        depth: depthOf(li),
        icon: li.querySelector('.menu-field-icon input[type="hidden"]').value,
        ...readFields(li)
      })));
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
      frame.querySelectorAll('.menu-source').forEach(source => {
        const type = source.dataset.source;
        const typeLabel = source.dataset.typeLabel;
        const add = entries => frame.dispatchEvent(new CustomEvent('menu:add', {
          detail: entries
        }));
        if (type === 'custom') {
          const url = document.getElementById('custom-menu-url');
          const title = document.getElementById('custom-menu-title');
          const submit = function () {
            url.classList.toggle('form-invalid', !url.value.trim());
            title.classList.toggle('form-invalid', !title.value.trim());
            if (!url.value.trim() || !title.value.trim()) return;
            add([{
              type,
              type_label: typeLabel,
              title: title.value.trim(),
              url: url.value.trim()
            }]);
            url.value = title.value = '';
          };
          source.querySelector('.menu-source__add').addEventListener('click', submit);
          [url, title].forEach(input => input.addEventListener('keydown', e => {
            if (e.key === 'Enter') submit();
          }));
          return;
        }
        const panel = name => source.querySelector(`[data-source-panel="${name}"]`);
        const activePanel = () => source.querySelector('.menu-source__panel:not([hidden])');
        const selectAll = source.querySelector('.menu-source__all');
        let allLoaded = false;
        source.querySelectorAll('[data-source-tab]').forEach(tab => tab.addEventListener('click', function () {
          source.querySelectorAll('[data-source-tab]').forEach(other => other.classList.toggle('active', other === tab));
          source.querySelectorAll('.menu-source__panel').forEach(p => {
            p.hidden = p.dataset.sourcePanel !== tab.dataset.sourceTab;
          });
          selectAll.checked = false;
          if (tab.dataset.sourceTab === 'all' && !allLoaded) {
            allLoaded = true;
            load('all', 1);
          }
          if (tab.dataset.sourceTab === 'search') panel('search').querySelector('input[type="search"]').focus();
        }));
        let request = 0;
        function load(tab, page, keyword) {
          const current = ++request;
          const ul = panel(tab).querySelector('.menu-source__list');
          ul.replaceChildren(message('Đang tải…'));
          const query = new URLSearchParams({
            type,
            tab,
            page,
            lang: frame.dataset.lang
          });
          if (keyword !== undefined) query.set('s', keyword);
          fetch(`${frame.dataset.itemsUrl}?${query}`, {
            headers: {
              Accept: 'application/json'
            },
            credentials: 'same-origin'
          }).then(response => {
            if (!response.ok) throw new Error(response.status);
            return response.json();
          }).then(data => {
            if (current !== request) return; // Đã có lượt tìm mới hơn
            ul.replaceChildren(...(data.items.length ? data.items.map(row) : [message('Không tìm thấy kết quả nào.')]));
            if (tab === 'all') pagination(data);
          }).catch(() => {
            if (current !== request) return;
            if (tab === 'all') allLoaded = false;
            ul.replaceChildren(message('Không tải được danh sách. Vui lòng thử lại.'));
          });
        }
        function message(text) {
          const li = document.createElement('li');
          li.className = 'menu-source__empty';
          li.textContent = text;
          return li;
        }
        function row(entry) {
          const li = document.createElement('li');
          const label = document.createElement('label');
          const input = document.createElement('input');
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
          const buttons = [];
          for (let i = 1; data.pages > 1 && i <= data.pages; i++) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = i;
            button.disabled = i === data.page;
            button.addEventListener('click', () => load('all', i));
            buttons.push(button);
          }
          panel('all').querySelector('.menu-source__pages').replaceChildren(...buttons);
        }
        let timer;
        const search = panel('search').querySelector('input[type="search"]');
        search.addEventListener('input', function () {
          clearTimeout(timer);
          timer = setTimeout(() => {
            const keyword = search.value.trim();
            if (keyword) return load('search', 1, keyword);
            request++;
            panel('search').querySelector('.menu-source__list').replaceChildren();
          }, 300);
        });
        selectAll.addEventListener('change', function () {
          activePanel().querySelectorAll('.menu-source__list input').forEach(input => {
            input.checked = selectAll.checked;
          });
        });
        source.querySelector('.menu-source__add').addEventListener('click', function () {
          const checked = Array.from(activePanel().querySelectorAll('.menu-source__list input:checked'));
          if (!checked.length) return;
          add(checked.map(input => ({
            type,
            type_label: typeLabel,
            object_id: input.value,
            title: input.dataset.title,
            url: input.dataset.url
          })));
          checked.forEach(input => {
            input.checked = false;
          });
          selectAll.checked = false;
        });
      });
    }

    /* ================================================ Tùy chọn hiển thị */

    function initScreenOptions() {
      const STORE = 'bm_menu_screen_options';
      const button = document.querySelector('.menu-screen-options__toggle');
      const options = document.getElementById('menu-screen-options');
      let saved = {};
      try {
        saved = JSON.parse(localStorage.getItem(STORE)) || {};
      } catch (e) {/* trình duyệt chặn localStorage */}
      button.addEventListener('click', function () {
        options.hidden = !options.hidden;
        button.setAttribute('aria-expanded', !options.hidden);
      });
      const nameOf = input => input.dataset.screenBox ? `box-${input.dataset.screenBox}` : `column-${input.dataset.screenColumn}`;
      function apply(input) {
        if (input.dataset.screenBox) {
          frame.querySelector(`[data-source="${input.dataset.screenBox}"]`).hidden = !input.checked;
        } else {
          // Dùng class trên khung để áp dụng cho cả mục được thêm sau
          frame.classList.toggle(`hide-column-${input.dataset.screenColumn}`, !input.checked);
        }
      }
      options.querySelectorAll('input').forEach(input => {
        input.checked = saved[nameOf(input)] ?? input.checked;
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
function modalTheme() {
  const themes = window.themeData || [];
  const modal = document.querySelector('.bm-single-theme');
  const themeItems = document.querySelectorAll('.bm-theme-item');
  const btnClose = document.querySelector('.bm-single-theme__close');
  const btnPrev = document.querySelector('.bm-single-theme__arrow--prev');
  const btnNext = document.querySelector('.bm-single-theme__arrow--next');

  // Các element trong modal
  const imgEl = document.querySelector('.theme-screenshots img');
  const nameEl = document.querySelector('.theme-name');
  const versionEl = document.querySelector('.theme-version');
  const authorEl = document.querySelector('.theme-author a');
  const descBox = document.querySelector('.theme-description');
  const currentLabel = document.querySelector('.current-label');
  const bottomBtn = document.querySelector('.bm-single-theme__bottom .bm-btn');
  if (!modal || !themeItems.length || !imgEl || !nameEl || !versionEl || !authorEl || !descBox || !currentLabel || !bottomBtn) {
    return;
  }
  let currentIndex = 0;

  // Hàm render theme vào modal
  function loadTheme(index) {
    const t = themes[index];
    imgEl.src = t.screenshot;
    nameEl.childNodes[0].nodeValue = t.name + " "; // giữ span version
    versionEl.textContent = "Phiên bản: " + t.version;
    authorEl.textContent = t.author;
    authorEl.href = t.author_uri || "#";

    // render description <p>
    descBox.innerHTML = "";
    t.description.forEach(p => {
      const el = document.createElement('p');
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
        const form = document.querySelector(`form input[value="${t.slug}"]`)?.closest("form");
        if (form) form.submit();
      };
    }

    // ⭐ Ẩn/hiện current-label
    currentLabel.style.display = t.is_active ? "inline-block" : "none";
  }

  // Click từng theme → mở modal
  themeItems.forEach(item => {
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

// Xem trước bảng màu ngay khi chọn (chỉ ở hồ sơ của chính mình)
document.addEventListener('change', e => {
  if (e.target.matches('.color-scheme-picker[data-preview] input[name="admin_color"]')) {
    document.documentElement.dataset.theme = e.target.value;
  }
});
var users = {
  password: function (btn, action) {
    const node = btn.parentNode;
    switch (action) {
      default:
        btn.style.display = "none"; // ẩn nút "Tạo mật khẩu"

        const password = generatePassword(12, "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+");
        const container = node.querySelector("#generated-password-field");
        if (container && !document.getElementById("password")) {
          container.innerHTML = `
						<div class="password-input-wrapper">
							<input type="text" name="user_pass" id="password" minlength="8" required class="bm-form-control check-pwd regular-text">
							<div id="pass-strength-result"></div>
						</div>
						<button name="hide-pw" type="button" id="hide-pw" class="bm-btn">
							<i class="fa-solid fa-eye-slash"></i>Ẩn đi
						</button>
						<button name="cancel-pw" type="button" id="cancel-pw" class="bm-btn">Hủy</button>
					`;
        }
        const pwdInput = document.getElementById("password");
        if (pwdInput) {
          pwdInput.value = password;
          checkPasswordStrength(); // kiểm tra ban đầu
          pwdInput.focus();
          pwdInput.addEventListener("input", checkPasswordStrength);
        }
        break;
      case "cancel":
        document.getElementById("hide-pw")?.remove();
        document.getElementById("password")?.remove();
        document.getElementById("pass-strength-result")?.remove();
        btn.remove();
        const generateBtn = document.getElementById("generate-pw");
        if (generateBtn) generateBtn.style.display = "inline-block";
        break;
      case "hide":
        const pw = document.getElementById("password");
        const icon = btn.querySelector("i");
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
  bulkActions: function (tag, action = false) {
    const form = tag.form;
    let name = tag.name;
    const selected = tag.value;
    if (!name.includes("2")) {
      name += "2";
    } else {
      name = name.replace("2", "");
    }
    const sel = document.getElementById(name);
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
  init: function () {
    document.addEventListener("click", function (e) {
      // closest: bấm trúng icon bên trong nút vẫn nhận
      const pwBtn = e.target.closest("#hide-pw, #cancel-pw, #generate-pw");
      if (pwBtn) {
        e.preventDefault();
        users.password(pwBtn, pwBtn.id.replace("-pw", ""));
        return;
      }
      if (e.target.matches(".btn-search")) {
        users.bulkActions(e.target, "search");
      }
      if (e.target.matches(".bulkactions input")) {
        const node = e.target.parentNode;
        const select = node.querySelector("select");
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