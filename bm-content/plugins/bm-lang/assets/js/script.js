(function () {
    // Trang sửa: đổi ngôn ngữ của nội dung thì hỏi lại rồi lưu luôn
    function handleLangChange() {
        const langSelect = document.querySelector('#lang');
        const form = langSelect?.closest('form');

        if (!form || !window.bm_vars?.screen_id?.endsWith('_edit')) return;

        langSelect.addEventListener('change', function () {
            const currentLang = this.dataset.current;

            if (this.value === currentLang) return;

            const confirmed = confirm(
                'Bạn có chắc chắn muốn thay đổi ngôn ngữ của nội dung hiện tại không?\n\n' +
                'Trang sẽ được lưu lại ngay sau khi thay đổi.'
            );

            if (!confirmed) {
                this.value = currentLang;
                return;
            }

            this.dataset.current = this.value;
            form.submit();
        });
    }

    // Form thêm danh mục: ẩn dòng bản dịch trùng với ngôn ngữ đang chọn
    function handleTranslationRows() {
        const mainSelect = document.querySelector('#main_lang_select');
        if (!mainSelect) return;

        const toggleRows = () => {
            document.querySelectorAll('.translation-row').forEach(row => {
                const isMain = row.dataset.lang === mainSelect.value;
                row.style.display = isMain ? 'none' : 'block';
                if (isMain) row.querySelector('select').value = '';
            });
        };

        mainSelect.addEventListener('change', toggleRows);
        toggleRows();
    }

    // Select có hình cờ
    function initFlagSelects() {
        document.querySelectorAll('.flag_list').forEach(select => {
            select.dataset.bmSelectInit = '1'; // Để ws.dropdown không khởi tạo lại
            select.classList.remove('bm-form-control');

            BMSelect(select, {
                showSearch: select.options.length >= 10,
                class: 'select-flag',
                classOption: 'select-flag-content',
                renderOption: option => option.dataset.langImg
                    ? `<img src="${option.dataset.langImg}" style="width:20px; height:auto; margin-right:8px; vertical-align:middle; border-radius:2px;"><span>${option.textContent}</span>`
                    : option.textContent,
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        handleLangChange();
        handleTranslationRows();
        initFlagSelects();
    });
})();
