// Kéo file từ máy thả vào Media là tải lên ngay thư mục đang mở
import { state, config } from './01-config.js';
import { helpers } from './02-helpers.js';
import { renderItems } from './06-render.js';

/** Báo lỗi nếu file quá dung lượng, chuỗi rỗng nếu gửi được */
export const checkFileSize = (file) => {
    const maxSize = window.bm_vars?.max_size_mb;
    return maxSize && file.size > maxSize * 1024 * 1024
        ? helpers.getTrans('status_too_big', 'Vượt quá {size}MB').replace('{size}', maxSize)
        : '';
};

/** Gửi một file, trả về { status, message } */
export const uploadFile = (file, path, onProgress) => new Promise((resolve) => {
    const formData = new FormData();
    formData.append('csrf_token', config.getCsrfToken());
    formData.append('files[]', file);

    const failed = (message) => resolve({ status: 'error', message });
    const xhr = new XMLHttpRequest();
    xhr.upload.addEventListener('progress', (event) => event.lengthComputable && onProgress(event.loaded / event.total));
    xhr.addEventListener('load', () => {
        let result = null;
        try { result = JSON.parse(xhr.responseText); } catch (e) { /* báo lỗi bên dưới */ }
        if (result?.status) resolve(result);
        else failed(`Lỗi máy chủ (${xhr.status})`);
    });
    xhr.addEventListener('error', () => failed('Lỗi kết nối máy chủ!'));

    xhr.open('POST', `${window.bm_vars.api_url}?action=upload&fldr=${encodeURIComponent(path)}`, true);
    xhr.setRequestHeader('X-CSRF-TOKEN', config.getCsrfToken());
    xhr.send(formData);
});

export const initQuickUpload = () => {
    const overlay = document.getElementById('bmDropOverlay');
    const panel = document.getElementById('bmQuickUpload');
    if (!overlay || !panel) return;

    if (!window.bm_vars.can.create) {
        // Không được tải lên: vẫn phải chặn để trình duyệt không mở file ra thay cho trang
        ['dragover', 'drop'].forEach(type => document.addEventListener(type, (e) => e.preventDefault()));
        return;
    }

    const title = panel.querySelector('.bm-quick__title');
    const bar = panel.querySelector('.bm-quick__bar div');
    const errors = panel.querySelector('.bm-quick__errors');
    const closeButton = panel.querySelector('.bm-quick__close');

    const queue = []; // { file, path }, thả thêm lúc đang tải thì nối vào cuối
    let running = false;
    let total = 0;
    let hideTimer = null;

    const addError = (name, message) => {
        const row = document.createElement('li');
        const label = document.createElement('strong');
        label.textContent = name;
        row.append(label, ` ${message}`);
        errors.append(row);
    };

    const run = async () => {
        running = true;
        closeButton.hidden = true;
        let finished = 0;
        let success = 0;

        while (queue.length) {
            const { file, path } = queue.shift();
            const show = (ratio) => {
                title.textContent = helpers.getTrans('quick_uploading', 'Đang tải lên {current}/{total}: {name}')
                    .replace('{current}', finished + 1).replace('{total}', total).replace('{name}', () => file.name);
                bar.style.width = `${Math.round((finished + ratio) / total * 100)}%`;
            };
            show(0);

            const result = await uploadFile(file, path, show);
            finished++;
            if (result.status === 'success') success++;
            else addError(file.name, result.message || helpers.getTrans('status_failed', 'Tải lên thất bại'));

            // Hết file của thư mục này thì hiện file mới, nếu người dùng vẫn đang ở đó
            if (result.status === 'success') state.quickUploaded = path;
            if (queue[0]?.path !== path && state.quickUploaded === state.currentPath) {
                state.quickUploaded = null;
                await renderItems(state.currentPath);
            }
        }

        running = false;
        total = 0;
        bar.style.width = '100%';
        title.textContent = helpers.getTrans('quick_done', 'Đã tải lên {count} file').replace('{count}', success);
        closeButton.hidden = false;
        // Có lỗi thì để đó cho người dùng đọc
        if (!errors.children.length) hideTimer = setTimeout(() => { panel.hidden = true; }, 3000);
    };

    const addFiles = (entries) => {
        clearTimeout(hideTimer);
        if (!running) errors.replaceChildren();
        panel.hidden = false;

        const path = state.currentPath;
        entries.forEach(({ file, isFolder }) => {
            const message = isFolder ? helpers.getTrans('quick_no_folder', 'Không tải được cả thư mục') : checkFileSize(file);
            if (message) return addError(file.name, message);
            queue.push({ file, path });
            total++;
        });
        if (!running) run();
    };

    /* ---------- Sự kiện kéo thả ---------- */
    let internalDrag = false; // kéo ảnh, chữ ngay trong trang thì bỏ qua
    document.addEventListener('dragstart', () => { internalDrag = true; });
    document.addEventListener('dragend', () => { internalDrag = false; });

    const hasFiles = (e) => !internalDrag && [...(e.dataTransfer?.types || [])].includes('Files');
    const modalOpen = () => !!document.querySelector('.bm-modal.show'); // hộp thoại Tải lên có vùng thả riêng

    document.addEventListener('dragover', (e) => {
        if (!hasFiles(e)) return;
        e.preventDefault(); // không có dòng này thì trình duyệt mở file ra thay cho trang
        if (modalOpen()) return;
        e.dataTransfer.dropEffect = 'copy';
        if (overlay.hidden) {
            const folder = helpers.currentFolder();
            overlay.querySelector('span').textContent = helpers.getTrans('quick_drop', 'Thả file để tải vào {folder}')
                .replace('{folder}', () => folder ? `"${folder}"` : helpers.getTrans('quick_root', 'thư mục gốc'));
            overlay.hidden = false;
        }
    });

    // relatedTarget rỗng nghĩa là con trỏ ra khỏi khung, không phải đi sang phần tử khác
    document.addEventListener('dragleave', (e) => { if (!e.relatedTarget) overlay.hidden = true; });

    document.addEventListener('drop', (e) => {
        overlay.hidden = true;
        if (!hasFiles(e)) return;
        e.preventDefault();
        if (modalOpen()) return;

        const items = [...e.dataTransfer.items].filter(item => item.kind === 'file');
        const entries = items
            .map(item => ({ file: item.getAsFile(), isFolder: !!item.webkitGetAsEntry?.()?.isDirectory }))
            .filter(entry => entry.file);
        if (entries.length) addFiles(entries);
    });

    closeButton.addEventListener('click', () => { panel.hidden = true; });

    window.addEventListener('beforeunload', (e) => { if (running) e.preventDefault(); });
};
