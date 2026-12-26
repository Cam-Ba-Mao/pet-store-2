(function () {
    /**
     * 1. Xử lý Gallery hình ảnh sản phẩm (Swiper)
     */
    function handleProductGallery() {
        const galleryWrap = document.querySelector('.bm-product-summary__gallery');
        if (!galleryWrap) return;

        // Khởi tạo Swiper cho phần Navigation (thumbnails)
        var galleryNav = new Swiper(".bm-product-summary__gallery--nav", {
            spaceBetween: 16,
            slidesPerView: 3,
            freeMode: true,
            watchSlidesProgress: true,
            breakpoints: {
                768: { slidesPerView: 3 },
                992: { slidesPerView: 4 }
            }
        });

        // Khởi tạo Swiper cho phần Main List
        var galleryList = new Swiper(".bm-product-summary__gallery--list", {
            slidesPerView: 1,
            thumbs: {
                swiper: galleryNav
            }
        });
    }

    /**
     * 2. Xử lý Slider Sản phẩm liên quan (Swiper)
     * Chỉ khởi tạo khi số lượng item > 4 để tránh lỗi Swiper Loop Warning
     */
    function initSliderProductRelated() {
        const relatedList = document.querySelector('.bm-product-related__list');
        if (!relatedList) return;

        // Đếm số lượng item (slide) thực tế bên trong list
        const slideCount = relatedList.querySelectorAll('.swiper-slide').length;

        // Nếu số lượng slide từ 4 trở xuống, không kích hoạt Swiper để tránh lỗi loop
        if (slideCount <= 4) {
            // (Tùy chọn) Thêm một class để bạn viết CSS riêng cho trường hợp đứng yên không slide nếu muốn
            relatedList.classList.add('is-disabled-slider');
            
            // Ẩn các nút điều hướng và thanh progress vì không có slider
            const pagination = document.querySelector('.bm-product-related__pagination');
            const nextArrow = document.querySelector('.bm-product-related__arrow--next');
            const prevArrow = document.querySelector('.bm-product-related__arrow--prev');
            
            if (pagination) pagination.style.display = 'none';
            if (nextArrow) nextArrow.style.display = 'none';
            if (prevArrow) prevArrow.style.display = 'none';
            
            return; 
        }

        // Nếu trên 4 item, khởi tạo Swiper như bình thường
        const swiper = new Swiper('.bm-product-related__list', {
            speed: 400,
            slidesPerView: 1,
            spaceBetween: 24,
            loop: true,
            pagination: {
                el: ".bm-product-related__pagination",
                type: "progressbar",
            },
            autoplay: {
                delay: 3000,
            },
            navigation: {
                nextEl: '.bm-product-related__arrow--next',
                prevEl: '.bm-product-related__arrow--prev',
            },
            breakpoints: {
                768: { slidesPerView: 2 },
                992: { slidesPerView: 3 },
                1400: { slidesPerView: 4 }, // max hiển thị là 4, nên phải > 4 mới loop được
            }
        });
    }

    /**
     * 3. Xử lý Biến thể sản phẩm (Màu sắc, kích thước...) và Cập nhật giá
     */
    function handleProductVariations() {
        // Kiểm tra xem trang này có dữ liệu biến thể không
        if (!window.productVariations || !window.productVariations.length) {
            return; // Sản phẩm đơn giản hoặc không có biến thể -> Bỏ qua
        }

        const selectedAttributes = {};
        const buttons = document.querySelectorAll('[data-attribute]');
        const priceBox = document.querySelector('.bm-product-summary__price');
        const skuBox = document.querySelector('.bm-product-summary__sku .sku-value');
        const addToCartBtn = document.querySelector('.bm-add-to-cart__cta');

        // 🚀 Bước 3.1: Gán thuộc tính mặc định từ các nút đang có class .is-active
        document.querySelectorAll('[data-attribute].is-active').forEach(button => {
            const attr = button.dataset.attribute;
            const value = button.dataset.value;
            selectedAttributes[attr] = value;
        });

        // Khởi chạy cập nhật thông tin lần đầu tiên
        triggerUpdate();

        // 🎯 Bước 3.2: Lắng nghe sự kiện click chọn thuộc tính
        buttons.forEach(button => {
            button.addEventListener('click', function () {
                const attr = this.dataset.attribute;
                const value = this.dataset.value;

                // Cập nhật thuộc tính vừa chọn vào Object tracker
                selectedAttributes[attr] = value;

                // Xoá class active cũ trong cùng nhóm và gán cho nút hiện tại
                document.querySelectorAll(`[data-attribute="${attr}"]`).forEach(btn => {
                    btn.classList.remove('is-active');
                });
                this.classList.add('is-active');

                // Cập nhật lại giao diện giá / SKU / nút thêm giỏ hàng
                triggerUpdate();
            });
        });

        // 💡 Bước 3.3: Hàm tính toán và cập nhật giao diện chính
        function triggerUpdate() {
            const requiredCount = window.productVariations[0] ? Object.keys(window.productVariations[0].attributes).length : 0;

            // Trường hợp chưa chọn đủ nhóm thuộc tính bắt buộc
            if (Object.keys(selectedAttributes).length < requiredCount) {
                if (priceBox) priceBox.innerHTML = `<span class="price-new">Liên hệ</span>`;
                if (skuBox) skuBox.textContent = '---';
                if (addToCartBtn) addToCartBtn.dataset.variationId = '';
                updateOutOfStockLabels();
                return;
            }

            // Tìm biến thể phù hợp nhất dựa trên Object `selectedAttributes`
            const matched = window.productVariations.find(variation => {
                return Object.entries(variation.attributes).every(([key, val]) => {
                    return selectedAttributes[key] === val;
                });
            });

            if (matched) {
                const isOut = !matched.in_stock;
                let html = '';

                if (isOut) {
                    html = `<span class="price-new">Hết hàng</span>`;
                } else if (matched.sale_price && matched.sale_price < matched.price) {
                    html = `<del class="price-old">${matched.price.toLocaleString()}đ</del>
                            <span class="price-new">${matched.sale_price.toLocaleString()}đ</span>`;
                } else {
                    html = `<span class="price-new">${matched.price.toLocaleString()}đ</span>`;
                }

                if (priceBox) priceBox.innerHTML = html;
                if (skuBox) skuBox.textContent = matched.sku || '---';
                if (addToCartBtn) addToCartBtn.dataset.variationId = matched.id;
            } else {
                if (priceBox) priceBox.innerHTML = `<span class="price-new">Liên hệ</span>`;
                if (skuBox) skuBox.textContent = '---';
                if (addToCartBtn) addToCartBtn.dataset.variationId = '';
            }

            updateOutOfStockLabels();
        }

        // 🔁 Bước 3.4: Gắn class `is-out-stock` mờ đi cho các tuỳ chọn hết hàng
        function updateOutOfStockLabels() {
            document.querySelectorAll('[data-attribute]').forEach(button => {
                const attr = button.dataset.attribute;
                const val = button.dataset.value;

                const testAttrs = { ...selectedAttributes, [attr]: val };
                const match = window.productVariations.find(variation => {
                    return Object.entries(variation.attributes).every(([k, v]) => testAttrs[k] === v);
                });

                button.classList.toggle('is-out-stock', match && !match.in_stock);
            });
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        handleProductGallery();
        initSliderProductRelated();
        handleProductVariations(); // Kích hoạt tính năng xử lý biến thể
    });
})();