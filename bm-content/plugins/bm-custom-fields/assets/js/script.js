// ==========================================
// HÀM TIỆN ÍCH TRỢ GIÚP (UTILITIES)
// ==========================================

function replaceIndex(name, level, index) {
    // level = 1 tương ứng đổi chỉ số của repeater ngoài cùng
    // Bỏ qua (level + 1) cặp ngoặc vuông tính từ đầu chuỗi "fields[home][key]" để tìm đúng cụm [\d+]
    const regex = new RegExp(`((?:\\[[^\\]]+]){${level + 1}})\\[\\d+]`);
    return name.replace(regex, `$1[${index}]`);
}

// ==========================================
// CÁC HÀM XỬ LÝ REPEATER CHÍNH
// ==========================================

function repeaterDropdown(sel) {
    if (typeof window.BMSelect === 'function') {
        // Khởi tạo plugin custom của bạn cho thẻ select
        // Có thể truyền thêm cấu hình settings nếu plugin BMSelect của bạn hỗ trợ
        window.BMSelect(sel, {
            showSearch: sel.length >= 10, // Tự động bật ô tìm kiếm nếu có từ 10 option trở lên
            floating: false
        });
    } else {
        console.warn('BMSelect library is not loaded yet!');
    }
}

function repeaterDoAdd(button) {
    const repeater = button.closest('.bm-field-repeater'),
        items = repeater.querySelector('.bm-field-repeater__items'),
        fieldFirst = items.querySelector('.bm-field-repeater-item');

    if (fieldFirst.classList.contains('hide')) {
        fieldFirst.classList.remove('hide');
        return;
    }

    const fieldClone = fieldFirst.cloneNode(true);

    // Dọn dẹp dữ liệu cũ và trạng thái upload ảnh của hàng được nhân bản
    fieldClone.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
        const tagName = el.tagName.toLowerCase();

        if (['input', 'textarea'].includes(tagName)) {
            el.value = '';
            el.removeAttribute('disabled'); // Đảm bảo không bị disabled
            el.setAttribute('value', '');
            el.style.height = 'auto';
        }

        if (el.classList.contains('bm-upload-button__picture')) {
            el.remove();
        }

        if (el.classList.contains('bm-btn')) {
            el.classList.add('hide');
            if (el.classList.contains('set-thumbnail')) {
                el.classList.remove('hide');
            }
            if (el.parentNode.classList.contains('bm-field-repeater-actions')) {
                el.classList.remove('hide');
            }
        }

        // 🌟 DỌN DẸP UI CŨ CỦA BMSELECT TRÊN HÀNG ĐƯỢC NHÂN BẢN
        if (tagName === 'select') {
            // Tìm và xóa bọc wrapper cũ '.bm-select' (nếu cloneNode lỡ nhân bản luôn cả giao diện sinh ra của plugin)
            const oldWrapper = el.closest('.bm-select');
            if (oldWrapper) {
                // Đưa thẻ select trả lại vị trí ban đầu và xóa bỏ div giao diện custom đi để render lại
                oldWrapper.parentNode.insertBefore(el, oldWrapper);
                oldWrapper.remove();
            }
            // Trả value select thật về mặc định/rỗng để tránh giữ giá trị hàng cũ
            el.value = '';
        }
    });

    fieldClone.querySelectorAll('.bm-field-repeater').forEach(subRepeater => {
        const subItems = subRepeater.querySelector('.bm-field-repeater__items'),
            subFields = subItems.querySelectorAll('.bm-field-repeater-item');

        subFields.forEach((subField, index) => {
            if (index === 0) {
                subField.classList.add('hide');
            } else {
                subField.remove();
            }
        });

        const addBtn = subRepeater.querySelector('.add-item');
        if (addBtn) addBtn.classList.remove('hide');
    });

    items.appendChild(fieldClone);
    repeaterDoRename(repeater);
}

function repeaterDoCopy(button) {
    let fieldClone,
        repeater = button.closest('.bm-field-repeater'),
        field = button.closest('.bm-field-repeater-item');
    fieldClone = field.cloneNode(true);

    // Kích hoạt lại nút chọn ảnh nếu hàng copy đang có ảnh sẵn
    fieldClone.querySelectorAll('.bm-upload-button').forEach(zone => {
        const img = zone.querySelector('.bm-upload-button__picture');
        if (img) img.remove(); // Xóa preview ảnh cũ
        const setBtn = zone.querySelector('.set-thumbnail');
        const removeBtn = zone.querySelector('.remove-thumbnail');
        if (setBtn) setBtn.classList.remove('hide');
        if (removeBtn) removeBtn.classList.add('hide');
    });

    // 🌟 XỬ LÝ CHO BMSELECT KHI COPY HÀNG:
    // Vì sao phải dọn dẹp? Để khi gọi 'repeaterDoRename' ở dưới, hàm sẽ re-render lại UI mới tinh chuẩn xác.
    fieldClone.querySelectorAll('select').forEach(el => {
        const oldWrapper = el.closest('.bm-select');
        if (oldWrapper) {
            oldWrapper.parentNode.insertBefore(el, oldWrapper);
            oldWrapper.remove();
        }
    });

    field.parentNode.insertBefore(fieldClone, field.nextSibling);
    repeaterDoRename(repeater);
}

