/* ==========================================================================
## Function Helper
========================================================================== */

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
    const lang = document.documentElement.lang || 'en';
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
    },
    showCuteAlert: function() {
        alert("🛑 Xin lỗi! Nội dung được bảo vệ bản quyền bởi PetStore. Vui lòng liên hệ bộ phận Marketing (096.181.4411) để được hỗ trợ. Cảm ơn bạn! 💖");
    },
    protect: function() {
        // Vô hiệu hóa chuột phải
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            BMCore.showCuteAlert();
        });

        // Vô hiệu hóa tổ hợp phím Ctrl + C, Ctrl + X, Ctrl + U, Ctrl + S, Ctrl + A
        document.addEventListener('keydown', function(e) {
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

document.addEventListener('DOMContentLoaded', () => {

});