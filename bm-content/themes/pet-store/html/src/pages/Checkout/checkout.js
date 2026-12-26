(function () {
    function handleSubmitCheckout() {
        document.addEventListener('click', async function(e) {
            const btnPlaceOrder = e.target.closest('#place_order_btn');
            if (btnPlaceOrder) {
                e.preventDefault();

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
                
                // ✅ Gọi AJAX qua BMCore
                try {
                    const res = await BMCore.ajax(bm_vars.ajax_url, data);
                    const result = await res.json(); 
                    console.log('typeof res:', typeof result);
                    console.log('result:', result);

                    if (result.success) {
                        if (result.redirect_url) {
                            console.log(result);
                            // ✅ Thanh toán VNPay
                            window.location.href = result.redirect_url;
                            return;
                        }

                        // ✅ Thanh toán COD hoặc phương thức khác
                        if (result.bank_info) {
                            // Thêm dòng này để gắn mã đơn hàng vào object bank_info
                            result.bank_info.order_code = result.order_code; 
                            
                            localStorage.setItem('bank_info', JSON.stringify(result.bank_info));
                        }
                        window.location.href = result.link_checkout_success + '?order_code=' + encodeURIComponent(result.order_code);
                    }

                } catch (err) {
                    console.error(err);
                    alert('Có lỗi xảy ra khi đặt hàng.');
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        handleSubmitCheckout();
    });
})();