function repeaterDoSort(repeater) {
    repeater.querySelectorAll('.bm-field-repeater__items').forEach(items => {
        Sortable.create(items, {
            animation: 150,
            handle: '.move-row',
            direction: 'vertical',
            // Trình soạn thảo mất nội dung khi bị dời chỗ, nên gỡ ra trước và bật lại sau khi thả
            onStart: () => BMEditor.remove(repeater),
            onEnd: () => {
                repeaterDoRename(repeater);
                BMEditor.init(repeater);
            }
        });
    });
}

function repeaterDoInsert(button) {
    let repeater = button.closest('.bm-field-repeater'),
        field = button.closest('.bm-field-repeater-item'),
        items = repeater.querySelector('.bm-field-repeater__items'),
        fieldFirst = items.querySelector('.bm-field-repeater-item');

    if (fieldFirst.classList.contains('hide')) {
        return fieldFirst.classList.remove('hide');
    }
    const fieldClone = fieldFirst.cloneNode(true);
    fieldClone.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
        let tagName = el.tagName.toLowerCase();
        if (['input', 'textarea'].includes(tagName)) {
            el.value = '';
            el.removeAttribute('disabled');
            el.setAttribute('value', '');
        }
        if (el.classList.contains('bm-upload-button__picture')) {
            el.remove();
        }
        if (el.classList.contains('bm-btn')) {
            el.classList.add('hide');
            if (el.classList.contains('set-thumbnail')) {
                el.classList.remove('hide');
            }
        }
        // 🌟 XỬ LÝ BMSELECT KHI CHÈN HÀNG MỚI (INSERT)
        if (tagName === 'select') {
            const oldWrapper = el.closest('.bm-select');
            if (oldWrapper) {
                oldWrapper.parentNode.insertBefore(el, oldWrapper);
                oldWrapper.remove();
            }
            el.value = '';
        }
    });
    fieldClone.querySelectorAll('.bm-field-repeater-item').forEach((f, index) => {
        f.classList.add('hide');
        const addItemBtn = f.parentNode.parentNode.querySelector('.add-item');
        if (addItemBtn) addItemBtn.classList.remove('hide');
        if (index) f.remove();
    });
    field.parentNode.insertBefore(fieldClone, field.nextSibling);
    repeaterDoRename(repeater);
}

function repeaterDoRemove(button) {
    let isEmpty = true,
        repeater = button.closest('.bm-field-repeater'),
        field = button.closest('.bm-field-repeater-item'),
        fieldName = field.getAttribute('data-field-name'),
        fields = repeater.querySelectorAll('.bm-field-repeater-item');

    field.querySelectorAll('input').forEach(input => {
        if (isEmpty && input.value && input.type !== 'hidden') {
            isEmpty = false;
        }
    });
    if (isEmpty) {
        if (1 === repeater.querySelectorAll(':scope > div > .bm-field-repeater-item').length) {
            field.classList.add('hide');
            field.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
                let tagName = el.tagName.toLowerCase();
                if (['input', 'textarea'].includes(tagName)) {
                    el.value = '';
                }
                if (el.classList.contains('bm-upload-button__picture')) {
                    el.remove();
                }
                if (el.classList.contains('bm-btn')) {
                    el.classList.add('hide');
                    if (el.classList.contains('set-thumbnail')) {
                        el.classList.remove('hide');
                    }
                }
            });
        } else {
            field.remove();
        }
        return repeaterDoRename(repeater);
    }
    if (confirm(`Xóa ${fieldName}`)) {
        if (1 === fields.length) {
            field.classList.add('hide');
            field.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
                let tagName = el.tagName.toLowerCase();
                if (['input', 'textarea'].includes(tagName)) {
                    el.value = '';
                    el.setAttribute('value', '');
                    el.disabled = true; // Chặn submit hàng ẩn mặc định
                }
                if (el.classList.contains('bm-upload-button__picture')) {
                    el.remove();
                }
                if (el.classList.contains('bm-btn')) {
                    el.classList.add('hide');
                    if (el.classList.contains('set-thumbnail')) {
                        el.classList.remove('hide');
                    }
                }
            });
        } else {
            field.remove();
        }
        return repeaterDoRename(repeater);
    }
}

