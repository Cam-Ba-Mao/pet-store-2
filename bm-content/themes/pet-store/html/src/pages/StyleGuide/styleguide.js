(function () {
    function sliderDemo() {
        let swiperSlider = document.querySelector('.bm-demo-slider');

        if (!swiperSlider) return; 

        const sliderDemo = new Swiper(swiperSlider, {
            spaceBetween: 16,
            centeredSlides: true,
            slidesPerView: 1,
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
        });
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

    function handleSubmitForm() {
        document.addEventListener("click", function(e) {
            const btn = e.target.closest(".bm-submit");
            if (!btn) return;

            e.preventDefault();
            const form = btn.closest("form");

            if (validateForm(form)) {
                console.log("Form hợp lệ, tiến hành submit...");
                form.submit(); // hoặc AJAX
            } 
        });
    }

    function initDatepicker(selector = '.hasDatepicker') {
        const lang = document.documentElement.lang || 'vi';

        const i18n_vi = {
            previousMonth: 'Tháng trước',
            nextMonth: 'Tháng sau',
            months: [
                'Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4',
                'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8',
                'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'
            ],
            weekdays: [
                'Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư',
                'Thứ năm', 'Thứ sáu', 'Thứ bảy'
            ],
            weekdaysShort: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
        };

        const i18n_en = {
            previousMonth: 'Previous Month',
            nextMonth: 'Next Month',
            months: [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ],
            weekdays: [
                'Sunday', 'Monday', 'Tuesday', 'Wednesday',
                'Thursday', 'Friday', 'Saturday'
            ],
            weekdaysShort: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
        };

        const i18n = lang.startsWith('vi') ? i18n_vi : i18n_en;

        function formatDateLocal(date) {
            const day = ('0' + date.getDate()).slice(-2);
            const month = ('0' + (date.getMonth() + 1)).slice(-2);
            const year = date.getFullYear();
            return `${day}/${month}/${year}`;
        }

        function parseDateLocal(dateString) {
            const parts = dateString.split('/');
            const day = parseInt(parts[0], 10);
            const month = parseInt(parts[1], 10) - 1; // tháng bắt đầu từ 0
            const year = parseInt(parts[2], 10);
            return new Date(year, month, day);
        }

        document.querySelectorAll(selector).forEach(function (input) {
            new Pikaday({
                field: input,
                format: 'DD/MM/YYYY', // chỉ dùng để hiển thị picker, ko ảnh hưởng input
                toString: formatDateLocal,
                parse: parseDateLocal,
                i18n: i18n,
                firstDay: 1 // bắt đầu từ thứ hai
            });
        });
    }

    function handleModalExample() {
        document.querySelector('#btnShowModalFade').addEventListener("click", function() {
            BMLib.modal('modalTest', {
                show: true,
                animation: 'fade',     // 'fade', 'zoom' | 'bounce' | 'flip'
                position: 'center',    // 'top' | 'center' | 'bottom'
                backdrop: true,        // mặc định true để cấm click nền
                keyboard: true,        // ESC để đóng
                autoClose: null,       // ví dụ 3000 để tự đóng sau 3s
                onClose: () => console.log('Modal đã đóng')
            });
        })
        document.querySelector('#btnShowModalZoom').addEventListener("click", function() {
            BMLib.modal('modalTest', {
                show: true,
                animation: 'zoom',     // 'fade', 'zoom' | 'bounce' | 'flip'
                position: 'center',    // 'top' | 'center' | 'bottom'
                backdrop: true,        // mặc định true để cấm click nền
                keyboard: true,        // ESC để đóng
                autoClose: null,       // ví dụ 3000 để tự đóng sau 3s
                onClose: () => console.log('Modal đã đóng')
            });
        })
        document.querySelector('#btnShowModalFlip').addEventListener("click", function() {
            BMLib.modal('modalTest', {
                show: true,
                animation: 'flip',     // 'fade', 'zoom' | 'bounce' | 'flip'
                position: 'center',    // 'top' | 'center' | 'bottom'
                backdrop: true,        // mặc định true để cấm click nền
                keyboard: true,        // ESC để đóng
                autoClose: null,       // ví dụ 3000 để tự đóng sau 3s
                onClose: () => console.log('Modal đã đóng')
            });
        })

        document.querySelector('#btnShowModalBounce').addEventListener("click", function() {
            BMLib.modal('modalTest', {
                show: true,
                animation: 'bounce',     // 'fade', 'zoom' | 'bounce' | 'flip'
                position: 'center',    // 'top' | 'center' | 'bottom'
                backdrop: true,        // mặc định true để cấm click nền
                keyboard: true,        // ESC để đóng
                autoClose: null,       // ví dụ 3000 để tự đóng sau 3s
                onClose: () => console.log('Modal đã đóng')
            });
        })
    }

    document.addEventListener('DOMContentLoaded', () => {
        sliderDemo();
        handleSubmitForm();
        initDatepicker();
        handleModalExample();
    });
})();