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

// function showList() {
//     document.querySelector('.modal-coupon-info').style.display = "block";
//     document.querySelector('.modal-coupon-detail').style.display = "none";
// }

// function showDetail() {
//     document.querySelector('.modal-coupon-info').style.display = "none";
//     document.querySelector('.modal-coupon-detail').style.display = "block";
// }

// function applyOrRemoveVoucher(code, triggerBtn) {
//     const isAlreadyApplied = triggerBtn.classList.contains('applied');
//     const spanEl = triggerBtn.querySelector('span');

//     if (isAlreadyApplied) {
//         triggerBtn.classList.remove('applied');
//         if (spanEl) spanEl.textContent = "Áp dụng";
//         showAlert("Mã đã được hủy");
//     } else {
//         // Hủy applied ở tất cả nút khác
//         document.querySelectorAll('.bm-btn-view-promo-coupon.applied').forEach(el => {
//             el.classList.remove('applied');
//             el.querySelector('span').textContent = "Áp dụng";
//         });

//         // Gán applied cho nút hiện tại
//         triggerBtn.classList.add('applied');
//         if (spanEl) spanEl.textContent = "Đã áp dụng";

//         showAlert("Mã đã được áp dụng");
//     }

//     const codeVoucher = isAlreadyApplied ? null : code;
//     const wrapInput = document.querySelector('.bm-modal-head__input');
//     wrapInput.classList.add('loading');

//     fetch(window.location.href, {
//         method: 'POST',
//         headers: { 'Content-Type': 'application/json' },
//         body: JSON.stringify({ voucher: codeVoucher })
//     })
//     .then(res => res.headers.get('content-type')?.includes('application/json') ? res.json() : res.text())
//     .then(data => console.log(data))
//     .catch(err => console.error('Error:', err))
//     .finally(() => {
//         if (wrapInput) {
//             setTimeout(() => wrapInput.classList.remove('loading'), 800);
//         }
//     });

//     syncDetailButton(code);
// }

// function syncDetailButton(codeVoucher) {
//     const btnApplied = document.querySelector(".bm-btn-applied-code");
//     if (!btnApplied) return;

//     const listBtn = document.querySelector(`.bm-btn-view-promo-coupon[data-code="${codeVoucher}"]`);
//     if (listBtn && listBtn.classList.contains('applied')) {
//         btnApplied.classList.add('applied');
//         btnApplied.querySelector('span').textContent = "Đã áp dụng";
//     } else {
//         btnApplied.classList.remove('applied');
//         btnApplied.querySelector('span').textContent = "Áp dụng";
//     }
// }

// document.addEventListener('click', (e) => {
//     const viewBtn   = e.target.closest('.bm-btn-view-promo-coupon');
//     const headBtn   = e.target.closest('.bm-modal-coupon-item__right--head');
//     const backBtn   = e.target.closest('.bm-modal-head__back');
//     const openBtn   = e.target.closest('.bm-btn-coupon');

//     // nút "Áp dụng" khi nhập mã
//     const applyButton = e.target.closest(".apply-coupon"); 
//     if (applyButton) {
//         const couponInput = document.getElementById('coupon-code');
//         const couponCode = couponInput?.value.trim();

//         if (!couponCode) {
//             showAlert("Vui lòng nhập mã ưu đãi");
//             return;
//         }

//         // tìm xem mã này có trong list không
//         const listBtn = document.querySelector(`.bm-btn-view-promo-coupon[data-code="${couponCode}"]`);

//         if (listBtn) {
//             // nếu có trong danh sách thì đồng bộ luôn
//             applyOrRemoveVoucher(couponCode, listBtn);
//         } else {
//             // không tìm thấy trong danh sách
//             showAlert(`Mã khuyến mãi "${couponCode}" không chính xác`);
//         }
//     }
           
//     // mở modal coupon list
//     if (openBtn) {
//         showList();
//         BMLib.modal('modalCoupon', {
//             show: true,
//             animation: 'zoom',
//             position: 'center',
//             backdrop: 'static',
//             keyboard: true,
//         });
//     }

//     // xem chi tiết điều kiện áp dụng
//     if (headBtn) {
//         const codeVoucher = headBtn.dataset.code;
//         showDetail();

//         // đồng bộ ngay khi mở chi tiết
//         syncDetailButton(codeVoucher);

//         const btnApplied = document.querySelector(".bm-btn-applied-code");
//         if (btnApplied) {
//             btnApplied.onclick = () => {
//                 const listBtn = document.querySelector(`.bm-btn-view-promo-coupon[data-code="${codeVoucher}"]`);
//                 if (listBtn) {
//                     applyOrRemoveVoucher(codeVoucher, listBtn);
//                     syncDetailButton(codeVoucher); 
//                     showList(); // 👈 quay lại danh sách sau khi áp dụng
//                 }
//             };
//         }
//     }

//     // back từ detail về list
//     if (backBtn) {
//         showList();
//     }

//     // áp dụng / hủy mã từ list
//     if (viewBtn) {
//         applyOrRemoveVoucher(viewBtn.dataset.code, viewBtn);
//     }
// });

// const showAlert = (text) => {
//     // Tạo div container
//     const alertBox = document.createElement("div");
//     alertBox.className = "ws_alert_box";

//     // Tạo text
//     const alertText = document.createElement("div");
//     alertText.className = "ws_alert_box_text";
//     alertText.textContent = text ? text : "Đã copy";

//     // Thêm text vào box
//     alertBox.appendChild(alertText);

//     // Append vào body
//     document.body.appendChild(alertBox);

//     // Trigger animation bằng cách thêm class active
//     setTimeout(() => {
//         alertText.classList.add("active");
//     }, 50);

//     // Tự động ẩn & remove sau 2s
//     setTimeout(() => {
//         alertText.classList.remove("active");
//         setTimeout(() => {
//             alertBox.remove();
//         }, 300);
//     }, 2000);
// };

// function initToggleMore(listSelector, itemSelector, btnSelector, visibleCount = 3) {
//     const list = document.querySelector(listSelector);
//     const btn = document.querySelector(btnSelector);
//     const textEl = btn.querySelector(".text");
//     const items = list.querySelectorAll(itemSelector);

//     const extraContainer = document.createElement("div");
//     extraContainer.className = "collapsible";
//     items.forEach((item, i) => {
//         if (i >= visibleCount) extraContainer.appendChild(item);
//     });
//     list.appendChild(extraContainer);

//     btn.addEventListener("click", () => {
//         const isOpen = btn.classList.toggle("expanded");
//         textEl.textContent = isOpen ? "Thu gọn" : "Xem thêm";

//         if (isOpen) {
//             extraContainer.style.maxHeight = extraContainer.scrollHeight + "px";
//             extraContainer.addEventListener(
//                 "transitionend",
//                 () => {
//                     if (btn.classList.contains("expanded")) {
//                         extraContainer.style.maxHeight = "none"; // auto height
//                     }
//                 },
//                 { once: true }
//             );
//         } else {
//             // từ auto -> set về số px hiện tại -> animate về 0
//             extraContainer.style.maxHeight = extraContainer.scrollHeight + "px";
//             requestAnimationFrame(() => {
//                 extraContainer.style.maxHeight = "0";
//             });
//         }
//     });
// }


// initToggleMore(".bm-modal-coupon-list", ".bm-modal-coupon-item", "#toggle-btn", 5);