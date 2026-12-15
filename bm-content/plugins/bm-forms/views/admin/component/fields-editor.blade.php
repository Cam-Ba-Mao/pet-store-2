<div style="display:flex; gap:20px;">
    <!-- Sidebar trái -->
    <div class="field-sidebar">
        <button type="button" class="add-type" data-type="text">
            <i class="fa-solid fa-font"></i> Text
        </button>
        <button type="button" class="add-type" data-type="number">
            <i class="fa-solid fa-hashtag"></i> Number
        </button>
        <button type="button" class="add-type" data-type="textarea">
            <i class="fa-solid fa-align-left"></i> Textarea
        </button>
        <button type="button" class="add-type" data-type="email">
            <i class="fa-solid fa-envelope"></i> Email
        </button>
        <button type="button" class="add-type" data-type="tel">
            <i class="fa-solid fa-phone"></i> Phone
        </button>
        <button type="button" class="add-type" data-type="select">
            <i class="fa-solid fa-caret-down"></i> Select
        </button>
        <button type="button" class="add-type" data-type="checkbox">
            <i class="fa-solid fa-square-check"></i> Checkbox
        </button>
        <button type="button" class="add-type" data-type="radio">
            <i class="fa-solid fa-dot-circle"></i> Radio
        </button>
        <button type="button" class="add-type" data-type="date">
            <i class="fa-solid fa-calendar-day"></i> Date
        </button>
        <button type="button" class="add-type" data-type="signature">
            <i class="fa-solid fa-pen-nib"></i> Signature
        </button>
        <button type="button" class="add-type" data-type="file-upload">
            <i class="fa-solid fa-file-arrow-up"></i> File Upload
        </button>
        <button type="button" class="add-type" data-type="html">
            <i class="fa-solid fa-code"></i> HTML
        </button>
        <button type="button" class="add-type" data-type="input-hidden">
            <i class="fa-solid fa-eye-slash"></i> Hidden Input
        </button>
        <button type="button" class="add-type" data-type="url">
            <i class="fa-solid fa-link"></i> Url
        </button>
        <button type="button" class="add-type" data-type="layout">
            <i class="fa-solid fa-border-all"></i> Layout
        </button>
    </div>
    <!-- Wrapper phải -->
    <div id="fields-wrapper" class="fields-wrapper">
        @php
            $fields = old('fields', $form->fields ?? []);
        @endphp
        @foreach($fields as $index => $field)
            @include('bm-forms::admin.component._field-card', ['field' => $field, 'index' => $index, 'is_child' => false])
        @endforeach
    </div>
</div>
<script>
function initSlimSelect() {
    document.querySelectorAll('select').forEach(select => {
        ws.dropdown(select);
    });
}

document.addEventListener('click', function(e){
    // Nếu bấm nút phía sidebar
    let btn = e.target.closest('.add-type');
    if (btn) {
        let type = btn.dataset.type;
        addField(type);
        initSlimSelect();
    }
});

// Xóa card
document.addEventListener('click', function(e){
    if(e.target.closest('.remove-field')){
        e.target.closest('.field-card').remove();
        updateLayoutFieldNames();
    }
});

// Hàm sinh field
function addField(type){
    let wrapper = document.getElementById('fields-wrapper');
    let index = wrapper.children.length;
    // Nội dung field
    let activeDropZone = document.querySelector('.layout-col.active');

    fetch('{{ admin_url(TAXONOMY, 'render-field') }}', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': bm_vars ? bm_vars.csrf_token : '{{ csrf_token() }}' 
        },
        body: JSON.stringify({ index, type })
    })
    .then(res => res.text())
    .then(html => {
        // Nếu có cột đang chọn → thêm field vào đúng cột
        if (activeDropZone) {
            activeDropZone.insertAdjacentHTML('beforeend', html);
            updateLayoutFieldNames();
        } else {
            wrapper.insertAdjacentHTML('beforeend', html);
        }

        SortableFields(); // re-init
    });
}

