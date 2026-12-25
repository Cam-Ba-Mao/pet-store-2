(function () {
    "use strict";

    // Màn hình Menu, hoạt động theo nav-menu.js của WordPress:
    // mọi thay đổi chỉ nằm trên trang cho tới khi nhấn "Lưu menu".

    const INDENT = 30;
    const MAX_DEPTH = 11;

    document.addEventListener('DOMContentLoaded', function () {
        const frame = document.getElementById('nav-menus-frame');
        if (!frame) return;

        const list = document.getElementById('menu-to-edit');
        const form = document.getElementById('update-nav-menu');

        initScreenOptions();
        initSources();
        if (!list) return; // Đang ở màn hình tạo menu mới

        let dirty = false;
        let newId = 0;

        /* ------------------------------------------------ Cây menu */

        const items = () => Array.from(list.querySelectorAll(':scope > .menu-item'));
        const depthOf = li => parseInt(li.dataset.depth, 10) || 0;
        const field = (li, name) => li.querySelector(`[data-field="${name}"]`);
        const titleOf = li => field(li, 'title').value.trim()
            || li.querySelector('.menu-item-original a').textContent
            || '(không có tiêu đề)';

        function setDepth(li, depth) {
            li.classList.remove(`menu-item-depth-${depthOf(li)}`);
            li.dataset.depth = depth;
            li.classList.add(`menu-item-depth-${depth}`);
        }

        // Mục và toàn bộ mục con cháu của nó
        function branch(li) {
            const result = [li];
            for (let next = li.nextElementSibling; next && depthOf(next) > depthOf(li); next = next.nextElementSibling) {
                result.push(next);
            }
            return result;
        }

        function parentOf(li) {
            for (let prev = li.previousElementSibling; prev; prev = prev.previousElementSibling) {
                if (depthOf(prev) < depthOf(li)) return prev;
            }
            return null;
        }

        const siblings = li => items().filter(other => depthOf(other) === depthOf(li) && parentOf(other) === parentOf(li));

        // Chuyển cả nhánh tới trước refNode (null = cuối danh sách) với độ sâu mới
        function moveBranch(li, refNode, depth) {
            const nodes = branch(li);
            const diff = depth - depthOf(li);
            if (nodes.some(node => depthOf(node) + diff > MAX_DEPTH)) return;
            nodes.forEach(node => {
                setDepth(node, depthOf(node) + diff);
                list.insertBefore(node, refNode);
            });
            changed();
        }

        function removeItem(li) {
            // Giống WordPress: mục con được đẩy lên một cấp chứ không bị xóa theo
            branch(li).slice(1).forEach(child => setDepth(child, depthOf(child) - 1));
            li.remove();
            changed();
        }

        function changed() {
            dirty = true;
            refresh();
        }

        // Cập nhật mọi thứ phụ thuộc vào vị trí của các mục
        function refresh() {
            const all = items();
            form.classList.toggle('is-empty', all.length === 0);
            all.forEach(li => {
                li.querySelector('.is-submenu').hidden = depthOf(li) === 0;
                if (li.classList.contains('is-open')) refreshControls(li);
            });
            refreshBulk();
        }

        // Ô chọn mục cha, thứ tự và các nút di chuyển (chỉ tính khi mục đang mở)
        function refreshControls(li) {
            const own = branch(li);
            const parent = parentOf(li);
            const group = siblings(li);
            const index = group.indexOf(li);

            const parentSelect = li.querySelector('[data-control="parent"]');
            parentSelect.replaceChildren(new Option('Không có mục cha', '', false, !parent));
            items().filter(other => !own.includes(other)).forEach(other => {
                parentSelect.add(new Option('— '.repeat(depthOf(other)) + titleOf(other), other.dataset.id, false, other === parent));
            });

            const orderSelect = li.querySelector('[data-control="order"]');
            orderSelect.replaceChildren(...group.map((_, i) => new Option(`${i + 1} trên ${group.length}`, i, false, i === index)));

            const button = name => li.querySelector(`[data-move="${name}"]`);
            const toggle = (name, visible, label) => {
                button(name).hidden = !visible;
                if (visible && label) button(name).textContent = label;
            };
            toggle('up', index > 0);
            toggle('down', index < group.length - 1);
            toggle('top', all0() !== li);
            toggle('in', index > 0, index > 0 ? `Đặt dưới ${titleOf(group[index - 1])}` : '');
            toggle('out', !!parent, parent ? `Đưa ra khỏi ${titleOf(parent)}` : '');
            li.querySelector('.menu-item-move').hidden = items().length < 2;
        }

        const all0 = () => list.querySelector(':scope > .menu-item');
        const afterBranch = li => branch(li).pop().nextElementSibling;

        const moves = {
            up: li => moveBranch(li, siblings(li)[siblings(li).indexOf(li) - 1], depthOf(li)),
            down: li => moveBranch(li, afterBranch(siblings(li)[siblings(li).indexOf(li) + 1]), depthOf(li)),
            top: li => moveBranch(li, all0(), 0),
            in: li => moveBranch(li, afterBranch(li), depthOf(li) + 1),
            out: li => moveBranch(li, afterBranch(parentOf(li)), depthOf(li) - 1),
        };

        /* ------------------------------------------------ Mở / sửa / xóa mục */

        const snapshots = new WeakMap();
        const readFields = li => ({
            url: field(li, 'url').value.trim(),
            title: field(li, 'title').value.trim(),
            target: field(li, 'target').checked ? '_blank' : '',
            class: field(li, 'class').value.trim(),
            attr_title: field(li, 'attr_title').value.trim(),
            rel: field(li, 'rel').value.trim(),
            description: field(li, 'description').value.trim(),
        });

        function toggleItem(li, open) {
            open = open ?? !li.classList.contains('is-open');
            li.classList.toggle('is-open', open);
            li.querySelector('.menu-item-toggle').setAttribute('aria-expanded', open);
            if (open) {
                snapshots.set(li, readFields(li));
                refreshControls(li);
            }
        }

        const updateTitle = li => { li.querySelector('.menu-item-title-text').textContent = titleOf(li); };

        list.addEventListener('click', function (e) {
            const li = e.target.closest('.menu-item');
            if (!li) return;

            if (e.target.closest('.menu-item-toggle')) {
                toggleItem(li);
            } else if (e.target.closest('.menu-item-delete')) {
                removeItem(li);
            } else if (e.target.closest('.menu-item-cancel')) {
                // Hủy: trả các ô về giá trị lúc mở rồi đóng lại
                const old = snapshots.get(li);
                Object.entries(old).forEach(([name, value]) => {
                    if (name === 'target') field(li, name).checked = value === '_blank';
                    else field(li, name).value = value;
                });
                updateTitle(li);
                toggleItem(li, false);
            } else if (e.target.closest('[data-move]')) {
                const button = e.target.closest('[data-move]');
                moves[button.dataset.move](li);
                if (!button.hidden) button.focus();
                li.scrollIntoView({ block: 'nearest' });
            } else if (e.target.closest('.remove-thumbnail')) {
                dirty = true;
            }
        });

        list.addEventListener('input', function (e) {
            const li = e.target.closest('.menu-item');
            if (e.target.dataset.field) dirty = true;
            if (e.target.dataset.field === 'title') updateTitle(li);
        });

        list.addEventListener('change', function (e) {
            const li = e.target.closest('.menu-item');
            if (e.target.classList.contains('menu-item-checkbox')) {
                refreshBulk();
            } else if (e.target.dataset.control === 'parent') {
                const parent = items().find(other => other.dataset.id === e.target.value);
                parent ? moveBranch(li, afterBranch(parent), depthOf(parent) + 1) : moveBranch(li, null, 0);
                refreshControls(li);
            } else if (e.target.dataset.control === 'order') {
                const group = siblings(li);
                const from = group.indexOf(li);
                const to = parseInt(e.target.value, 10);
                moveBranch(li, to < from ? group[to] : afterBranch(group[to]), depthOf(li));
            }
        });

        // Enter trong một mục không được gửi cả form khi đang sửa dở
        list.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.matches('input[data-field]')) {
                e.preventDefault();
                toggleItem(e.target.closest('.menu-item'), false);
            }
        });

        /* ------------------------------------------------ Chọn hàng loạt */

        const bulkToggles = form.querySelectorAll('.menu-bulk__toggle');
        const bulkButtons = form.querySelectorAll('.menu-bulk__remove');
        const bulkPending = form.querySelector('.menu-bulk__pending');
        const checkedItems = () => items().filter(li => li.querySelector('.menu-item-checkbox').checked);

        function refreshBulk() {
            const on = form.classList.contains('is-bulk');
            const chosen = on ? checkedItems() : [];
            bulkButtons.forEach(button => { button.disabled = chosen.length === 0; });
            bulkPending.hidden = chosen.length === 0;
            bulkPending.querySelector('em').textContent = chosen.map(titleOf).join(', ');
        }

        bulkToggles.forEach(toggle => toggle.addEventListener('change', function () {
            bulkToggles.forEach(other => { other.checked = toggle.checked; });
            form.classList.toggle('is-bulk', toggle.checked);
            if (!toggle.checked) items().forEach(li => { li.querySelector('.menu-item-checkbox').checked = false; });
            refreshBulk();
        }));

        bulkButtons.forEach(button => button.addEventListener('click', function () {
            checkedItems().forEach(removeItem);
        }));

        /* ------------------------------------------------ Thêm mục */

        frame.addEventListener('menu:add', function (e) {
            const template = document.getElementById('menu-item-template').innerHTML;
            e.detail.forEach(data => {
                const holder = document.createElement('template');
                holder.innerHTML = template.replaceAll('__ID__', `new_${++newId}`).trim();
                const li = holder.content.firstElementChild;

                li.dataset.type = data.type;
                li.dataset.objectId = data.object_id || '';
                li.classList.add('is-pending');
                li.querySelector('.menu-item-type').textContent = data.type_label;
                field(li, 'title').value = data.title;
                field(li, 'url').value = data.url;
                const original = li.querySelector('.menu-item-original a');
                original.textContent = data.type === 'custom' ? '' : data.title;
                original.href = data.url;
                updateTitle(li);
                list.appendChild(li);
            });
            changed();
        });

        /* ------------------------------------------------ Kéo thả */

        initDrag();

        function initDrag() {
            let drag = null;
            let hold = null;

            list.addEventListener('pointerdown', function (e) {
                if (e.button !== 0 || !e.isPrimary || drag) return;
                if (!e.target.closest('.menu-item-bar') || e.target.closest('button, input')) return;

                const li = e.target.closest('.menu-item');
                drag = { li, startX: e.clientX, startY: e.clientY, x: e.clientX, y: e.clientY, active: false, touch: e.pointerType === 'touch' };
                // Màn hình cảm ứng: giữ một chút mới kéo, để vẫn cuộn trang được
                if (drag.touch) hold = setTimeout(begin, 250);
            });

            document.addEventListener('pointermove', function (e) {
                if (!drag || !e.isPrimary) return;
                drag.x = e.clientX;
                drag.y = e.clientY;
                if (!drag.active) {
                    const moved = Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 5;
                    if (!moved) return;
                    if (drag.touch) return cancelHold();
                    begin();
                }
                update();
            });

            document.addEventListener('pointerup', () => finish(true));
            document.addEventListener('pointercancel', () => finish(false));
            document.addEventListener('keydown', e => { if (e.key === 'Escape') finish(false); });
            list.addEventListener('touchmove', e => { if (drag && drag.active) e.preventDefault(); }, { passive: false });

            function cancelHold() {
                clearTimeout(hold);
                drag = null;
            }

            function begin() {
                const nodes = branch(drag.li);
                const rect = drag.li.getBoundingClientRect();
                const listRect = list.getBoundingClientRect();

                drag.active = true;
                drag.nodes = nodes;
                drag.depth = drag.originDepth = depthOf(drag.li);
                drag.subDepth = Math.max(...nodes.map(depthOf)) - drag.originDepth;
                drag.origin = nodes[nodes.length - 1].nextElementSibling;
                drag.barHeight = drag.li.querySelector('.menu-item-bar').offsetHeight;

                const placeholder = document.createElement('li');
                placeholder.className = 'menu-item-placeholder';
                placeholder.style.height = (nodes[nodes.length - 1].getBoundingClientRect().bottom - rect.top) + 'px';
                list.insertBefore(placeholder, drag.li);

                const ghost = document.createElement('ul');
                ghost.className = 'menu-edit-list menu-item-dragging';
                ghost.style.cssText = `left:${listRect.left}px;top:${rect.top}px;width:${listRect.width}px`;
                ghost.append(...nodes);
                list.appendChild(ghost);

                drag.placeholder = placeholder;
                drag.ghost = ghost;
                document.body.classList.add('is-dragging-menu');
                update();
                autoScroll();
            }

            function update() {
                const { placeholder, ghost } = drag;
                const dx = drag.x - drag.startX;
                ghost.style.transform = `translate(${dx}px, ${drag.y - drag.startY}px)`;

                // Vị trí dọc: so tâm thanh đang kéo với tâm từng mục còn lại
                const center = drag.li.getBoundingClientRect().top + drag.barHeight / 2;
                const next = items().find(li => {
                    const rect = li.getBoundingClientRect();
                    return center < rect.top + rect.height / 2;
                }) || ghost;
                if (placeholder.nextElementSibling !== next) list.insertBefore(placeholder, next);

                // Độ sâu: theo khoảng kéo ngang, giới hạn bởi mục ngay trước và ngay sau
                const prev = placeholder.previousElementSibling;
                const max = prev ? Math.min(depthOf(prev) + 1, MAX_DEPTH - drag.subDepth) : 0;
                const min = next !== ghost ? depthOf(next) : 0;
                drag.depth = Math.max(min, Math.min(max, Math.round((drag.originDepth * INDENT + dx) / INDENT)));
                placeholder.style.marginLeft = drag.depth * INDENT + 'px';
            }

            function autoScroll() {
                if (!drag || !drag.active) return;
                const edge = 60;
                const speed = drag.y < edge ? drag.y - edge : Math.max(0, drag.y - (window.innerHeight - edge));
                if (speed) {
                    window.scrollBy(0, speed / 4);
                    update();
                }
                requestAnimationFrame(autoScroll);
            }

            function finish(commit) {
                clearTimeout(hold);
                if (!drag) return;
                const { active, nodes, placeholder, ghost, origin, originDepth, depth } = drag;
                drag = null;
                if (!active) return;

                nodes.forEach(node => list.insertBefore(node, commit ? placeholder : origin && origin !== ghost ? origin : ghost));
                placeholder.remove();
                ghost.remove();
                document.body.classList.remove('is-dragging-menu');

                if (commit) {
                    nodes.forEach(node => setDepth(node, depthOf(node) + depth - originDepth));
                    if (depth !== originDepth || nodes[nodes.length - 1].nextElementSibling !== origin) dirty = true;
                }
                refresh();
            }
        }

        /* ------------------------------------------------ Lưu / xóa menu */

        form.addEventListener('input', e => { if (e.target.name) dirty = true; });

        form.addEventListener('submit', function (e) {
            // Nút "Xóa menu" thuộc form khác nên không đi qua đây
            form.elements.menu_data.value = JSON.stringify(items().map(li => ({
                id: li.dataset.id,
                type: li.dataset.type,
                object_id: li.dataset.objectId,
                depth: depthOf(li),
                icon: li.querySelector('.menu-field-icon input[type="hidden"]').value,
                ...readFields(li),
            })));
            dirty = false;
        });

        document.getElementById('delete-nav-menu').addEventListener('submit', function (e) {
            if (!confirm('Bạn sắp xóa vĩnh viễn menu này.\n“Hủy” để dừng, “OK” để xóa.')) {
                e.preventDefault();
                return;
            }
            dirty = false;
        });

        window.addEventListener('beforeunload', function (e) {
            if (dirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        refresh();

        /* ================================================ Cột trái */

        function initSources() {
            frame.querySelectorAll('.menu-source').forEach(source => {
                const type = source.dataset.source;
                const typeLabel = source.dataset.typeLabel;

                const add = entries => frame.dispatchEvent(new CustomEvent('menu:add', { detail: entries }));

                if (type === 'custom') {
                    const url = document.getElementById('custom-menu-url');
                    const title = document.getElementById('custom-menu-title');
                    const submit = function () {
                        url.classList.toggle('form-invalid', !url.value.trim());
                        title.classList.toggle('form-invalid', !title.value.trim());
                        if (!url.value.trim() || !title.value.trim()) return;
                        add([{ type, type_label: typeLabel, title: title.value.trim(), url: url.value.trim() }]);
                        url.value = title.value = '';
                    };
                    source.querySelector('.menu-source__add').addEventListener('click', submit);
                    [url, title].forEach(input => input.addEventListener('keydown', e => { if (e.key === 'Enter') submit(); }));
                    return;
                }

                const panel = name => source.querySelector(`[data-source-panel="${name}"]`);
                const activePanel = () => source.querySelector('.menu-source__panel:not([hidden])');
                const selectAll = source.querySelector('.menu-source__all');
                let allLoaded = false;

                source.querySelectorAll('[data-source-tab]').forEach(tab => tab.addEventListener('click', function () {
                    source.querySelectorAll('[data-source-tab]').forEach(other => other.classList.toggle('active', other === tab));
                    source.querySelectorAll('.menu-source__panel').forEach(p => { p.hidden = p.dataset.sourcePanel !== tab.dataset.sourceTab; });
                    selectAll.checked = false;
                    if (tab.dataset.sourceTab === 'all' && !allLoaded) {
                        allLoaded = true;
                        load('all', 1);
                    }
                    if (tab.dataset.sourceTab === 'search') panel('search').querySelector('input[type="search"]').focus();
                }));

                let request = 0;
                function load(tab, page, keyword) {
                    const current = ++request;
                    const ul = panel(tab).querySelector('.menu-source__list');
                    ul.replaceChildren(message('Đang tải…'));

                    const query = new URLSearchParams({ type, tab, page, lang: frame.dataset.lang });
                    if (keyword !== undefined) query.set('s', keyword);

                    fetch(`${frame.dataset.itemsUrl}?${query}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                        .then(response => {
                            if (!response.ok) throw new Error(response.status);
                            return response.json();
                        })
                        .then(data => {
                            if (current !== request) return; // Đã có lượt tìm mới hơn
                            ul.replaceChildren(...(data.items.length ? data.items.map(row) : [message('Không tìm thấy kết quả nào.')]));
                            if (tab === 'all') pagination(data);
                        })
                        .catch(() => {
                            if (current !== request) return;
                            if (tab === 'all') allLoaded = false;
                            ul.replaceChildren(message('Không tải được danh sách. Vui lòng thử lại.'));
                        });
                }

                function message(text) {
                    const li = document.createElement('li');
                    li.className = 'menu-source__empty';
                    li.textContent = text;
                    return li;
                }

                function row(entry) {
                    const li = document.createElement('li');
                    const label = document.createElement('label');
                    const input = document.createElement('input');
                    input.type = 'checkbox';
                    input.value = entry.id;
                    input.dataset.title = entry.title;
                    input.dataset.url = entry.url;
                    label.append(input, ' ' + entry.title + (entry.front ? ' — Trang chủ' : ''));
                    li.style.paddingLeft = entry.depth * 18 + 'px';
                    li.append(label);
                    return li;
                }

                function pagination(data) {
                    const buttons = [];
                    for (let i = 1; data.pages > 1 && i <= data.pages; i++) {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = i;
                        button.disabled = i === data.page;
                        button.addEventListener('click', () => load('all', i));
                        buttons.push(button);
                    }
                    panel('all').querySelector('.menu-source__pages').replaceChildren(...buttons);
                }

                let timer;
                const search = panel('search').querySelector('input[type="search"]');
                search.addEventListener('input', function () {
                    clearTimeout(timer);
                    timer = setTimeout(() => {
                        const keyword = search.value.trim();
                        if (keyword) return load('search', 1, keyword);
                        request++;
                        panel('search').querySelector('.menu-source__list').replaceChildren();
                    }, 300);
                });

                selectAll.addEventListener('change', function () {
                    activePanel().querySelectorAll('.menu-source__list input').forEach(input => { input.checked = selectAll.checked; });
                });

                source.querySelector('.menu-source__add').addEventListener('click', function () {
                    const checked = Array.from(activePanel().querySelectorAll('.menu-source__list input:checked'));
                    if (!checked.length) return;
                    add(checked.map(input => ({
                        type, type_label: typeLabel, object_id: input.value, title: input.dataset.title, url: input.dataset.url,
                    })));
                    checked.forEach(input => { input.checked = false; });
                    selectAll.checked = false;
                });
            });
        }

        /* ================================================ Tùy chọn hiển thị */

        function initScreenOptions() {
            const STORE = 'bm_menu_screen_options';
            const button = document.querySelector('.menu-screen-options__toggle');
            const options = document.getElementById('menu-screen-options');
            let saved = {};
            try { saved = JSON.parse(localStorage.getItem(STORE)) || {}; } catch (e) { /* trình duyệt chặn localStorage */ }

            button.addEventListener('click', function () {
                options.hidden = !options.hidden;
                button.setAttribute('aria-expanded', !options.hidden);
            });

            const nameOf = input => input.dataset.screenBox ? `box-${input.dataset.screenBox}` : `column-${input.dataset.screenColumn}`;

            function apply(input) {
                if (input.dataset.screenBox) {
                    frame.querySelector(`[data-source="${input.dataset.screenBox}"]`).hidden = !input.checked;
                } else {
                    // Dùng class trên khung để áp dụng cho cả mục được thêm sau
                    frame.classList.toggle(`hide-column-${input.dataset.screenColumn}`, !input.checked);
                }
            }

            options.querySelectorAll('input').forEach(input => {
                input.checked = saved[nameOf(input)] ?? input.checked;
                apply(input);
                input.addEventListener('change', function () {
                    apply(input);
                    saved[nameOf(input)] = input.checked;
                    try { localStorage.setItem(STORE, JSON.stringify(saved)); } catch (e) { /* bỏ qua */ }
                });
            });
        }
    });
})();
