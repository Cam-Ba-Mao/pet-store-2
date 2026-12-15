/* ==========================================================================
## Function Helper
========================================================================== */
const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;

// Đổi tên để không trùng với window.scrollY
let lastScrollPosition = 0; 

function lockBody() {
    // Lấy vị trí cuộn chính xác từ documentElement như bạn đã tìm ra trước đó
    lastScrollPosition = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
    
    document.body.style.cssText = `
        position: fixed;
        top: -${lastScrollPosition}px;
        left: 0;
        width: 100%;
        padding-right: ${scrollbarWidth}px;
        overflow: hidden;
    `;
}

function unlockBody() {
    document.body.style.cssText = '';
    // Cuộn về đúng vị trí đã lưu
    window.scrollTo(0, lastScrollPosition);
}

function openPopupOverlay(speed = 300) {
    // 1. Kiểm tra nếu overlay đã tồn tại thì thoát
    if (document.querySelector('.bm-popup-overlay')) return;

    // 2. Tạo phần tử overlay
    const overlay = document.createElement('div');
    overlay.className = 'bm-popup-overlay';
    
    // Thiết lập style ban đầu để thực hiện hiệu ứng fadeIn
    overlay.style.opacity = '0';
    overlay.style.display = 'block';
    overlay.style.transition = `opacity ${speed}ms ease`;

    // 3. Thêm vào body
    document.body.appendChild(overlay);

    // 4. Khóa cuộn và bù trừ padding để tránh giật màn hình
    lockBody();
    document.body.style.paddingRight = `${scrollbarWidth}px`;

    // 5. Kích hoạt hiệu ứng fadeIn (dùng setTimeout để trình duyệt kịp render)
    setTimeout(() => {
        overlay.style.opacity = '.8';
    }, 10);
}

function closePopupOverlay(speed = 300) {
    const overlay = document.querySelector('.bm-popup-overlay');
    if (!overlay) return;

    // 1. Thực hiện hiệu ứng fadeOut
    overlay.style.opacity = '0';

    // 2. Chờ hiệu ứng kết thúc rồi mới xóa element và mở khóa scroll
    setTimeout(() => {
        if (overlay.parentNode) {
            overlay.parentNode.removeChild(overlay);
        }
        unlockBody();
        document.body.style.paddingRight = '';
    }, speed);
}

function handleScrollBar(selector) {
    const elements = document.querySelectorAll(selector);
    
    elements.forEach(item => {
        new SimpleBar(item, {
            autoHide: false,        // Không tự động ẩn
            forceVisible: 'y',      // Luôn hiện thanh cuộn dọc
        });
    });
}

function getRootVars() {
    const root = document.documentElement;
    const header = document.querySelector('header.bm-header');

    // Ghi trước (safe)
    root.style.setProperty("--vh", window.innerHeight / 100 + "px");

    // Đợi sang frame tiếp theo mới đọc layout
    requestAnimationFrame(() => {
        const headerHeight = header.getBoundingClientRect().height; // không ép reflow
        root.style.setProperty('--mh', headerHeight + 'px');
    });
}

function intAOS() {
    AOS.init({
        disable: false, 
        startEvent: 'DOMContentLoaded', 
        initClassName: 'aos-init',
        animatedClassName: 'aos-animate',
        useClassNames: false, 
        disableMutationObserver: false, 
        debounceDelay: 50, 
        throttleDelay: 99, 

        offset: 0,
        delay: 300, 
        duration: 400, 
        easing: 'ease',
        once: false, 
        mirror: true, 
        anchorPlacement: 'top-bottom', 
    });
}

let loco;   // LocomotiveScroll instance
function initLocomotive() {
    loco = new LocomotiveScroll({
        lenisOptions: {
            wrapper: window,
            content: document.documentElement,
            lerp: 0.1,
            duration: 1.2,
            orientation: "vertical",
            gestureOrientation: "vertical",
            smoothWheel: true,
            smoothTouch: false,
            wheelMultiplier: 1,
            touchMultiplier: 2,
            normalizeWheel: true,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        }
    });

    // Lắng nghe sự kiện wheel trên toàn bộ cửa sổ
    window.addEventListener('wheel', (e) => {
        // Tìm phần tử gần nhất tính từ mục tiêu bị scroll có thuộc tính overflow
        const path = e.composedPath();
        const scrollableElement = path.find(el => {
            if (el === window || el === document) return false;
            const style = window.getComputedStyle(el);
            return (
                (style.overflowY === 'auto' || style.overflowY === 'scroll') &&
                el.scrollHeight > el.clientHeight
            );
        });

        // Nếu tìm thấy phần tử đang có thanh cuộn dọc
        if (scrollableElement) {
            const { scrollTop, scrollHeight, clientHeight } = scrollableElement;
            const delta = e.deltaY;

            // Kiểm tra xem đã chạm đỉnh hoặc đáy chưa
            const isAtTop = scrollTop <= 0 && delta < 0;
            const isAtBottom = scrollTop + clientHeight >= scrollHeight && delta > 0;

            if (!isAtTop && !isAtBottom) {
                // Nếu vẫn đang cuộn bên trong, chặn không cho nổi bọt lên Lenis
                e.stopPropagation();
            }
        }
    }, { capture: true, passive: false }); 
    // Dùng capture: true để chặn sự kiện sớm hơn Lenis
}

