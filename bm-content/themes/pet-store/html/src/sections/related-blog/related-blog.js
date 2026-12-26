(function () {
    /**
     * Khởi tạo Slider cho tin tức liên quan
     * Chỉ kích hoạt khi số lượng bài viết > 3 để tránh lỗi Swiper
     */
    function handleRelatedBlog() {
        const sliderElement = document.querySelector('.bm-related-blog__list');
        if (!sliderElement) return;
        
        // Đếm số lượng slide (bài viết) thực tế đang có
        const slideCount = sliderElement.querySelectorAll('.swiper-slide').length;

        // Nếu số lượng bài viết từ 3 trở xuống, không dùng Swiper
        if (slideCount <= 3) {
            sliderElement.classList.add('is-disabled-slider');
            
            // Ẩn 2 nút mũi tên điều hướng đi
            const nextArrow = document.querySelector('.bm-related-blog .bm-swiper-next');
            const prevArrow = document.querySelector('.bm-related-blog .bm-swiper-prev');
            
            if (nextArrow) nextArrow.style.display = 'none';
            if (prevArrow) prevArrow.style.display = 'none';
            
            return;
        }

        // Nếu trên 3 bài viết, kích hoạt Swiper bình thường
        const swiper = new Swiper('.bm-related-blog__list.swiper', {
            speed: 400,
            slidesPerView: 1,
            spaceBetween: 24,
            loop: false, // Bạn có thể chuyển thành true nếu thích cuộn vô tận vì đã an toàn > 3 item
            autoplay: {
                delay: 3000,
                disableOnInteraction: false,
            },
            navigation: {
                nextEl: ".bm-related-blog .bm-swiper-next",
                prevEl: ".bm-related-blog .bm-swiper-prev",
            },
            breakpoints: {
                576: {
                    slidesPerView: 2,
                },
                992: {
                    slidesPerView: 3, // Max màn hình lớn là 3 cột
                }
            }
        });

        // ==========================================
        // ĐOẠN CODE JS ĐÃ TỐI ƯU HIỆU NĂNG
        // ==========================================
        function alignSwiperArrows() {
            const firstImage = sliderElement.querySelector('.bm-related-blog__item--image');
            const nextArrow = document.querySelector('.bm-related-blog .bm-swiper-next');
            const prevArrow = document.querySelector('.bm-related-blog .bm-swiper-prev');

            if (firstImage && nextArrow && prevArrow) {
                // Sử dụng requestAnimationFrame để đồng bộ việc vẽ giao diện với card màn hình
                requestAnimationFrame(() => {
                    const imageHeight = firstImage.offsetHeight;
                    const topPosition = imageHeight / 2;
                    nextArrow.style.top = topPosition + 'px';
                    prevArrow.style.top = topPosition + 'px';
                });
            }
        }

        // Tạo một bộ theo dõi kích thước (ResizeObserver) cực kỳ tiết kiệm hiệu năng
        const resizeObserver = new ResizeObserver(() => {
            alignSwiperArrows();
        });

        // Bắt đầu theo dõi khung ảnh đầu tiên
        const targetImage = sliderElement.querySelector('.bm-related-blog__item--image');
        if (targetImage) {
            resizeObserver.observe(targetImage);
        }

        // Chạy kiểm tra lại khi toàn bộ ảnh đã tải xong (phòng trường hợp ảnh chưa lên kịp khi DOM load)
        window.addEventListener('load', alignSwiperArrows);
    }

    // Khởi chạy khi cấu trúc DOM đã tải xong
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', handleRelatedBlog);
    } else {
        handleRelatedBlog();
    }
})();