function SortableFields() {
    const el = document.getElementById('fields-wrapper');
    if (el) {
        Sortable.create(el, {
            animation: 150,
            handle: '.move-row',
            direction: 'vertical',
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    SortableFields();
});

// --------------------------------------------
// QUẢN LÝ CHỌN CỘT TRONG FIELD LAYOUT
// --------------------------------------------

// CLICK CHỌN CỘT
document.addEventListener('click', function (e) {
    let col = e.target.closest('.layout-col');

    // Nếu click vào 1 cột layout
    if (col) {
        // Bỏ active cũ
        document.querySelectorAll('.layout-col.active')
            .forEach(el => el.classList.remove('active'));

        // Set active mới
        col.classList.add('active');
        return;
    }

    // Nếu click ra ngoài cột → bỏ chọn
    if (!e.target.closest('.layout-wrapper')) {
        document.querySelectorAll('.layout-col.active')
            .forEach(el => el.classList.remove('active'));
    }
});

function updateLayoutFieldNames() {
    // Lấy tất cả card hiện có (top-level + nằm trong layout)
    const cards = Array.from(document.querySelectorAll('.field-card'));

    // Cập nhật tên cho từng card
    cards.forEach((card, topIndex) => {
        const parentLayoutCol = card.closest('.layout-col'); // nếu là field con thì trả về .layout-col, ngược lại null

        if (parentLayoutCol) {
            // Card này là con của 1 layout column
            const layoutCard = parentLayoutCol.closest('.field-card'); // chính là card chứa layout
            const layoutIndex = parseInt(layoutCard.dataset.index, 10);

            const col = parentLayoutCol.dataset.col; // "1" hoặc "2"...
            // Chỉ lấy các .field-card con (loại bỏ text nodes)
            const siblings = Array.from(parentLayoutCol.querySelectorAll('.field-card'));
            const childIndex = siblings.indexOf(card);

            // cập nhật tất cả element có thuộc tính name bên trong card
            card.querySelectorAll('[name]').forEach(input => {
                // lấy phần cuối cùng bắt đầu từ dấu '[' cuối cùng -> ví dụ "[name]" hoặc "[label]"
                const origName = input.name || '';
                const suffix = origName.substring(origName.lastIndexOf('[')); // "[name]" ...
                input.name = `fields[${layoutIndex}][columns][${col}][${childIndex}]${suffix}`;
            });

            // cập nhật attribute data-index (nếu cần hiển thị)
            card.dataset.index = `${layoutIndex}-c${col}-${childIndex}`;
        } else {
            // Field top-level (không nằm trong layout)
            // Tính chỉ số dựa trên vị trí của card trong danh sách các card top-level trong wrapper
            const wrapper = document.getElementById('fields-wrapper');
            // Chỉ lấy các .field-card trực tiếp con của wrapper (top-level)
            const topLevelCards = Array.from(wrapper.querySelectorAll(':scope > .field-card'));
            const i = topLevelCards.indexOf(card);

            card.dataset.index = i;

            card.querySelectorAll('[name]').forEach(input => {
                const origName = input.name || '';
                const suffix = origName.substring(origName.lastIndexOf('['));
                input.name = `fields[${i}]${suffix}`;
            });
        }
    });
}
</script>

<script src="{{ bm_admin_directory_uri('html/dist/js/Sortable.min.js') }}"></script>
<script>

function initSortableOptions() {
    document.querySelectorAll('.options-with-image .options-list').forEach(list => {
        Sortable.create(list, {
            animation: 150,
            handle: '.option-row__move',
            direction: 'vertical',

            onEnd: function () {
                reindexOptions(list);
            }
        });
    });
}

function reindexOptions(list) {
    const rows = list.querySelectorAll('.option-row');

    rows.forEach((row, newIndex) => {
        row.dataset.index = newIndex;

        row.querySelectorAll('input, textarea, select').forEach(input => {
            input.name = input.name.replace(
                /\[options\]\[\d+]/,
                `[options][${newIndex}]`
            );
        });
    });

    // update counter để add option không bị trùng
    list.dataset.indexCounter = rows.length;
}

document.addEventListener('DOMContentLoaded', initSortableOptions);

document.addEventListener('click', function (e) {
    if (!e.target.classList.contains('add-option')) return;

    const wrapper = e.target.closest('.options-with-image');
    const list = wrapper.querySelector('.options-list');

    let index = parseInt(list.dataset.indexCounter || 0);
    list.dataset.indexCounter = index + 1;

    const prefix = wrapper
        .closest('.field-card')
        .querySelector('input[type="hidden"][name$="[type]"]')
        .name.replace('[type]', '');

    let html = wrapper.querySelector('.option-template').innerHTML
        .replaceAll('__INDEX__', index)
        .replaceAll('__PREFIX__', prefix);

    list.insertAdjacentHTML('beforeend', html);
});

document.addEventListener('click', function (e) {
    if (e.target.classList.contains('remove-option')) {
        e.target.closest('.option-row').remove();
    }
});
</script>

<style>
.option-template {
    display: none;
}

/* Layout option row (admin) */
.options-with-image {
    border: 1px dashed #d0d7de;
    padding: 12px;
    border-radius: 6px;
    background: #fafafa;
}

.options-with-image .options-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.option-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: #fff;
    border: 1px solid #e5e7eb;
    padding: 10px;
    border-radius: 6px;
    position: relative;
}

/* Input value / label */
.option-row__cols {
    display: flex;
    gap: 8px;
    flex: 1;
}

.option-row__cols .bm-form-control {
    height: 36px;
}

/* Upload + preview image */
.option-row__image {
    width: 120px;
    text-align: center;
}

.option-row__image .preview-img {
    display: block;
    width: 100%;
    height: 80px;
    object-fit: contain;
    border: 1px solid #e5e7eb;
    border-radius: 4px;
    background: #f9fafb;
    margin-bottom: 6px;
}

/* Button upload */
.option-row__image .bm-button {
    width: 100%;
    font-size: 12px;
    padding: 4px 6px;
}

/* Remove option button */
.option-row .remove-option {
    background: transparent;
    border: none;
    color: #ef4444;
    font-size: 18px;
    line-height: 1;
    cursor: pointer;
    padding: 0 4px;
}

.option-row .remove-option:hover {
    color: #b91c1c;
}

/* Add option button */
.options-with-image .add-option {
    margin-top: 10px;
    padding: 6px 10px;
    font-size: 13px;
}
</style>