function repeaterDoRename(repeater, currentLevel = null) {
    // 🌟 TỰ ĐỘNG TÍNH LEVEL CHUẨN XÁC BẰNG CÁCH ĐẾM REPEATER CHA
    if (currentLevel === null) {
        let depth = 1;
        let parent = repeater.parentElement;
        while (parent) {
            if (parent.classList && parent.classList.contains('bm-field-repeater')) {
                depth++;
            }
            parent = parent.parentElement;
        }
        currentLevel = depth; // Trả về số tầng thực tế (1, 2, 3...)
    }

    // Xóa bỏ các tooltip dư thừa của hệ thống (nếu có)
    document.querySelectorAll('.tooltip').forEach(tooltip => tooltip.remove());

    // Chỉ quét các hàng trực thuộc cụm repeater hiện tại (tránh quét nhầm sang hàng của repeater con)
    repeater.querySelectorAll(':scope > .bm-field-repeater__items > .bm-field-repeater-item').forEach((field, index) => {
        field.querySelectorAll('select, input, textarea, label, button').forEach(el => {
            
            // 1. Cập nhật name đa tầng theo thuật toán Regex cực chuẩn
            if (el.name) {
                el.name = replaceIndex(el.name, currentLevel, index);
            }

            // 2. Cập nhật ID (Do đã đồng bộ dấu gạch dưới từ Backend)
            if (el.id) {
                el.id = el.id.replace(/_(\d+)_([a-zA-Z0-9_]+)$/, `_${index}_$2`);

                if (el.hasAttribute('onchange')) {
                    el.setAttribute('onchange', `changeUpload('#${el.id}')`);
                }
            }

            // 3. Cập nhật LABEL FOR
            if (el.htmlFor) {
                el.htmlFor = el.htmlFor.replace(/_(\d+)_([a-zA-Z0-9_]+)$/, `_${index}_$2`);
            }

            // 4. CẬP NHẬT LINK FILEMANAGER (Sửa đổi thuật toán tính độc lập không phụ thuộc input)
            if (el.classList.contains('btn-upload') && el.hasAttribute('href')) {
                const currentHref = el.getAttribute('href');
                
                // Sử dụng Regex để tìm cụm field_id=..._0_... và thay thế số index trực tiếp
                // Khớp chính xác cụm chữ số nằm giữa hai dấu gạch dưới gần cuối chuỗi field_id
                const updatedHref = currentHref.replace(/(field_id=[a-zA-Z0-9_]+?)_(\d+)_([a-zA-Z0-9_]+)/, `$1_${index}_$3`);
                
                el.setAttribute('href', updatedHref);
            }

            // 5. Khởi tạo lại Custom Select
            const tagName = el.tagName.toLowerCase();
            if ('select' === tagName) {
                repeaterDropdown(el);
            }
        });

        // 🌟 GỌI ĐỆ QUY XỬ LÝ REPEATER CON (Tự động tăng level lên 1 tầng)
        field.querySelectorAll(':scope > .bm-field-repeater-field > .bm-field-container > .bm-field-repeater').forEach(subRepeater => {
            repeaterDoRename(subRepeater, currentLevel + 1);
        });
    });
    
    return false;
}

// Thêm / chép / xóa hàng làm đổi id của các ô, nên gỡ trình soạn thảo trước và bật lại sau
function repeaterRun(action, button) {
    let root = button.closest('.bm-field-repeater');
    while (root.parentElement.closest('.bm-field-repeater')) {
        root = root.parentElement.closest('.bm-field-repeater');
    }

    BMEditor.remove(root);
    action(button);
    BMEditor.init(root);
}

function initRepeater() {
    const actions = {
        '.add-item': repeaterDoAdd,
        '.add-row': repeaterDoInsert,
        '.remove-row': repeaterDoRemove,
        '.copy-row': repeaterDoCopy
    };

    document.addEventListener('click', (e) => {
        for (const selector in actions) {
            const button = e.target.closest('.bm-field-repeater ' + selector);
            if (button) return repeaterRun(actions[selector], button);
        }
    });
    document.querySelectorAll('.bm-field-repeater').forEach(repeater => {
        repeaterDoSort(repeater);
    });
}

// ==========================================
// KHỞI TẠO KHI TẢI TRANG CHÂN THỰC
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    initRepeater();
});