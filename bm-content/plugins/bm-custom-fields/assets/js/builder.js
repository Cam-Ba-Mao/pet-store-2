// Màn hình Tạo / Sửa nhóm trường.
// Giao diện dùng bm-accordion và bm-tab của bm-lib. Việc đóng mở viết ở đây vì bm-lib chỉ gắn sự kiện
// một lần lúc tải trang, còn trường ở đây được thêm sau và trường con nằm lồng trong trường cha.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('acf-form');
    if (!form) return;

    const FIELD = '.acf-field';
    const OPERATOR_LABELS = {
        not_empty: 'có giá trị', empty: 'để trống', '==': 'bằng', '!=': 'khác',
        '>': 'lớn hơn', '<': 'nhỏ hơn', contains: 'có chứa'
    };
    // Loại trường nào làm điều kiện được, và so sánh kiểu gì
    const OPERATORS = {
        text: ['not_empty', 'empty', '==', '!=', 'contains'],
        number: ['not_empty', 'empty', '==', '!=', '>', '<'],
        toggle: ['not_empty', 'empty'],
        select: ['not_empty', 'empty', '==', '!='],
        image: ['not_empty', 'empty']
    };
    Object.assign(OPERATORS, { textarea: OPERATORS.text, gallery: OPERATORS.image, file: OPERATORS.image, link: OPERATORS.image });

    let uid = 0;
    let browsing = null; // trường đang mở bảng chọn loại

    const fromTemplate = id => document.getElementById(id).content.firstElementChild.cloneNode(true);
    const own = (field, selector) => [...field.querySelectorAll(selector)].filter(el => el.closest(FIELD) === field);
    const input = (field, name) => own(field, `[data-input="${name}"]`)[0];

    /* ---------- Đóng / mở ---------- */
    function setOpen(item, open, animate = true) {
        const content = item.querySelector(':scope > .bm-accordion-content');
        const header = item.querySelector(':scope > .bm-accordion-header');
        const icon = header.querySelector('.icon');
        const isOpen = item.classList.contains('expanded');

        header.setAttribute('aria-expanded', open);
        icon.classList.toggle('angle-up', open);
        icon.classList.toggle('angle-down', !open);
        if (isOpen === open) return;
        item.classList.toggle('expanded', open);

        clearTimeout(content.timer);
        content.classList.remove('show', 'collapsing');
        content.style.height = '';
        if (!animate) return content.classList.toggle('show', open);

        content.classList.add('show');
        const height = content.scrollHeight + 'px';
        content.classList.replace('show', 'collapsing');
        content.style.height = open ? '0px' : height;
        content.offsetHeight; // ép trình duyệt vẽ trạng thái đầu
        content.style.height = open ? height : '0px';
        content.timer = setTimeout(() => {
            content.classList.remove('collapsing');
            content.classList.toggle('show', open);
            content.style.height = '';
        }, 360);
    }

    // Mở mọi khung và tab đang che một ô
    function reveal(el) {
        for (let item = el.closest('.bm-accordion-item'); item; item = item.parentElement.closest('.bm-accordion-item')) {
            setOpen(item, true, false);
        }
        for (let panel = el.closest('[data-tab-content]'); panel; panel = panel.parentElement.closest('[data-tab-content]')) {
            openTab(panel.closest('[data-tabs]').querySelector(`[data-tab-target="#${panel.id}"]`));
        }
        const parent = el.closest(FIELD)?.parentElement.closest(FIELD);
        if (parent) openTab(own(parent, '[data-tab="general"]')[0]); // danh sách trường con chỉ hiện ở tab Chung
    }

    function openTab(tab) {
        if (tab && !tab.classList.contains('active')) tab.click();
    }

    /* ---------- Thêm / nhân đôi ---------- */
    // Mỗi trường mới cần id riêng cho các tab
    function register(field) {
        [field, ...field.querySelectorAll(FIELD)].forEach(item => {
            const id = `acf-new-${++uid}-`;
            own(item, '[data-tab-content]').forEach((panel, i) => panel.id = id + i);
            own(item, '[data-tab-target]').forEach((tab, i) => {
                tab.removeAttribute('id');
                tab.dataset.tabTarget = `#${id}${i}`;
            });
            BMLib.tab(own(item, '[data-tabs]')[0]);
        });
        field.querySelectorAll('.acf-fields__list').forEach(sortable);
    }

    function add(list) {
        const field = fromTemplate(list.dataset.sub === '1' ? 'acf-sub-field-template' : 'acf-field-template');
        list.append(field);
        register(field);
        setOpen(field, true, false);
        refresh(list);
        field.scrollIntoView({ block: 'center', behavior: 'smooth' });
        input(field, 'label').focus({ preventScroll: true });
    }

    function duplicate(field) {
        const copy = field.cloneNode(true);
        // cloneNode không chép giá trị đang chọn / đang gõ
        const from = field.querySelectorAll('input, textarea, select');
        copy.querySelectorAll('input, textarea, select').forEach((el, i) => {
            el.value = from[i].value;
            el.checked = from[i].checked;
        });

        const list = field.parentElement;
        const keys = siblings(field).concat(field).map(item => input(item, 'key').value);
        const key = input(field, 'key').value;
        let newKey = key;
        for (let i = 1; key && keys.includes(newKey); i++) newKey = `${key}_copy${i > 1 ? i : ''}`;
        input(copy, 'key').value = newKey;
        if (input(field, 'label').value) input(copy, 'label').value += ' (bản sao)';
        delete copy.dataset.key;

        field.after(copy);
        register(copy);
        setOpen(field, false);
        setOpen(copy, true, false);
        refresh(list);
        copy.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    /* ---------- Dòng tiêu đề và phần thiết lập theo loại ---------- */
    function show(field) {
        const option = input(field, 'type').selectedOptions[0];
        const set = (name, text) => own(field, `[data-show="${name}"]`)[0].textContent = text;
        set('label', input(field, 'label').value.trim() || '(chưa có nhãn)');
        set('key', input(field, 'key').value);
        set('type', option.text);
        own(field, '.acf-field__type i, .acf-setting__type > i').forEach(icon => icon.className = `fa-solid ${option.dataset.icon}`);
    }

    function changeType(field) {
        own(field, '[data-zone]').forEach(zone => {
            const on = zone.dataset.zone.split(' ').includes(input(field, 'type').value);
            zone.hidden = !on;
            zone.disabled = !on;
        });
        if (own(field, '.bm-tab.active')[0]?.hidden) openTab(own(field, '[data-tab="general"]')[0]);
    }

    function toSlug(text) {
        return text.toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd')
            .replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    }

    /* ---------- Điều kiện hiển thị ---------- */
    const siblings = field => [...field.parentElement.children].filter(el => el !== field && el.matches(FIELD));

    function options(select, items) {
        const value = select.value;
        select.replaceChildren(...items.map(([key, text]) => new Option(text, key)));
        select.value = value;
        if (select.selectedIndex < 0) select.selectedIndex = 0;
    }

    function addRule(group, after = null) {
        const rule = fromTemplate('acf-rule-template');
        const { name } = group.closest('.acf-conditions').dataset;
        group.dataset.next = Number(group.dataset.next ?? group.children.length) + 1;
        rule.querySelectorAll('[data-rule]').forEach(el => {
            el.name = `${name}[${group.dataset.index}][${group.dataset.next}][${el.dataset.rule}]`;
        });
        after ? after.after(rule) : group.append(rule);
    }

    function addGroup(box) {
        const group = document.createElement('div');
        group.className = 'acf-conditions__group';
        group.dataset.index = Math.max(-1, ...[...box.querySelectorAll('.acf-conditions__group')].map(el => +el.dataset.index)) + 1;
        box.querySelector('[data-action="add-group"]').before(group);
        addRule(group);
    }

    // Cập nhật dòng tiêu đề và danh sách trường trong các điều kiện, sau mỗi lần thêm, xóa, đổi tên, đổi loại
    function refresh(list) {
        const fields = [...list.children].filter(el => el.matches(FIELD));

        fields.forEach(field => {
            // Đổi tên trường thì điều kiện đang trỏ tới nó đổi theo
            const key = input(field, 'key').value;
            const old = field.dataset.key;
            if (old && key && old !== key) {
                siblings(field).flatMap(item => own(item, '[data-rule="field"]')).forEach(select => {
                    if (select.value !== old) return;
                    select.add(new Option(key, key));
                    select.value = key;
                });
            }
            if (key) field.dataset.key = key;
            show(field);
        });

        fields.forEach(field => {
            const sources = siblings(field).filter(item => input(item, 'key').value && OPERATORS[input(item, 'type').value]);
            const items = sources.map(item => [input(item, 'key').value, input(item, 'label').value || input(item, 'key').value]);
            own(field, '.acf-rule').forEach(rule => {
                const get = name => rule.querySelector(`[data-rule="${name}"]`);
                options(get('field'), [['', '-- Chọn trường --'], ...items]);

                const source = sources.find(item => input(item, 'key').value === get('field').value);
                const type = source ? input(source, 'type').value : 'image';
                options(get('operator'), OPERATORS[type].map(key => [key,
                    type === 'toggle' ? (key === 'empty' ? 'đang tắt' : 'đang bật') : OPERATOR_LABELS[key]]));
                get('value').hidden = ['not_empty', 'empty'].includes(get('operator').value);
            });
        });
    }

    /* ---------- Sự kiện ---------- */
    const actions = {
        // Nút ở thanh trên cùng nằm ngoài danh sách thì thêm vào danh sách chính
        add: button => add((button.closest('.acf-fields') || form).querySelector('.acf-fields__list')),
        edit: button => setOpen(button.closest(FIELD), !button.closest(FIELD).classList.contains('expanded')),
        close: button => setOpen(button.closest(FIELD), false),
        duplicate: button => duplicate(button.closest(FIELD)),
        delete: button => {
            const field = button.closest(FIELD);
            const list = field.parentElement;
            if (!confirm(`Bỏ trường "${input(field, 'label').value || 'chưa có nhãn'}"?`)) return;
            field.remove();
            refresh(list);
        },
        browse: button => {
            browsing = button.closest(FIELD);
            const allowed = [...input(browsing, 'type').options].map(option => option.value);
            document.querySelectorAll('#acf-types-modal [data-type]').forEach(el => {
                el.hidden = !allowed.includes(el.dataset.type);
                el.classList.toggle('active', el.dataset.type === input(browsing, 'type').value);
            });
            BMLib.modal('acf-types-modal', { backdrop: false });
        },
        'add-group': button => {
            addGroup(button.closest('.acf-conditions'));
            refresh(button.closest(FIELD).parentElement);
        },
        'add-rule': button => {
            const rule = button.closest('.acf-rule');
            addRule(rule.parentElement, rule);
            refresh(button.closest(FIELD).parentElement);
        },
        'remove-rule': button => {
            const group = button.closest('.acf-conditions__group');
            const box = group.closest('.acf-conditions');
            button.closest('.acf-rule').remove();
            if (!group.children.length) group.remove();
            if (box.querySelector('.acf-rule')) return;
            // Hết điều kiện thì tắt luôn
            const toggle = input(box.closest(FIELD), 'conditional');
            toggle.checked = false;
            box.hidden = box.disabled = true;
        }
    };

    form.addEventListener('click', e => {
        const button = e.target.closest('[data-action]');
        if (button) return actions[button.dataset.action](button);

        const header = e.target.closest('.bm-accordion-header');
        if (header) setOpen(header.parentElement, !header.parentElement.classList.contains('expanded'));
    });

    document.getElementById('acf-types-modal').addEventListener('click', e => {
        const button = e.target.closest('[data-type]');
        if (!button) return;
        const select = input(browsing, 'type');
        select.value = button.dataset.type;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        BMLib.modal('acf-types-modal', 'hide');
    });

    form.addEventListener('input', e => {
        if (e.target.matches('[data-input="label"], [data-input="key"]')) show(e.target.closest(FIELD));
    });

    form.addEventListener('change', e => {
        const field = e.target.closest(FIELD);
        if (!field) return;

        switch (e.target.dataset.input) {
            case 'type':
                changeType(field);
                break;
            case 'source':
                own(field, '[data-choices]')[0].hidden = e.target.value !== 'custom';
                break;
            case 'conditional': {
                const box = own(field, '.acf-conditions')[0];
                box.hidden = box.disabled = !e.target.checked;
                if (e.target.checked && !box.querySelector('.acf-rule')) addGroup(box);
                break;
            }
            case 'label': {
                // Tự tạo tên từ nhãn khi còn trống
                const key = input(field, 'key');
                if (!key.value.trim()) key.value = toSlug(e.target.value);
            }
        }
        refresh(field.parentElement);
    });

    // Ô nhập sai nằm trong trường đang đóng thì mở ra, để trình duyệt chỉ đúng chỗ
    let revealed = false;
    form.addEventListener('invalid', e => {
        if (revealed) return;
        revealed = true;
        setTimeout(() => revealed = false);
        reveal(e.target);
    }, true);

    // Kéo thả chỉ đổi thứ tự trên màn hình, số thứ tự trong name được đánh lại lúc lưu
    function sortable(list) {
        Sortable.create(list, { animation: 150, handle: '.acf-field__order', draggable: FIELD, direction: 'vertical', ghostClass: 'sortable-ghost' });
    }

    form.addEventListener('submit', () => {
        const rename = (fields, pattern, prefix) => fields.forEach((field, index) => {
            field.querySelectorAll('[name]').forEach(el => el.name = el.name.replace(pattern, `${prefix}[${index}]`));
        });
        const list = form.querySelector('.acf-fields__list');
        rename([...list.children], /^fields\[\d+]/, 'fields');
        list.querySelectorAll('.acf-fields__list').forEach(subs => rename([...subs.children], /\[sub_fields]\[\d+]/, '[sub_fields]'));
    });

    form.querySelectorAll('.acf-fields__list').forEach(list => {
        sortable(list);
        refresh(list);
    });
});
