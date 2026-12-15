(function () {
    function handleLangChange() {
        const langSelect = document.querySelector('#lang');
        if (!langSelect) return;

        // 🔹 KIỂM TRA ĐIỀU KIỆN MÀN HÌNH CHỈNH SỬA (_edit)
        // Kiểm tra xem biến cấu hình hệ thống bm_vars có tồn tại không
        if (typeof bm_vars === 'undefined' || !bm_vars.screen_id || !bm_vars.screen_id.endsWith('_edit')) {
            // Nếu không phải màn hình edit, vô hiệu hóa (disable) hoặc chặn không cho đổi ngôn ngữ tự động submit
            // langSelect.addEventListener('change', function() {
            //     alert('Vui lòng lưu bài viết trước khi thay đổi ngôn ngữ hoặc liên kết bản dịch.');
            //     this.value = this.dataset.current; // Revert lại ngôn ngữ cũ
            // });
            return;
        }

        const form = langSelect.closest('form');
        if (!form) return;

        let currentLang = langSelect.dataset.current;

        langSelect.addEventListener('change', function () {
            const newLang = this.value;

            if (newLang === currentLang) return;

            const confirmed = confirm(
                'Bạn có chắc chắn muốn thay đổi ngôn ngữ của nội dung hiện tại không?\n\n' +
                'Trang sẽ được lưu lại ngay sau khi thay đổi.'
            );

            if (!confirmed) {
                // Revert lại ngôn ngữ cũ
                this.value = currentLang;
                return;
            }

            // Người dùng đồng ý
            currentLang = newLang;
            this.dataset.current = newLang;

            // Reset bản dịch liên kết (giống Polylang)
            const translationSelect = document.querySelector('#translation_group');
            if (translationSelect) {
                translationSelect.value = '';
            }

            // 👉 Chỉ submit form an toàn vì đã chắc chắn nằm ở trang _edit
            form.submit();
        });
    }

    function initSelect() {
        // Chạy khởi tạo riêng cho select cờ bằng hàm BMSelect đã được nâng cấp hàm renderOption
        const flagSelect = document.querySelectorAll('.flag_list');
        // console.log(flagSelect);
        flagSelect.forEach(sel => {
            // Đánh dấu đã init để hàm ws.dropdown có vô tình quét trúng cũng không chạy lại
            sel.dataset.bmSelectInit = '1'; 
            sel.classList.remove('bm-form-control');

            BMSelect(sel, {
                showSearch: sel.options.length >= 10,
                class: 'select-flag',
                classOption : 'select-flag-content',
                renderOption: function(option) {
                    const imgUrl = option.dataset.langImg; 
                    if (imgUrl) {
                        return `<img src="${imgUrl}" style="width:20px; height:auto; margin-right:8px; vertical-align:middle; border-radius:2px;"><span>${option.textContent}</span>`;
                    }
                    return option.textContent; 
                }
            });
        });
    }
    
    document.addEventListener('DOMContentLoaded',function(e) {
        handleLangChange();
        initSelect();
    });
})();