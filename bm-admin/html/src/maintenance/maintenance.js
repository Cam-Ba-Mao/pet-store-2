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
    if (el.hasAttribute('required') && !value) {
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

    return countError;
}

function validateForm(form) {
    let countError = 0;
    const inputs = form.querySelectorAll(
        '.bm-form-control, input[type="radio"][required], input[type="checkbox"][required]'
    );
    inputs.forEach(input => {
        countError = validateInput(input, countError);
    });

    if (countError > 0) {
        // focus vào field lỗi đầu tiên
        const firstError = form.querySelector('.bm-has-error input, .bm-has-error textarea, .bm-has-error select');
        if (firstError) firstError.focus();
        return false;
    }
    return true;
}

function handleSubmitForm() {
    document.addEventListener("click", function(e) {
        const btn = e.target.closest(".bm-submit");
        if (!btn) return;

        e.preventDefault();
        const form = btn.closest("form");

        if (validateForm(form)) {
            console.log("Form hợp lệ, tiến hành submit...");
            form.submit(); // hoặc AJAX
        } else {
            // Lấy tất cả group lỗi
            const errorGroups = form.querySelectorAll(".bm-has-error");

            errorGroups.forEach(group => {
                const inputs = group.querySelectorAll(".bm-form-control, input[type='radio'], input[type='checkbox']");

                inputs.forEach(input => {
                    if (input.type === "radio" || input.type === "checkbox") {
                        if (!input.dataset.changeBound) {
                            input.addEventListener("change", function () {
                                const group = input.closest('.bm-field');
                                if (group) {
                                    // lấy 1 input required trong group làm đại diện
                                    const representative = group.querySelector("input[required]") || group.querySelector("input");
                                    if (representative) {
                                        validateInput(representative);
                                    }
                                }
                            });
                            input.dataset.changeBound = "1";
                        }
                    }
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
        }
    });

    // // Check khi rời khỏi ô
    // document.addEventListener('blur', function(e) {
    //     const input = e.target.closest('.bm-form-control');
    //     if (input) {
    //         const form = input.closest('form');
    //         validateForm(form); // chỉ check lỗi, KHÔNG submit
    //     }
    // }, true); // cần thêm `true` để bắt blur ở capture phase
}

document.addEventListener('DOMContentLoaded', () => {
    handleSubmitForm();
});

(function () {
    const showPassword = () => {
        window.addEventListener("load", function () {
            const togglePassword = document.querySelector("#togglePasswordLogin");
            
            if (togglePassword) {
                togglePassword.addEventListener("click", function () {
                    const input = this.previousElementSibling;
                    const inputType = input.getAttribute("type");
                    
                    // Toggle input type
                    if (inputType === "password") {
                        input.setAttribute("type", "text");
                    } else {
                        input.setAttribute("type", "password");
                    }
                    
                    // Toggle icon classes
                    this.classList.toggle("show");
                    this.classList.toggle("hide");
                });
            } else {
                // console.log('Không tìm thấy phần tử togglePassword.');
            }
            
        });
    }

    const modalProtectedForm = () => {
        document.addEventListener('click', (e) => {
            if(e.target.closest('.bm-maintenance__cta')) {
                e.preventDefault();
                BMLib.modal('modalProtectedForm', {
                    show: true,
                    animation: 'zoom',
                    position: 'center',
                    backdrop: true,
                    keyboard: true,
                });
            }
        })
    }
    

    document.addEventListener("DOMContentLoaded", function() {
        showPassword();
        modalProtectedForm();
    })
})();