function initDatepicker(selector = '.hasDatepicker') {
    const lang = document.documentElement.lang || 'vi'; // ví dụ: 'vi' hoặc 'en'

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

function handleNotice() {
    document.addEventListener('click', function (e) {
        // --- 1. Xử lý click nút đóng thông báo ---
		if (e.target.matches('button.notice-dismiss')) {
			const el = e.target.parentNode;

			// Hiệu ứng fadeOut thủ công (400ms)
			el.style.transition = 'opacity 0.4s';
			el.style.opacity = '0';

			setTimeout(() => el.remove(), 400);
			return;
		}
    });
}

window.addEventListener('resize', function() {
    getRootVars();
});

document.addEventListener('DOMContentLoaded', () => {
    getRootVars();
    intAOS();
    initLocomotive();
    initDatepicker();
    handleNotice();
});

/* ==========================================================================
## General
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

// Run functions
// BMCore.protect();

// Main functions
(function () {
    // 1. Khởi tạo Select (Đã là JS thuần, giữ nguyên và tối ưu nhẹ)
    function initSelect() {
        document.querySelectorAll(".bm-field.field-select select:not([multiple])").forEach(select => {
            select.addEventListener("focus", () => select.classList.add("open"));
            select.addEventListener("change", () => select.classList.remove("open"));
            select.addEventListener("blur", () => select.classList.remove("open"));
        });
    }

    // 2. Cuộn mượt tới Anchor (Thay thế $.animate)
    function initAnchorScroll() {
        document.addEventListener('click', function (e) {
            const anchor = e.target.closest('a.js-anchor-scroll[href*="#"]:not([href="#"])');
            if (!anchor) return;

            // Kiểm tra cùng hostname và pathname
            if (location.pathname.replace(/^\//, '') === anchor.pathname.replace(/^\//, '') && 
                location.hostname === anchor.hostname) {
                
                const targetHash = decodeURIComponent(anchor.hash);
                let target = document.querySelector(targetHash) || document.getElementsByName(targetHash.slice(1))[0];

                if (target) {
                    e.preventDefault();
                    window.scrollTo({
                        top: target.offsetTop,
                        behavior: 'smooth' // Thay thế cho animate 1000ms
                    });
                }
            }
        });
    }

    // 3. Xử lý LightGallery
    function handleLightGallery() {
        // Gallery chính (Sử dụng Event Delegation)
        document.addEventListener('click', function (e) {
            const galleryBtn = e.target.closest('.bm-light-gallery');
            if (!galleryBtn) return;

            e.preventDefault();
            const sourcesData = galleryBtn.getAttribute('data-sources');
            const sources = JSON.parse(sourcesData || "[]");

            const dynamicGallery = window.lightGallery(galleryBtn, {
                dynamic: true,
                plugins: [lgVideo, lgAutoplay],
                dynamicEl: sources,
                download: false,
                counter: false,
                slideShowAutoplay: sources.length > 1,
                autoplayControls: false,
                autoplayVideoOnSlide: true,
            });

            dynamicGallery.openGallery(0);
        });

        // Gallery theo danh sách Item
        document.addEventListener('click', function (e) {
            const item = e.target.closest('.bm-light-gallery-item');
            if (!item) return;

            e.preventDefault();

            const parentList = item.closest('.bm-light-gallery-list');
            if (!parentList) return;

            // Lấy tất cả items để xác định index
            const allItems = Array.from(parentList.querySelectorAll('.bm-light-gallery-item'));
            const index = allItems.indexOf(item);

            // Thu thập nguồn ảnh từ các thẻ img bên trong list
            const sources = Array.from(parentList.querySelectorAll('img')).map(img => ({
                src: img.getAttribute('src'),
                thumb: img.getAttribute('src'),
                subHtml: img.getAttribute('alt') || ''
            }));

            const dynamicGallery = window.lightGallery(item, {
                dynamic: true,
                plugins: [lgVideo, lgAutoplay],
                dynamicEl: sources,
                download: false,
                counter: false,
                slideShowAutoplay: sources.length > 1,
                autoplayControls: false,
                autoplayVideoOnSlide: true,
            });

            dynamicGallery.openGallery(index);
        });
    }

    // Khởi tạo khi DOM sẵn sàng
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initSelect();
            initAnchorScroll();
            handleLightGallery();
        });
    } else {
        initSelect();
        initAnchorScroll();
        handleLightGallery();
    }
})();