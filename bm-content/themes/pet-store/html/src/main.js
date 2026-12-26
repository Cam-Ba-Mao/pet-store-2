/* ==========================================================================
## Function Helper
========================================================================== */
function openPopupOverlay(speed = 300) {
    if (document.querySelector('.bm-popup-overlay')) return;

    const overlay = document.createElement('div');
    overlay.className = 'bm-popup-overlay';
    
    overlay.style.opacity = '0';
    overlay.style.display = 'block';
    overlay.style.transition = `opacity ${speed}ms ease`;

    document.body.appendChild(overlay);

    BMLib.lockBody();

    setTimeout(() => {
        overlay.style.opacity = '0.5';
    }, 10);
}

function closePopupOverlay(speed = 300) {
    const overlay = document.querySelector('.bm-popup-overlay');
    if (!overlay) return;

    overlay.style.opacity = '0';

    setTimeout(() => {
        if (overlay.parentNode) {
            overlay.parentNode.removeChild(overlay);
        }
        BMLib.unlockBody();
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
    const header = document.querySelector('header');

    // Ghi trước (safe)
    root.style.setProperty("--vh", window.innerHeight / 100 + "px");

    // Đợi sang frame tiếp theo mới đọc layout
    requestAnimationFrame(() => {
        const headerHeight = header.getBoundingClientRect().height; // không ép reflow
        root.style.setProperty('--mh', headerHeight + 'px');
    });
}

function handleLightGallery() {
    // ================= GALLERY =================
    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.bm-light-gallery');
        if (!trigger) return;

        e.preventDefault();

        const dynamicGalleryEl = trigger;
        let sources = trigger.getAttribute('data-sources');

        try {
            sources = JSON.parse(sources);
        } catch (err) {
            sources = [];
        }

        const dynamicGallery = window.lightGallery(dynamicGalleryEl, {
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

    // ================= ITEM =================
    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.bm-light-gallery-item');
        if (!trigger) return;

        e.preventDefault();

        const list = trigger.closest('.bm-light-gallery-list');
        if (!list) return;

        const galleryRoot = trigger; 
        const imgs = list.querySelectorAll('img');
        const sources = Array.from(imgs).map(img => ({
            src: img.getAttribute('src'),
            thumb: img.getAttribute('src'),
            subHtml: img.getAttribute('alt') || ''
        }));

        // xác định index item đang click
        const items = Array.from(list.querySelectorAll('.bm-light-gallery-item'));
        const index = items.indexOf(trigger);

        const dynamicGallery = window.lightGallery(galleryRoot, {
            dynamic: true,
            plugins: [lgVideo, lgAutoplay, lgThumbnail],
            dynamicEl: sources,
            download: false,
            counter: false,
            slideShowAutoplay: sources.length > 1,
            autoplayControls: false,
            autoplayVideoOnSlide: true,
        });

        dynamicGallery.openGallery(index >= 0 ? index : 0);
    });
}

let loco;   // LocomotiveScroll instance
function initLocomotiveScroll() {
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
                    behavior: 'smooth'
                });
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    getRootVars();
    handleLightGallery();
    initAnchorScroll();
    // initLocomotiveScroll();
});