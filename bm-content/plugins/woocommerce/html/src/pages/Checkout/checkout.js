(function () {
    function handleSubmitCheckout() {
        document.addEventListener('click', async function(e) {
            const btnPlaceOrder = e.target.closest('#place_order_btn');
            if (btnPlaceOrder) {
                e.preventDefault();
                if (btnPlaceOrder.disabled) return;

                // ✅ Xóa dữ liệu cũ ngay khi bắt đầu đặt đơn mới
                localStorage.removeItem('bank_info');

                // ✅ Bắt đầu validate
                let countError = 0;
                const inputs = document.querySelectorAll('.bm-checkout .bm-form-control');
                inputs.forEach(input => {
                    countError = validateInput(input, countError);
                });

                // Nếu có lỗi → focus vào field lỗi đầu tiên và không gửi form
                if (countError > 0) {
                    const firstErrorInput = document.querySelector('.bm-has-error input');
                    if (firstErrorInput) firstErrorInput.focus();
                    return;
                }

                // ✅ Nếu hợp lệ thì gửi form             
                const data = new FormData();
                data.append('action', 'place-order');
                data.append('customer_name', document.querySelector('#customer_name').value);
                data.append('customer_phone', document.querySelector('#customer_phone').value);
                data.append('customer_email', document.querySelector('#customer_email').value);
                data.append('customer_address', document.querySelector('#customer_address').value);
                data.append('customer_note', document.querySelector('#customer_note').value);
                data.append('payment_method_id', document.querySelector('input[name="payment_method_id"]:checked')?.value || '');
                
                data.append('lang', bm_vars.current_lang);

                const showError = message => BMLib.toast({
                    title: message || 'Có lỗi xảy ra khi đặt hàng.',
                    type: 'error',
                    duration: 5000,
                    position: 'top-right'
                });

                // Khóa nút để bấm liên tục không gửi hai lần
                btnPlaceOrder.disabled = true;

                try {
                    const res = await BMCore.ajax(bm_vars.ajax_url, data);
                    const result = await res.json();

                    if (!result.success) {
                        btnPlaceOrder.disabled = false;
                        showError(result.message);
                        // Giá, tồn kho hoặc mã giảm giá có thể vừa đổi
                        document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
                        return;
                    }

                    // Thanh toán VNPay
                    if (result.redirect_url) {
                        window.location.href = result.redirect_url;
                        return;
                    }

                    if (result.bank_info) {
                        result.bank_info.order_code = result.order_code;
                        localStorage.setItem('bank_info', JSON.stringify(result.bank_info));
                    }
                    window.location.href = result.link_checkout_success + '?order_code=' + encodeURIComponent(result.order_code);
                } catch (err) {
                    console.error(err);
                    btnPlaceOrder.disabled = false;
                    showError();
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        handleSubmitCheckout();
    });
})();
