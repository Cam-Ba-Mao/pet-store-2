// Bộ lặp (repeater) trong trang sửa và trang Option.
// Mỗi hàng nhớ số thứ tự ở data-index, name và id của các ô bắt đầu bằng data-name, data-id của bộ lặp.
document.addEventListener('DOMContentLoaded', function () {
    const inputsOf = row => row.querySelectorAll('input, textarea, select');

    // Đánh lại số hàng cho name, id, nhãn và nút chọn ảnh
    function renumber(repeater) {
        const { name, id } = repeater.dataset;

        repeater.querySelectorAll('.bm-field-repeater-item').forEach((row, index) => {
            const old = row.dataset.index;
            if (old === String(index)) return;

            row.querySelectorAll('[name], [id], [for], [data-src], [data-name]').forEach(el => {
                for (const attr of ['name', 'id', 'for', 'onchange', 'data-src', 'data-name']) {
                    const value = el.getAttribute(attr);
                    if (value === null) continue;
                    el.setAttribute(attr, value
                        .replace(`${name}[${old}]`, `${name}[${index}]`)
                        .replace(`${id}_${old}_`, `${id}_${index}_`));
                }
            });
            row.dataset.index = index;
        });
    }

    // Đưa mọi ô trong hàng về trống (hoặc về giá trị mặc định), bỏ ảnh và file đã chọn
    function clear(row) {
        row.querySelectorAll('.bm-upload-button__picture, .bm-field-gallery__item').forEach(el => el.remove());
        row.querySelectorAll('.remove-thumbnail, .bm-field-file__name, .bm-field-file__remove').forEach(el => el.classList.add('hide'));
        row.querySelectorAll('.set-thumbnail').forEach(el => el.classList.remove('hide'));
        row.querySelectorAll('.bm-field-link').forEach(el => el.classList.add('is-empty'));
        inputsOf(row).forEach(el => {
            const value = el.dataset.default ?? '';
            if (el.type === 'checkbox') {
                el.checked = value === '1';
            } else {
                el.value = value;
            }
            if (el.tagName === 'TEXTAREA') el.style.height = 'auto';
        });
    }

    // Hàng cuối cùng không xóa hẳn mà ẩn đi và khóa ô nhập, để còn mẫu cho lần thêm sau
    function setHidden(row, hidden) {
        row.classList.toggle('hide', hidden);
        inputsOf(row).forEach(el => el.disabled = hidden);
    }

    // Có ô nào được nhập, không tính ô tick và ô còn nguyên giá trị mặc định
    function hasData(el) {
        return [...inputsOf(el)].some(input => input.type !== 'checkbox' && !['', input.dataset.default].includes(input.value.trim()));
    }

    // Thêm hàng trống sau hàng đang chọn, không có thì thêm vào cuối
    function add(repeater, row) {
        const items = repeater.querySelector('.bm-field-repeater__items');
        const first = items.querySelector('.bm-field-repeater-item');
        if (first.classList.contains('hide')) return setHidden(first, false);

        const clone = first.cloneNode(true);
        clear(clone);
        row ? row.after(clone) : items.append(clone);
    }

    function remove(repeater, row) {
        if (hasData(row) && !confirm('Xóa hàng này?')) return;

        if (repeater.querySelectorAll('.bm-field-repeater-item').length > 1) {
            row.remove();
        } else {
            clear(row);
            setHidden(row, true);
        }
    }

    const actions = {
        '.add-item': repeater => add(repeater),
        '.add-row': add,
        '.copy-row': (repeater, row) => row.after(row.cloneNode(true)),
        '.remove-row': remove
    };

    document.addEventListener('click', e => {
        const repeater = e.target.closest('.bm-field-repeater');
        const selector = repeater && Object.keys(actions).find(key => e.target.closest(key));
        if (!selector) return;

        // Đổi hàng làm đổi id của các ô, nên gỡ trình soạn thảo trước và bật lại sau
        BMEditor.remove(repeater);
        actions[selector](repeater, e.target.closest('.bm-field-repeater-item'));
        renumber(repeater);
        BMEditor.init(repeater);
    });

    document.querySelectorAll('.bm-field-repeater').forEach(repeater => {
        Sortable.create(repeater.querySelector('.bm-field-repeater__items'), {
            animation: 150,
            handle: '.move-row',
            direction: 'vertical',
            // Trình soạn thảo mất nội dung khi bị dời chỗ, nên gỡ ra trước và bật lại sau khi thả
            onStart: () => BMEditor.remove(repeater),
            onEnd: () => {
                renumber(repeater);
                BMEditor.init(repeater);
            }
        });
    });
});
