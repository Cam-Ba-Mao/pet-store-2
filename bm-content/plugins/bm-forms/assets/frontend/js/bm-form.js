/*!
 * BM Form Controller v1.0.0
 * Copyright 2026 Bá Mão
 * Released under the MIT License.
 */
(function () {
    "use strict";

    /**
     * Hiển thị thông báo phản hồi của form
     */
    function showFormMessage(form, type, message) {
        const formId = form.querySelector('input[name="form_id"]')?.value;
        let msgBox = (formId ? form.parentNode.querySelector(`#bm-form-message-${formId}`) : null) || 
                     form.querySelector('.bm-form-response-message');
        
        if (!msgBox) {
            msgBox = document.createElement('div');
            msgBox.className = 'bm-form-response-message';
            form.parentNode.insertBefore(msgBox, form);
        }

        msgBox.className = `bm-admin-notice notice-${type === 'success' ? 'success' : 'error'}`;
        msgBox.innerHTML = `<div class="bm-admin-notice__content">${message}</div>`;
        msgBox.style.display = 'block';

        msgBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    /**
     * Lắng nghe sự kiện click Submit
     */
    function handleSubmitForm() {
        document.addEventListener("click", function (e) {
            const btn = e.target.closest(".bm-submit");
            if (!btn) return;

            e.preventDefault();
            const form = btn.closest(".bm-frontend-form");
            if (!form) return;

            // Kiểm tra hàm validate toàn cục
            if (typeof window.validateForm === "function" && !window.validateForm(form)) {
                return;
            }

            // Xử lý các file đính kèm với Dropzone
            if (window.BM_DROPZONES && window.BM_DROPZONES.length) {
                let hasFileToUpload = false;

                window.BM_DROPZONES.forEach(dz => {
                    if (dz.getQueuedFiles().length > 0) {
                        hasFileToUpload = true;
                        dz.processQueue();
                    }
                });

                if (hasFileToUpload) return;
            }

            submitFormAjax(form, btn);
        });
    }

    /**
     * Gửi dữ liệu form qua AJAX Fetch API
     */
    function submitFormAjax(form, btn) {
        btn.disabled = true;
        btn.classList.add('bm-loading');

        const formData = new FormData(form);

        fetch('/bm-ajax', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(async response => {
            const data = await response.json();
            if (!response.ok) {
                throw data;
            }
            return data;
        })
        .then(data => {
            if (data.status === 'success') {
                showFormMessage(form, 'success', data.message || 'Gửi thành công!');
                form.reset();

                // Clear canvas chữ ký
                form.querySelectorAll('.bm-signature canvas').forEach(canvas => {
                    const ctx = canvas.getContext('2d');
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                });

                form.style.display = 'none';
            } else {
                showFormMessage(form, 'error', data.message || 'Đã có lỗi xảy ra.');
            }
        })
        .catch(error => {
            console.error('Submit Error:', error);
            if (error.status === 'validation_error' && error.errors) {
                let firstMsg = Object.values(error.errors)[0]?.[0] || 'Dữ liệu không hợp lệ.';
                showFormMessage(form, 'error', firstMsg);
            } else {
                showFormMessage(form, 'error', error.message || 'Có lỗi hệ thống xảy ra. Vui lòng thử lại.');
            }
        })
        .finally(() => {
            btn.disabled = false;
            btn.classList.remove('bm-loading');
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        handleSubmitForm();
    });
})();