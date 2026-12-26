// Hộp thoại xóa (kèm nơi đang dùng file, người tải lên) và thùng rác
import { state } from './01-config.js';
import { helpers } from './02-helpers.js';
import { renderItems } from './06-render.js';
import { modals } from './07-modals.js';

const t = (key, values = {}) => Object.entries(values).reduce(
    (text, [name, value]) => text.replace(`{${name}}`, () => value),
    helpers.getTrans(key, key)
);

// Tạo phần tử. Tên file, tiêu đề luôn vào bằng textContent nên không chạy được HTML lạ
const el = (tag, className = '', text = '') => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
};

const openModal = (id) => {
    // Mở lại khi hộp thoại đang đóng dở thì bm-lib giữ cờ "đang đóng", lần sau không đóng được nữa
    document.getElementById(id).dataset.closing = 'false';
    window.BMLib.modal(id, { show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true });
};

/* ---------------------------------------------------- Hộp thoại xác nhận */

let onConfirm = null;

const confirmModal = ({ title, body, ok, action }) => {
    const modal = document.getElementById('modalConfirm');
    modal.querySelector('.bm-confirm__title').textContent = title;
    modal.querySelector('.bm-modal-body').replaceChildren(...body);
    const button = modal.querySelector('.btn-confirm-ok');
    button.textContent = ok;
    button.disabled = false;
    onConfirm = action;
    openModal('modalConfirm');
};

/* --------------------------------------------------------- Xóa file */

const fileIcon = (item) => {
    const box = el('div', 'bm-confirm__thumb');
    const preview = item?.querySelector('.bm-item__preview > *');
    if (preview) box.append(preview.cloneNode(true));
    return box;
};

const fetchUsage = async (paths) => {
    const usage = {};
    for (let i = 0; i < paths.length; i += 20) {
        const query = new URLSearchParams(paths.slice(i, i + 20).map(path => ['paths[]', path]));
        const response = await fetch(`../media/usage?${query}`, { headers: { Accept: 'application/json' } });
        Object.assign(usage, (await response.json()).usage);
    }
    return usage;
};

const usageList = (places) => {
    const list = el('ul', 'bm-usage');
    places.forEach(place => {
        const row = el('li');
        const link = el('a', '', place.title);
        link.href = place.url;
        link.target = '_blank';
        row.append(el('span', 'bm-usage__type', place.label), link);
        if (place.fields) row.append(el('small', '', place.fields));
        list.append(row);
    });
    return list;
};

export const deleteItems = (names) => {
    if (!names.length) return;

    const elements = [...helpers.getItems()];
    const files = names.map(name => {
        const item = elements.find(node => node.dataset.rawName === name);
        const isFolder = item?.classList.contains('is-folder');
        return { name, item, isFolder, path: helpers.itemPath(name) + (isFolder ? '/' : '') };
    });

    const rows = files.map(file => {
        const row = el('div', 'bm-confirm__file');
        const info = el('div', 'bm-confirm__info');
        const cell = (name) => file.item?.querySelector(`.bm-item__${name}`)?.textContent.trim();
        const details = file.isFolder ? [t('folder')] : [cell('size'), cell('dim')];
        info.append(
            el('strong', '', file.name),
            el('div', 'bm-confirm__meta', details.filter(text => text && text !== '-').join(' · '))
        );
        if (!file.isFolder) {
            info.append(el('div', 'bm-confirm__meta', `${t('uploaded_by')}: ${file.item?.dataset.uploader || t('uploader_unknown')}`));
        }
        file.usage = el('div', 'bm-confirm__usage', t('usage_checking'));
        info.append(file.usage);
        row.append(fileIcon(file.item), info);
        return row;
    });

    const single = names.length === 1;
    const warning = el('p', 'bm-confirm__warning');
    warning.hidden = true;

    confirmModal({
        title: t(single ? 'delete_title' : 'delete_title_multiple', { count: names.length }),
        body: [warning, ...rows, el('p', 'bm-confirm__note', t('delete_note'))],
        ok: t('move_to_trash'),
        action: async () => {
            let success = 0;
            let message = '';
            for (const name of names) {
                const result = await helpers.apiRequest('delete', { name });
                if (result.status === 'success') success++;
                else message = result.message;
            }
            if (success) helpers.showToast(t('toast_trashed', { count: success }), 'success');
            if (success < names.length) helpers.showToast(message || t('toast_delete_fail'), 'error', 6000);
            renderItems(state.currentPath);
        }
    });

    fetchUsage(files.map(file => file.path)).then(usage => {
        let used = 0;
        files.forEach(file => {
            const places = usage[file.path] || [];
            if (places.length) used++;
            file.usage.replaceChildren(...(places.length
                ? [el('div', 'bm-confirm__label', t('usage_title', { count: places.length })), usageList(places)]
                : [el('span', '', t('usage_none'))]));
        });
        warning.hidden = !used;
        warning.textContent = t(single ? 'usage_warning' : 'usage_warning_multiple', { count: used });
    }).catch(() => files.forEach(file => { file.usage.textContent = t('usage_error'); }));
};

/**
 * Đổi tên hoặc di chuyển làm đường dẫn file thay đổi. Có nơi đang dùng thì hỏi lại, không thì làm luôn.
 * type: 'rename' | 'move'
 */
