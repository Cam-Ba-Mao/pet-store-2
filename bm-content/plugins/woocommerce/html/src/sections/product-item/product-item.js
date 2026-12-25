(function () {
    /**
     * Chức năng Ajax thêm sản phẩm vào giỏ hàng
     */
    function ajaxAddtoCart() {
        let isAdding = false;

        async function handleAddToCart(btn) {
            const quantity     = btn.getAttribute('quantity') || 1;
            const variation_id = btn.dataset.variationId || 0;
            const product_id   = btn.getAttribute('product_id');

            if (!product_id) {
                console.warn('Missing product_id');
                return;
            }

            const data = new FormData();
            data.append('action', 'add_to_cart');
            data.append('quantity', quantity);
            data.append('product_id', product_id);
            data.append('variation_id', variation_id);

            const group = btn.closest('.bm-add-to-cart');
            
            // Hiển thị trạng thái loading
            if (group) group.classList.add('is-loading');
            else btn.classList.add('is-loading');

            isAdding = true;

            try {
                // BMCore.ajax cần đảm bảo trả về một Promise (thường là fetch)
                const res = await BMCore.ajax(bm_vars.ajax_url, data);
                const result = await res.json();

                if (!result.success) {
                    BMLib.toast({
                        title: result.message || 'Lỗi khi thêm giỏ hàng',
                        type: 'error',
                        duration: 3000,
                        position: 'top-right'
                    });
                    return;
                }

                // Kích hoạt sự kiện để WooCommerce cập nhật các fragments (mini-cart, v.v.)
                document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));

                // Hiển thị popup giỏ hàng sau một khoảng trễ ngắn
                setTimeout(() => {
                    const popup = document.getElementById('cart-popup');
                    if (popup) {
                        popup.classList.add('is-active');
                        if (typeof window.openPopupOverlay === 'function') {
                            window.openPopupOverlay();
                        }
                    }
                }, 500);

            } catch (err) {
                console.error('Lỗi thêm giỏ hàng:', err);
            } finally {
                // Xóa trạng thái loading dù thành công hay thất bại
                if (group) group.classList.remove('is-loading');
                else btn.classList.remove('is-loading');
                isAdding = false;
            }
        }

        // Sử dụng Event Delegation để xử lý sự kiện click
        document.addEventListener("click", function (e) {
            const btn = e.target.closest(".bm-add-to-cart__cta");
            if (!btn || isAdding) return;

            e.preventDefault();
            handleAddToCart(btn);
        });
    }

    // Khởi tạo khi DOM đã sẵn sàng (Thay thế cho jQuery ready)
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ajaxAddtoCart);
    } else {
        ajaxAddtoCart();
    }
})();