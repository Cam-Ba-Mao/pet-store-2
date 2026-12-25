(function () {
    let isAdding = false;

    async function addToCart(btn) {
        const data = new FormData();
        data.append('action', 'add_to_cart');
        data.append('quantity', btn.getAttribute('quantity') || 1);
        data.append('product_id', btn.getAttribute('product_id'));
        data.append('variation_id', btn.dataset.variationId || 0);
        data.append('lang', bm_vars.current_lang);

        const showError = message => BMLib.toast({ title: message, type: 'error', duration: 3000, position: 'top-right' });

        isAdding = true;
        btn.classList.add('is-loading');

        try {
            const res = await BMCore.ajax(bm_vars.ajax_url, data);
            const result = await res.json();

            if (!result.success) {
                showError(result.message || 'Không thêm được vào giỏ hàng.');
                return;
            }

            // Mua ngay: sang thẳng trang thanh toán
            if (btn.dataset.checkout) {
                window.location.href = result.link_checkout;
                return;
            }

            // Chờ giỏ hàng cập nhật xong mới mở, tránh thấy số cũ
            await window.wcFragmentRefresh();
            const popup = document.getElementById('cart-popup');
            if (popup) {
                popup.classList.add('is-active');
                openPopupOverlay();
            }
        } catch (err) {
            console.error('Lỗi thêm giỏ hàng:', err);
            showError('Không thêm được vào giỏ hàng, vui lòng thử lại.');
        } finally {
            btn.classList.remove('is-loading');
            isAdding = false;
        }
    }

    document.addEventListener('click', e => {
        const btn = e.target.closest('.bm-add-to-cart__cta');
        if (!btn || btn.disabled) return;

        e.preventDefault();
        if (!isAdding) addToCart(btn);
    });
})();
