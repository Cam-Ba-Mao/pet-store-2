/*!
 * BM Form Validation v1.0.0
 * Copyright 2026 Bá Mão
 * Released under the MIT License.
 */
(function () {
    "use strict";

    function showError(group, errorMsg, text) {
        group.classList.add('bm-has-error');
        errorMsg.textContent = text;
        errorMsg.style.display = 'block';
    }

    function clearError(group, errorMsg) {
        group.classList.remove('bm-has-error');
        errorMsg.textContent = '';
        errorMsg.style.display = 'none';
    }

    /**
     * Kiểm tra hợp lệ cho một input hoặc select
     * @param {HTMLElement} el - input hoặc select cần kiểm tra
     * @param {number} countError - tổng lỗi trước đó
     * @returns {number} - tổng lỗi sau khi kiểm tra
     */
    function validateInput(el, countError = 0) {
        const group = el.closest('.bm-field');
        if (!group) return countError;

        const form = el.closest('form');
        const value = el.value.trim();
        const lang = form?.dataset?.lang || window.bmFormLang || document.documentElement.lang || 'vi';
        const type = el.type || el.tagName.toLowerCase();
        const dataType = el.dataset.type || type;

        let errorMsg = group.querySelector('.bm-invalid-message');
        if (!errorMsg) {
            errorMsg = document.createElement('div');
            errorMsg.className = 'bm-invalid-message';
            group.appendChild(errorMsg);
        }

        clearError(group, errorMsg);

        const messages = {
            required: lang === 'vi' ? 'Trường này là bắt buộc.' : 'This field is required.',
            email: lang === 'vi' ? 'Email không hợp lệ.' : 'Invalid email address.',
            tel: lang === 'vi' ? 'Số điện thoại không hợp lệ.' : 'Invalid phone number.',
            url: lang === 'vi' ? 'Đường dẫn URL không hợp lệ.' : 'Invalid URL address.',
            number: lang === 'vi' ? 'Vui lòng nhập số hợp lệ.' : 'Please enter a valid number.',
            number_min: lang === 'vi' ? `Giá trị nhỏ nhất là ${el.getAttribute('min')}.` : `Minimum value is ${el.getAttribute('min')}.`,
            number_max: lang === 'vi' ? `Giá trị lớn nhất là ${el.getAttribute('max')}.` : `Maximum value is ${el.getAttribute('max')}.`,
            maxlength: max => lang === 'vi' ? `Không được vượt quá ${max} ký tự.` : `Must not exceed ${max} characters.`,
            minlength: min => lang === 'vi' ? `Phải có ít nhất ${min} ký tự.` : `Must be at least ${min} characters.`
        };

        // 1. Kiểm tra Required chung
        if (el.hasAttribute('required') && !value && dataType !== 'signature') {
            showError(group, errorMsg, messages.required);
            return countError + 1;
        }

        // 2. Radio & Checkbox
        if ((type === 'radio' || type === 'checkbox') && el.hasAttribute('required')) {
            const name = el.name;
            const parentForm = el.closest('form');
            const groupInputs = parentForm ? parentForm.querySelectorAll(`[name="${name}"]`) : [];
            const checked = Array.from(groupInputs).some(input => input.checked);

            if (!checked) {
                showError(group, errorMsg, messages.required);
                return countError + 1;
            } else {
                clearError(group, errorMsg);
            }
        }

        // 3. Email
        if (type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                showError(group, errorMsg, messages.email);
                return countError + 1;
            }
        }

        // 4. Phone
        if (type === 'tel' && value) {
            if (el.hasAttribute('data-smart') && el._itiInstance) {
                if (!el._itiInstance.isValidNumber()) {
                    showError(group, errorMsg, messages.tel);
                    return countError + 1;
                }
            } else {
                const phoneRegex = /^0(2[0-9]{9}|[3|5|7|8|9][0-9]{8})$/;
                if (!phoneRegex.test(value)) {
                    showError(group, errorMsg, messages.tel);
                    return countError + 1;
                }
            }
        }

        // 5. Maxlength & Minlength
        if (el.hasAttribute('maxlength')) {
            const max = parseInt(el.getAttribute('maxlength'), 10);
            if (value.length > max) {
                showError(group, errorMsg, messages.maxlength(max));
                return countError + 1;
            }
        }

        if (el.hasAttribute('minlength')) {
            const min = parseInt(el.getAttribute('minlength'), 10);
            if (value && value.length < min) {
                showError(group, errorMsg, messages.minlength(min));
                return countError + 1;
            }
        }

        // 6. Url
        if (type === 'url' && value) {
            const urlRegex = /^(https?:\/\/)?([\w\d\.-]+)\.([a-z\.]{2,6})([\/\w \.-]*)*\/?$/;
            if (!urlRegex.test(value)) {
                showError(group, errorMsg, messages.url);
                return countError + 1;
            }
        }

        // 7. Number
        if (type === 'number' && value) {
            const num = Number(value);
            if (isNaN(num)) {
                showError(group, errorMsg, messages.number);
                return countError + 1;
            }
            if (el.hasAttribute('min') && num < Number(el.getAttribute('min'))) {
                showError(group, errorMsg, messages.number_min);
                return countError + 1;
            }
            if (el.hasAttribute('max') && num > Number(el.getAttribute('max'))) {
                showError(group, errorMsg, messages.number_max);
                return countError + 1;
            }
        }

        // 8. Signature
        if (dataType === 'signature' && el.hasAttribute('required') && !value) {
            showError(group, errorMsg, messages.required);
            return countError + 1;
        }

        return countError;
    }

    /**
     * Validate toàn bộ Form
     * @param {HTMLFormElement} form 
     * @returns {boolean}
     */
    function validateForm(form) {
        let countError = 0;
        const inputs = form.querySelectorAll(
            '.bm-form-control, \
            input[type="radio"][required], \
            input[type="checkbox"][required], \
            input[data-type="signature"]'
        );

        inputs.forEach(input => {
            countError = validateInput(input, countError);
        });
        
        if (countError > 0) {
            const errorGroups = form.querySelectorAll(".bm-has-error");

            errorGroups.forEach(group => {
                const groupInputs = group.querySelectorAll(
                    ".bm-form-control, input[type='radio'], input[type='checkbox']"
                );

                groupInputs.forEach(input => {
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
                    } else {
                        if (!input.dataset.blurBound) {
                            input.addEventListener("blur", function () {
                                validateInput(input);
                            });

                            if (input.hasAttribute('data-smart')) {
                                input.addEventListener("countrychange", function () {
                                    validateInput(input);
                                });
                            }

                            input.dataset.blurBound = "1";
                        }
                    }
                });
            });

            const firstError = form.querySelector(
                '.bm-has-error input, .bm-has-error textarea, .bm-has-error select'
            );
            if (firstError) firstError.focus();
            return false;
        }

        return true;
    }

    // Export hàm validate toàn cục
    window.validateInput = validateInput;
    window.validateForm = validateForm;
})();