export const confirmIfUsed = async (paths, type, action) => {
    let usage = null;
    try { usage = await fetchUsage(paths); } catch (e) { /* báo trong hộp thoại */ }

    const used = usage ? paths.filter(path => usage[path]?.length) : [];
    if (usage && !used.length) return action();

    confirmModal({
        title: t(type),
        body: [
            el('p', 'bm-confirm__warning', t(usage ? 'path_warning' : 'usage_error')),
            ...used.map(path => {
                const info = el('div', 'bm-confirm__info');
                info.append(
                    el('strong', '', path.replace(/\/$/, '').split('/').pop()),
                    el('div', 'bm-confirm__label', t('usage_title', { count: usage[path].length })),
                    usageList(usage[path])
                );
                const row = el('div', 'bm-confirm__file');
                row.append(info);
                return row;
            })
        ],
        ok: t('path_continue'),
        action
    });
};

/* --------------------------------------------------------- Thùng rác */

export const updateTrashCount = (count) => {
    const badge = document.getElementById('bmTrashCount');
    if (!badge) return;
    badge.textContent = count > 99 ? '99+' : count;
    badge.hidden = !count;
};

const trashRow = (item) => {
    const row = el('div', 'bm-trash__item');
    const thumb = el('button', 'bm-confirm__thumb');
    thumb.type = 'button';
    if (item.image) {
        const image = el('img');
        image.src = `thumb.php?trash=${encodeURIComponent(item.id)}`;
        image.alt = '';
        image.loading = 'lazy';
        thumb.append(image);
        thumb.addEventListener('click', () => {
            modals.openFileModal(item.name, 'image', `thumb.php?trash=${encodeURIComponent(item.id)}&full=1`);
        });
    } else {
        thumb.disabled = true;
        thumb.append(el('i', `fa-solid ${item.folder ? 'fa-folder' : 'fa-file'}`));
    }

    const info = el('div', 'bm-confirm__info');
    info.append(
        el('strong', '', item.name),
        el('div', 'bm-confirm__meta', `uploads/${item.path} · ${item.size}`),
        el('div', 'bm-confirm__meta', `${t('deleted_at')}: ${item.deleted}${item.user ? ` · ${item.user}` : ''}`)
    );
    if (item.uploader) info.append(el('div', 'bm-confirm__meta', `${t('uploaded_by')}: ${item.uploader}`));

    const actions = el('div', 'bm-trash__actions');
    const restore = el('button', 'bm-btn', t('restore'));
    const remove = el('button', 'bm-btn bm-btn__danger-state', t('delete_forever'));
    restore.type = remove.type = 'button';
    restore.addEventListener('click', async () => {
        restore.disabled = true;
        const result = await helpers.apiRequest('trash_restore', { id: item.id });
        if (result.status === 'success') helpers.showToast(t('toast_restored', { path: result.path }), 'success');
        else helpers.showToast(result.message, 'error', 6000);
        loadTrash();
        renderItems(state.currentPath);
    });
    remove.addEventListener('click', () => confirmForever(item.id, t('confirm_forever', { name: item.name })));
    actions.append(restore);
    if (window.bm_vars.can.purge) actions.append(remove);

    row.append(thumb, info, actions);
    return row;
};

const confirmForever = (id, text) => confirmModal({
    title: t(id === 'all' ? 'empty_trash' : 'delete_forever'),
    body: [el('p', '', text)],
    ok: t('delete_forever'),
    action: async () => {
        const result = await helpers.apiRequest('trash_delete', { id });
        if (result.status === 'success') helpers.showToast(t('toast_delete_success'), 'success');
        else helpers.showToast(result.message, 'error', 6000);
        loadTrash();
    }
});

const loadTrash = async () => {
    const modal = document.getElementById('modalTrash');
    const result = await helpers.apiRequest('trash_list');
    const items = result.data || [];
    modal.querySelector('.bm-trash__list').replaceChildren(...(items.length
        ? items.map(trashRow)
        : [el('p', 'bm-trash__empty', result.status === 'success' ? t('trash_empty') : result.message)]));
    const emptyButton = modal.querySelector('.btn-empty-trash'); // chỉ quản trị viên có
    if (emptyButton) emptyButton.hidden = !items.length;
    if (result.status === 'success') updateTrashCount(items.length);
};

export const initTrash = () => {
    const confirmEl = document.getElementById('modalConfirm');
    const trashEl = document.getElementById('modalTrash');
    if (!confirmEl || !trashEl) return;

    confirmEl.querySelector('.btn-confirm-cancel').addEventListener('click', () => window.BMLib.modal('modalConfirm', 'hide'));
    confirmEl.querySelector('.btn-confirm-ok').addEventListener('click', async (e) => {
        e.target.disabled = true; // Bấm hai lần chỉ chạy một
        await onConfirm?.();
        window.BMLib.modal('modalConfirm', 'hide');
    });

    document.querySelector('.bm-btn-trash')?.addEventListener('click', () => {
        trashEl.querySelector('.bm-trash__list').replaceChildren();
        openModal('modalTrash');
        loadTrash();
    });
    trashEl.querySelector('.btn-trash-close').addEventListener('click', () => window.BMLib.modal('modalTrash', 'hide'));
    trashEl.querySelector('.btn-empty-trash')?.addEventListener('click', () => confirmForever('all', t('confirm_empty_trash')));
};
