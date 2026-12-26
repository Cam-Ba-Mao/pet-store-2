// Nhắc khi trường bắt buộc còn trống. Trường có thể nằm trong tab hoặc khung đang đóng nên phải mở ra trước.
document.addEventListener('DOMContentLoaded', function () {
    const MESSAGE = 'bm-field-error';

    // Mở tab và khung chứa trường
    function reveal(el) {
        const box = el.closest('.metabox.open');
        box?.querySelector('.metabox__btn')?.click();

        const tab = el.closest('[data-tab-content]:not(.show)');
        if (tab) document.querySelector(`[data-tab-target="#${tab.id}"]`)?.click();
    }

    function isEmpty(field) {
        if (field.matches('.bm-field-repeater')) {
            return ![...field.querySelectorAll('.bm-field-repeater-item:not(.hide)')].some(row => hasInput(row, true));
        }
        return !hasInput(field);
    }

    function hasInput(el, ignoreDefault = false) {
        return [...el.querySelectorAll('input, textarea, select')].some(input => {
            const value = input.value.trim();
            return input.name && input.type !== 'checkbox' && value !== '' && !(ignoreDefault && value === input.dataset.default);
        });
    }

    // Trường đang ẩn theo điều kiện, hàng của bộ lặp bị ẩn hoặc chưa nhập gì thì không cần nhắc
    function isSkipped(field) {
        if (field.closest('.bm-field-off')) return true;
        const row = field.closest('.bm-field-repeater-item');
        return row && !field.matches('.bm-field-repeater') && (row.classList.contains('hide') || !hasInput(row, true));
    }

    document.querySelectorAll('.acf').forEach(box => {
        // Trình duyệt báo lỗi ô số (sai khoảng cho phép) nằm trong tab đang đóng
        box.addEventListener('invalid', e => reveal(e.target), true);

        const form = box.closest('form');
        form?.addEventListener('submit', e => {
            form.querySelectorAll('.' + MESSAGE).forEach(el => el.remove());
            if (form.querySelector('[name="status"]')?.value === 'draft') return; // bản nháp thì cho lưu dở

            const missing = [...box.querySelectorAll('[data-required]')].filter(field => !isSkipped(field) && isEmpty(field));
            if (!missing.length) return;

            e.preventDefault();
            missing.forEach(field => {
                const message = document.createElement('p');
                message.className = MESSAGE;
                message.textContent = 'Trường này bắt buộc nhập.';
                field.append(message);
            });
            reveal(missing[0]);
            missing[0].scrollIntoView({ block: 'center' });
        });
    });
});
