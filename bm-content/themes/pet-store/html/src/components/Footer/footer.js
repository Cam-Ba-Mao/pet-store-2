(function () {
    let wrapInner = (element, wrapper) => {
        // Lấy tất cả nội dung bên trong phần tử
        while (element.firstChild) {
            // Di chuyển từng phần tử con vào trong wrapper
            wrapper.appendChild(element.firstChild);
        }
        // Thêm wrapper vào bên trong phần tử gốc
        element.appendChild(wrapper);
    }

    let handleSliderDog = () => {
        let swiperSlider = document.querySelector('.bm-slider-dog__list');
    
        if (!swiperSlider) return; 
        
        // Thêm class 'swiper-slide' cho các item
        swiperSlider.querySelectorAll('.bm-slider-dog__item').forEach(item => {
            item.classList.add('swiper-slide');
        });
        // Tạo wrapper mới và bọc nội dung bên trong
        let wrapper = document.createElement('div');
        wrapper.classList.add('swiper-wrapper');
        wrapInner(swiperSlider, wrapper);
        swiperSlider.classList.add('swiper');
    
        const sliderDog = new Swiper(swiperSlider, {
            spaceBetween: 0,
            loop: true,
            slidesPerView: 3,
            parallax: true,
            navigation: {
                nextEl: '.rt-student-life .rt-swiper-arrow__next',
                prevEl: '.rt-student-life .rt-swiper-arrow__prev',
            },
            speed: 500,
            autoplay: {
                delay: 2500,
                disableOnInteraction: true,
            },
            breakpoints: {
                576: {
                    slidesPerView: 4,
                },
                768: {
                    slidesPerView: 5,
                },
                992: {
                    slidesPerView: 6,
                },
                1200: {
                    slidesPerView: 8,
                },
            },      
        });
       
    }

    function handleScrollToTop() {
        const scrollBtn = document.querySelector('.bm-scroll-to-top');
        const scrollProgress = document.querySelector('.trx_addons_scroll_progress');
        const footer = document.querySelector('.bm-shop-footer');
        const bar = scrollProgress?.querySelector('.trx_addons_scroll_progress_bar');

        if (!scrollBtn) return;

        // 1. Lắng nghe sự kiện click cuộn lên đầu trang
        scrollBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (typeof BM !== 'undefined' && BMLib.scrollTo) {
                BMLib.scrollTo('body');
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        // Các biến lưu trữ layout cache
        let footerHeight = 0;
        let scrollHeight = 0;
        let winHeight = 0;
        let barMax = 0;
        let isScrolling = false; // Cờ kiểm soát nhịp requestAnimationFrame

        // 2. Sử dụng ResizeObserver thay cho 'resize' -> Tự động tính lại khi trang dài ra/ngắn lại
        const resizeObserver = new ResizeObserver(() => {
            footerHeight = footer?.offsetHeight || 0;
            scrollHeight = document.documentElement.scrollHeight;
            winHeight = window.innerHeight;
            if (bar && bar.offsetParent !== null) {
                barMax = bar.getTotalLength();
                bar.style.strokeDasharray = barMax;
            }
        });
        resizeObserver.observe(document.body); // Theo dõi toàn bộ body trang web

        // 3. Hàm xử lý update giao diện (Chỉ chạy song song với nhịp quét màn hình)
        const updateScrollVisuals = () => {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
            const scrollPosition = winHeight + scrollTop;

            // A. Xử lý ẩn/hiện nút cuộn lên đầu trang
            if (scrollTop > 100) {
                scrollBtn.classList.add('visible');
            } else {
                scrollBtn.classList.remove('visible');
            }

            // B. Xử lý khi nút chạm gần footer
            if (scrollPosition >= scrollHeight - footerHeight) {
                scrollBtn.classList.add('is-active');
            } else {
                scrollBtn.classList.remove('is-active');
            }

            // C. Xử lý vẽ vòng tròn tiến trình SVG (Progress Bar)
            if (bar && barMax > 0) {
                const maxScrollable = scrollHeight - winHeight;
                const prc = maxScrollable > 0 ? scrollTop / maxScrollable : 0;
                // Ép thanh progress bar chạy mượt mà theo card màn hình
                bar.style.strokeDashoffset = barMax * (1 - prc);
            }

            // Đánh dấu đã vẽ xong khung hình, sẵn sàng nhận nhịp cuộn tiếp theo
            isScrolling = false;
        };

        // 4. Sự kiện Scroll tối ưu bằng requestAnimationFrame
        window.addEventListener('scroll', () => {
            if (!isScrolling) {
                isScrolling = true;
                requestAnimationFrame(updateScrollVisuals);
            }
        }, { passive: true }); // Thêm passive: true giúp tăng tốc độ phản hồi cuộn của trình duyệt
    }

    function toggleDarkMode() {
        const toggle = document.querySelector(".bm-dark-mode");
        const themeName = "theme";
        const currentTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.dataset.theme = currentTheme;

        if (!toggle) return;

        if (currentTheme === "dark") {
            toggle.classList.add("active");
            localStorage.setItem(themeName, "dark");
        } else {
            toggle.classList.remove("active");
            localStorage.setItem(themeName, "light");
        }

        toggle.addEventListener("click", function (e) {
            const theme = document.documentElement.getAttribute("data-theme");
            if (theme === "dark") {
                e.target.classList.remove("active");
                document.documentElement.setAttribute("data-theme", "light");
                localStorage.setItem(themeName, "light");
            } else {
                e.target.classList.add("active");
                document.documentElement.setAttribute("data-theme", "dark");
                localStorage.setItem(themeName, "dark");
            }
        });
    }

    // window.addEventListener('scroll', () => {
    //     console.log({
    //         'window.scrollY': window.scrollY,
    //         'document.documentElement.scrollTop': document.documentElement.scrollTop,
    //         'document.body.scrollTop': document.body.scrollTop
    //     });
    // });
            
    document.addEventListener('DOMContentLoaded',function(e) {
        handleSliderDog();
        // toggleDarkMode();
        handleScrollToTop();
    });
})();
