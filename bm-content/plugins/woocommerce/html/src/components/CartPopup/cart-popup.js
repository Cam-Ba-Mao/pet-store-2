(function () {

    async function wcFragmentRefresh() {
        const data = new FormData();
        data.append('action', 'wc_fragment_refresh');
        data.append('lang', bm_vars.current_lang);

        try {
            const res = await BMCore.ajax(bm_vars.ajax_url, data);
            const result = await res.json();

            if (result.fragments) {
                for (const selector in result.fragments) {
                    const elements = document.querySelectorAll(selector); // Dùng querySelectorAll để cập nhật tất cả nếu có nhiều nút
                    
                    elements.forEach(el => {
                        if (selector === '.bm-btn-cart') {
                            // Cập nhật thuộc tính data-count
                            el.setAttribute('data-count', result.fragments[selector]);
                        } else {
                            // Các phần khác (mini cart, checkout) vẫn giữ nguyên innerHTML
                            el.innerHTML = result.fragments[selector];
                        }
                    });
                }
            }
        } catch (err) {
            console.error('Lỗi khi cập nhật giỏ hàng:', err);
        }
    }

    function removeProductInCartPopup() {
        document.addEventListener('click', async function (e) {
            // Tìm nút xóa gần nhất với phần tử được click
            const btn = e.target.closest('.bm-cart-box-products__remove');
            
            if (btn) {
                e.preventDefault();

                const productId = btn.dataset.productId;
                const variationId = btn.dataset.variationId || 0;
                
                const data = new FormData();
                data.append('action', 'remove_from_cart');
                data.append('product_id', productId);
                data.append('variation_id', variationId);

                // Truy vấn các thành phần UI cần hiển thị loading
                const cartPopupOuter = document.querySelector('#cart-popup .bm-cart-popup__outer');
                const cartBody = document.querySelector('.bm-cart .bm-cart__body');

                // Thêm class loading
                if (cartPopupOuter) cartPopupOuter.classList.add('is-loading-overlay');
                if (cartBody) cartBody.classList.add('is-loading-overlay');

                try {
                    // Giữ nguyên BMCore.ajax vì đây là hàm custom của bạn, 
                    // nhưng đảm bảo nó trả về một Response object có thể .json()
                    const res = await BMCore.ajax(bm_vars.ajax_url, data);
                    const result = await res.json();

                    if (result.success) {
                        // Refresh UI bằng CustomEvent
                        document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
                    } else {
                        alert(result.message || 'Lỗi xóa sản phẩm');
                    }
                } catch (err) {
                    console.error('Lỗi khi xóa sản phẩm:', err);
                    alert('Đã có lỗi xảy ra, vui lòng thử lại.');
                } finally {
                    // Xóa class loading trong khối finally để đảm bảo 
                    // overlay luôn được gỡ bỏ dù thành công hay thất bại
                    if (cartPopupOuter) cartPopupOuter.classList.remove('is-loading-overlay');
                    if (cartBody) cartBody.classList.remove('is-loading-overlay');
                }
            }
        });
    }

    function eventChangeCart() {
        let cartTimer = null;

        document.addEventListener('bm_quantity_change', function (e) {
            const input = e.detail.input;
            const qty = e.detail.qty;

            // Chỉ xử lý trong mini cart
            if (!input.closest('.bm-cart-box-products')) return;

            const key = input.getAttribute('cart-item-key');
            if (!key) return;

            clearTimeout(cartTimer);
            cartTimer = setTimeout(() => {
                update_item_cart(key, qty);
            }, 300);
        });
    }

    var isRun = false;

    async function update_item_cart(key, qty) {
        if (isRun) return;
        isRun = true;

        const popupOuter = document.querySelector('#cart-popup .bm-cart-popup__outer');
        const bodyCart = document.querySelector('.bm-cart .bm-cart__body');

        // Hiển thị loading
        [popupOuter, bodyCart].forEach(el => el?.classList.add('is-loading-overlay'));

        try {
            // Sử dụng FormData thay vì URLSearchParams → tương thích tốt hơn
            const formData = new FormData();
            formData.append('action', 'update_cart');
            formData.append('key', key);
            formData.append('qty', qty);

            const res = await BMCore.ajax(bm_vars.ajax_url, formData);
            const data = await res.json();

            // Gỡ loading
            [popupOuter, bodyCart].forEach(el => el?.classList.remove('is-loading-overlay'));
            isRun = false;

            if (!data.error) {
                // Gửi event cập nhật giỏ hàng
                document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
            } else {
                BMLib.toast({
                    title: data.message || 'Không thể cập nhật sản phẩm.',
                    type: "error",
                    duration: 3000,
                    position: "top-right",
                });
                // Trả ô số lượng về giá trị đang lưu
                document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
            }
        } catch (err) {
            console.error('Lỗi update cart:', err);
            isRun = false;

            [popupOuter, bodyCart].forEach(el => el?.classList.remove('is-loading-overlay'));

            BMLib.toast({
                title: 'Không thể cập nhật sản phẩm trong giỏ hàng.',
                type: "error",
                duration: 3000,
                position: "top-right",
            });
        }
    }

    function eventChangeQuantity() {

        function emitQuantityChange(input, value) {
            const wrapper = input.closest('.bm-quantity');

            wrapper?.dispatchEvent(new CustomEvent('bm_quantity_change', {
                bubbles: true,
                detail: {
                    qty: value,
                    input: input
                }
            }));
        }

        document.addEventListener('click', function (e) {

            // PLUS
            const plus = e.target.closest('.bm-quantity__plus');
            if (plus) {
                const quantity = plus.closest('.bm-quantity');
                const input = quantity.querySelector('input[type="number"]');
                const addToCartBox = plus.closest('.bm-add-to-cart');

                let value = parseInt(input.value) || 0;
                let max = input.max ? parseInt(input.max) : Infinity;

                if (value < max) {
                    value++;
                    input.value = value;
                    input.dispatchEvent(new Event('change'));

                    addToCartBox?.querySelector('.bm-add-to-cart__cta')
                        ?.setAttribute('quantity', value);

                    emitQuantityChange(input, value);
                }
                return;
            }

            // MINUS
            const minus = e.target.closest('.bm-quantity__minus');
            if (minus) {
                const quantity = minus.closest('.bm-quantity');
                const input = quantity.querySelector('input[type="number"]');
                const addToCartBox = minus.closest('.bm-add-to-cart');

                let value = parseInt(input.value) || 0;
                let min = input.min ? parseInt(input.min) : 0;

                if (value > min) {
                    value--;
                    input.value = value;
                    input.dispatchEvent(new Event('change'));

                    addToCartBox?.querySelector('.bm-add-to-cart__cta')
                        ?.setAttribute('quantity', value);

                    emitQuantityChange(input, value);
                }
            }
        });

        // INPUT TYPING
        document.addEventListener('input', function (e) {
            if (!e.target.matches('.bm-quantity input[type="number"]')) return;

            const input = e.target;
            let min = input.min ? parseInt(input.min) : 0;
            let max = input.max ? parseInt(input.max) : Infinity;

            let value = parseInt(input.value) || min;
            
            if (value < min) value = min;
            if (value > max) value = max;

            input.value = value;

            input.closest('.bm-add-to-cart')
                ?.querySelector('.bm-add-to-cart__cta')
                ?.setAttribute('quantity', value);

            emitQuantityChange(input, value);
        });
    }

    function handleScrollBar(selector) {
        // 1. Tìm tất cả các phần tử khớp với selector truyền vào
        const elements = document.querySelectorAll(selector);
        
        // 2. Lặp qua từng phần tử để khởi tạo SimpleBar
        elements.forEach(item => {
            new SimpleBar(item, {
                autoHide: false,        // Không tự động ẩn
                forceVisible: 'y',      // Luôn hiện thanh cuộn dọc
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Lắng nghe sự kiện
        document.body.addEventListener('wc_fragment_refresh', wcFragmentRefresh);
        eventChangeQuantity();
        eventChangeCart();
        removeProductInCartPopup();

        const cartPopup = document.getElementById('cart-popup');
        const btnCart = document.getElementById('bm-btn-cart');

        // 1. Mở popup khi click vào nút giỏ hàng
        if (btnCart) {
            btnCart.addEventListener('click', function (e) {
                e.preventDefault();
                if (cartPopup) {
                    cartPopup.classList.add('is-active');
                    if (typeof openPopupOverlay === 'function') openPopupOverlay();
                }
            });
        }

        // 2. Đóng popup (Sử dụng Event Delegation cho các nút đóng)
        document.addEventListener('click', function (e) {
            const isCloseBtn = e.target.closest('#cart-popup-close, .bm-btn-cart-popup-back');
            
            if (isCloseBtn) {
                e.preventDefault();
                if (cartPopup) {
                    cartPopup.classList.remove('is-active');
                    if (typeof closePopupOverlay === 'function') closePopupOverlay();
                }
            }
        });

        // 3. Click vào lớp overlay để đóng (Click outside)
        document.addEventListener('click', function (e) {
            if (e.target.classList.contains('bm-popup-overlay')) {
                const targets = document.querySelectorAll('.cart-popup-target');
                
                // Kiểm tra xem vị trí click có nằm trong popup hoặc các target đặc biệt không
                const isClickInsidePopup = cartPopup && cartPopup.contains(e.target);
                const isClickInsideTarget = Array.from(targets).some(target => target.contains(e.target));

                if (!isClickInsidePopup && !isClickInsideTarget) {
                    if (cartPopup) {
                        cartPopup.classList.remove('is-active');
                        if (typeof closePopupOverlay === 'function') closePopupOverlay();
                    }
                }
            }
        });

        // 4. Khởi tạo Scrollbar 
        // handleScrollBar('.bm-cart-popup__inner'); 
    })
})();