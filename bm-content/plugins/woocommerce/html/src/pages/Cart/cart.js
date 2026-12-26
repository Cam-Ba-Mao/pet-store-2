(function () {

    // 1. Xử lý ẩn/hiện form nhập mã coupon
    function handleDisplayCouponForm() {
        document.addEventListener('click', function (event) {
            const toggleBtn = event.target.closest('.bm-cart__coupon--text');
            if (!toggleBtn) return;

            const couponForm = document.querySelector('.bm-cart__coupon--form');
            if (!couponForm) return;

            // Thay thế cho .toggle(500) của jQuery
            // Để mượt mà hơn, bạn nên dùng CSS transition (max-height)
            if (window.getComputedStyle(couponForm).display === 'none') {
                couponForm.style.display = 'block';
            } else {
                couponForm.style.display = 'none';
            }
        });
    }

    // 2. Xử lý áp dụng mã giảm giá (Hàm này của bạn vốn đã khá sát JS thuần)
    function applyCoupon() {
        document.addEventListener('click', async function (event) {
            const applyButton = event.target.closest("#apply-coupon-btn");
            if (!applyButton) return;

            const couponInput = document.getElementById('coupon-code');
            const couponCode = couponInput?.value.trim();

            if (!couponCode) {
                BMLib.toast({
                    title: 'Vui lòng nhập mã ưu đãi.',
                    type: "info",
                    duration: 3000,
                    position: "top-right"
                });
                return;
            }

            try {
                const body = new FormData();
                body.append('action', 'apply-coupon');
                body.append('coupon_code', couponCode);

                const res = await BMCore.ajax(bm_vars.ajax_url, body);
                const data = await res.json();

                BMLib.toast({
                    title: data.message || 'Có lỗi xảy ra.',
                    type: data.success ? "success" : "error",
                    duration: 3000,
                    position: "top-right"
                });

                if (data.success) {
                    document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
                }
            } catch (error) {
                console.error('Lỗi áp dụng mã:', error);
                BMLib.toast({
                    title: 'Không thể áp dụng mã giảm giá.',
                    type: "error",
                    duration: 3000,
                    position: "top-right"
                });
            }
        });
    }

    // 3. Xử lý gỡ mã giảm giá
    function removeCoupon() {
        document.addEventListener('click', async function (event) {
            const removeBtn = event.target.closest('.code-coupon-remove');
            if (!removeBtn) return;

            // Tìm code bên trong phần tử cha li gần nhất (thay thế closest/find của jQuery)
            const parentLi = removeBtn.closest('li');
            const codeElement = parentLi ? parentLi.querySelector('.code-coupon') : null;
            const code = codeElement ? codeElement.textContent.trim() : '';

            try {
                const body = new FormData();
                body.append('action', 'remove-coupon');
                body.append('coupon_code', code);

                const res = await BMCore.ajax(bm_vars.ajax_url, body);
                const data = await res.json();

                if (data.success) {
                    BMLib.toast({
                        title: data.message || 'Đã gỡ mã giảm giá.',
                        type: "success",
                        duration: 3000,
                        position: "top-right"
                    });
                    document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
                } else {
                    BMLib.toast({
                        title: data.message || 'Không thể gỡ mã giảm giá.',
                        type: "error",
                        duration: 3000,
                        position: "top-right"
                    });
                }
            } catch (error) {
                console.error('Lỗi gỡ mã giảm giá:', error);
                BMLib.toast({
                    title: 'Không thể gỡ mã giảm giá.',
                    type: "error",
                    duration: 3000,
                    position: "top-right"
                });
            }
        });
    }

    // Khởi tạo khi DOM đã sẵn sàng
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    function init() {
        handleDisplayCouponForm();
        applyCoupon();
        removeCoupon();
    }
})();
