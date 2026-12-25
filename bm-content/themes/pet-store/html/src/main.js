/**
 * Lớp mờ phía sau popup giỏ hàng
 */
function openPopupOverlay(speed = 300) {
    if (document.querySelector('.bm-popup-overlay')) return;

    const overlay = document.createElement('div');
    overlay.className = 'bm-popup-overlay';
    overlay.style.opacity = '0';
    overlay.style.transition = `opacity ${speed}ms ease`;
    document.body.appendChild(overlay);
    BMLib.lockBody();
    setTimeout(() => overlay.style.opacity = '0.5', 10);
}

function closePopupOverlay(speed = 300) {
    const overlay = document.querySelector('.bm-popup-overlay');
    if (!overlay) return;

    overlay.style.opacity = '0';
    setTimeout(() => {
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
function validateInput(el, countError = 0) {
    const group = el.closest('.bm-field');
    if (!group) return countError;

    const value = el.value.trim();
    const lang = (document.documentElement.lang || 'vi').slice(0, 2);
    const type = el.type || el.tagName.toLowerCase();
    const dataType = el.dataset.type || type;

    const labelEl = group.querySelector('.bm-field-label:not(.bm-field-label-inline)');
    let labelText = '';
    if (labelEl) {
        const label = labelEl.cloneNode(true);
        // loại bỏ dấu * nếu có
        label.querySelectorAll('.bm-required-label').forEach(el => el.remove());
        labelText = label.textContent.trim() + ' ';
    }

    let errorMsg = group.querySelector('.invalid-message');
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
    const messages = {
        required: lang === 'vi' ? 'là bắt buộc.' : 'is required.',
        email: lang === 'vi' ? 'Email không hợp lệ.' : 'Invalid email address.',
        tel: lang === 'vi' ? 'Số điện thoại không hợp lệ.' : 'Invalid phone number.',
        maxlength: max => lang === 'vi' ? `Không được vượt quá ${max} ký tự.` : `Must not exceed ${max} characters.`
    };

    // Bắt đầu kiểm tra
    if (el.hasAttribute('required') && !value && dataType !== 'signature') {
        group.classList.add('bm-has-error');
        errorMsg.textContent = labelText + messages.required;
        errorMsg.style.display = 'block';
        return countError + 1;
    }

    if ((type === 'radio' || type === 'checkbox') && el.hasAttribute('required')) {
        const name = el.name;
        const form = el.closest('form');
        const groupInputs = form.querySelectorAll(`[name="${name}"]`);
        const checked = Array.from(groupInputs).some(input => input.checked);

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
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            group.classList.add('bm-has-error');
            errorMsg.textContent = messages.email;
            errorMsg.style.display = 'block';
            return countError + 1;
        }
    }

    if (type === 'tel' && value) {
        const phoneRegex = /^[0-9]{8,15}$/;
        if (!phoneRegex.test(value)) {
            group.classList.add('bm-has-error');
            errorMsg.textContent = messages.tel;
            errorMsg.style.display = 'block';
            return countError + 1;
        }
    }

    if (el.hasAttribute('maxlength')) {
        const max = parseInt(el.getAttribute('maxlength'));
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
    let countError = 0;
    const inputs = form.querySelectorAll(
        '.bm-form-control, \
        input[type="radio"][required], \
        input[type="checkbox"][required], \
        input[data-type="signature"]'
    );

    // 1. Validate toàn bộ form
    inputs.forEach(input => {
        countError = validateInput(input, countError);
    });
    
    // 2. Nếu có lỗi → bind event để validate lại khi user sửa
    if (countError > 0) {

        // Lấy tất cả group đang lỗi
        const errorGroups = form.querySelectorAll(".bm-has-error");

        errorGroups.forEach(group => {
            const groupInputs = group.querySelectorAll(
                ".bm-form-control, input[type='radio'], input[type='checkbox']"
            );

            groupInputs.forEach(input => {
                // RADIO / CHECKBOX → change
                if (input.type === "radio" || input.type === "checkbox") {

                    if (!input.dataset.changeBound) {
                        input.addEventListener("change", function () {

                            const name = input.name;
                            if (!name) return;

                            const representative = form.querySelector(
                                `input[name="${name}"][required]`
                            ) || form.querySelector(`input[name="${name}"]`);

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
        const firstError = form.querySelector(
            '.bm-has-error input, .bm-has-error textarea, .bm-has-error select'
        );
        if (firstError) firstError.focus();
        return false;
    }

    return true;
}

var BMCore = {
    getCsrfToken: function() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    },
    refreshCsrfToken: async function() {
        try {
            const res = await fetch('/refresh-csrf');
            const data = await res.json();
            document.querySelector('meta[name="csrf-token"]').setAttribute('content', data.token);
        } catch (e) {
            console.error('Không thể làm mới CSRF token:', e);
            alert('Phiên làm việc đã hết. Vui lòng tải lại trang.');
            location.reload();
        }
    },
    ajax: async function(url, data) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': BMCore.getCsrfToken() },
            body: data
        });

        // Nếu lỗi CSRF → tự làm mới và thử lại 1 lần
        if (res.status === 419) {
            console.warn('CSRF hết hạn, làm mới token...');
            await BMCore.refreshCsrfToken(); // Cập nhật token mới vào thẻ meta

            const newToken = BMCore.getCsrfToken();
            return await fetch(url, {
                method: 'POST',
                headers: newToken ? { 'X-CSRF-TOKEN': newToken } : {},
                body: data
            });
        }

        return res;
    }
};

/**
 * --mh là chiều cao thanh đầu trang (kể cả thanh quản trị), dùng cho các khối dính theo màn hình
 */
function getRootVars() {
    const header = document.querySelector('.bm-header');
    if (header) {
        const bar = document.querySelector('.bm-adminbar');
        const height = header.offsetHeight + (bar ? bar.offsetHeight : 0);
        document.documentElement.style.setProperty('--mh', height + 'px');
    }
}

document.addEventListener('DOMContentLoaded', getRootVars);
window.addEventListener('resize', getRootVars);

/**
 * Ô chọn ngày (dd/mm/yyyy), trang nào dùng thì nạp thêm pikaday
 */
function initDatepicker(selector = '.hasDatepicker') {
    if (typeof Pikaday === 'undefined') return;

    const lang = document.documentElement.lang || 'vi';
    const names = (count, options, date) => Array.from({ length: count }, (_, i) => date(i).toLocaleDateString(lang, options));
    const month = i => new Date(2024, i, 1);
    const day = i => new Date(2024, 0, 7 + i);
    const isVi = lang.startsWith('vi');
    const year = new Date().getFullYear();

    document.querySelectorAll(selector).forEach(input => new Pikaday({
        field: input,
        firstDay: 1,
        yearRange: [year - 100, year],
        maxDate: new Date(),
        toString: date => [date.getDate(), date.getMonth() + 1].map(n => String(n).padStart(2, '0')).concat(date.getFullYear()).join('/'),
        parse: text => {
            const [d, m, y] = text.split('/').map(Number);
            return d && m && y ? new Date(y, m - 1, d) : null;
        },
        i18n: {
            previousMonth: isVi ? 'Tháng trước' : 'Previous month',
            nextMonth: isVi ? 'Tháng sau' : 'Next month',
            months: names(12, { month: 'long' }, month),
            weekdays: names(7, { weekday: 'long' }, day),
            weekdaysShort: names(7, { weekday: isVi ? 'narrow' : 'short' }, day)
        }
    }));
}
