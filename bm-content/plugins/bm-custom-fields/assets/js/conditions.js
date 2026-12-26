// Ẩn / hiện trường theo "Điều kiện hiển thị". Trường đang ẩn vẫn gửi dữ liệu lên nên không mất những gì đã nhập.
document.addEventListener('DOMContentLoaded', function () {
    const OFF = 'bm-field-off';
    const ROW = '.bm-field-repeater-item';
    const boxes = [...document.querySelectorAll('.acf')].filter(box => box.querySelector('[data-conditions]'));
    if (!boxes.length) return;

    // Các giá trị đang nhập, bỏ ô trống. Bật/Tắt: đang bật thì có một giá trị.
    function valuesOf(field) {
        return [...field.querySelectorAll('input, textarea, select')].flatMap(input => {
            if (!input.name || input.type === 'checkbox' && !(field.dataset.type === 'toggle' && input.checked)) return [];
            return input.multiple ? [...input.selectedOptions].map(option => option.value) : [input.value.trim()];
        }).filter(value => value !== '');
    }

    function isTrue(rule, field, box) {
        // Trường trong bộ lặp thì xét trường cùng hàng
        const row = field.closest(ROW);
        const source = [...(row || box).querySelectorAll('[data-key]')]
            .find(el => el.dataset.key === rule.field && el.closest(ROW) === row);
        if (!source) return true; // trường làm điều kiện đã bị xóa

        const values = valuesOf(source);
        const same = value => value === rule.value || value !== '' && rule.value !== '' && Number(value) === Number(rule.value);
        switch (rule.operator) {
            case 'empty': return !values.length;
            case '==': return rule.value === '' ? !values.length : values.some(same);
            case '!=': return rule.value === '' ? values.length > 0 : !values.some(same);
            case '>': return values.some(value => Number(value) > Number(rule.value));
            case '<': return values.some(value => Number(value) < Number(rule.value));
            case 'contains': return values.some(value => value.toLowerCase().includes(rule.value.toLowerCase()));
            default: return values.length > 0;
        }
    }

    function update() {
        boxes.forEach(box => {
            box.querySelectorAll('[data-conditions]').forEach(field => {
                const groups = JSON.parse(field.dataset.conditions);
                field.classList.toggle(OFF, !groups.some(rules => rules.every(rule => isTrue(rule, field, box))));
            });
            // Ô số đang ẩn mà nằm ngoài khoảng cho phép sẽ chặn nút lưu, readonly thì trình duyệt không kiểm tra
            box.querySelectorAll('input[type="number"]').forEach(input => input.readOnly = !!input.closest('.' + OFF));
        });
    }

    // Chọn ảnh, bỏ ảnh, thêm hàng... đều đi qua các sự kiện này
    let timer;
    const later = () => {
        clearTimeout(timer);
        timer = setTimeout(update, 30);
    };
    for (const type of ['input', 'change', 'click']) document.addEventListener(type, later, true);
    update();
});
