(function () {

    // --- Xử lý Hero Slider ---
    function handleHero() {
        const heroList = document.querySelector('.bm-hero__list');
        if (!heroList) return;

        new Swiper('.bm-hero__list', {
            speed: 800,
            slidesPerView: 1,
            spaceBetween: 0,
            loop: true,
            autoHeight: true,
            autoplay: {
                delay: 4000,
                disableOnInteraction: false, // Giúp slider tiếp tục chạy sau khi user click tay
            },
            navigation: {
                nextEl: ".bm-swiper-next",
                prevEl: ".bm-swiper-prev",
            },
            pagination: {
                el: ".bm-hero__pagination",
                clickable: true, // Cho phép người dùng click vào dấu chấm để chuyển slide
            },
        });
    }

    // --- Xử lý Category Slider (Chỉ chạy trên Mobile) ---
    let swiperInstance = null;

    const handleCategorySlider = function () {
        const swiperRow = document.querySelector('.bm-category__row');
        if (!swiperRow) return;

        const isMobile = window.innerWidth < 992;

        if (isMobile) {
            if (!swiperInstance) {
                // Thêm class swiper-slide cho các item
                const items = swiperRow.querySelectorAll('.bm-category__item');
                items.forEach(item => item.classList.add('swiper-slide'));

                // Giả lập wrapInner: Tạo swiper-wrapper và bỏ các item vào trong
                const wrapper = document.createElement('div');
                wrapper.classList.add('swiper-wrapper');
                
                // Di chuyển tất cả các node con vào wrapper
                while (swiperRow.firstChild) {
                    wrapper.appendChild(swiperRow.firstChild);
                }
                
                swiperRow.appendChild(wrapper);
                swiperRow.classList.add('swiper');

                // Khởi tạo Swiper
                swiperInstance = new Swiper('.bm-category__row', {
                    slidesPerView: 1,
                    spaceBetween: 16,
                    pagination: {
                        el: ".bm-category__pagination",
                        type: "progressbar",
                    },
                    breakpoints: {
                        576: {
                            slidesPerView: 2,
                        },
                    },
                });
            }
        } else {
            // Nếu resize lên Desktop và đang có Swiper thì hủy
            if (swiperInstance) {
                swiperInstance.destroy(true, true);
                swiperInstance = null;

                // Xóa class của Swiper
                swiperRow.classList.remove('swiper', 'swiper-backface-hidden');
                
                const wrapper = swiperRow.querySelector('.swiper-wrapper');
                if (wrapper) {
                    // Giả lập unwrap: Đưa các item ra ngoài lại swiperRow
                    while (wrapper.firstChild) {
                        const child = wrapper.firstChild;
                        if (child.nodeType === 1) { // Nếu là Element
                            child.classList.remove('swiper-slide');
                            child.removeAttribute('role');
                            child.removeAttribute('aria-label');
                            child.removeAttribute('style'); // Xóa style inline do Swiper add
                        }
                        swiperRow.appendChild(child);
                    }
                    wrapper.remove(); // Xóa thẻ wrapper
                }
            }
        }
    };   

    const handleLoadMore = function () {
        const loadMoreBtn = document.querySelector('.bm-load-more-favorite-product');
        if (!loadMoreBtn) return;

        loadMoreBtn.addEventListener('click', function (e) {
            e.preventDefault();

            const button = this;
            const page = parseInt(button.dataset.page) + 1;
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            button.classList.add('is-loading');
            button.disabled = true;

            fetch('/bm-ajax', {
                method: 'POST',
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token
                },
                body: JSON.stringify({
                    action: "load_more_favorite_product",
                    lang: bm_vars.current_lang,
                    page: page
                })
            })
            .then(response => response.json())
            .then(data => {
                const list = document.querySelector('.bm-product__list');
                if (data.html) {
                    list.insertAdjacentHTML('beforeend', data.html);
                }

                if (!data.has_more) {
                    button.remove();
                } else {
                    button.dataset.page = data.page;
                    button.classList.remove('is-loading');
                    button.disabled = false;
                }
            })
            .catch(error => {
                console.error(error);
                button.classList.remove('is-loading');
                button.disabled = false;
            });
        });
    }

    // --- Khởi tạo khi DOM sẵn sàng ---
    document.addEventListener("DOMContentLoaded", function () {
        handleHero();
        handleCategorySlider();
        handleLoadMore();
        
        window.addEventListener('resize', function () {
            handleCategorySlider();
        });
    });
})();