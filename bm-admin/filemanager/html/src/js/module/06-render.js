import { state, config } from './01-config.js';
import { helpers } from './02-helpers.js';
import { toolbar } from './04-toolbar.js';
import { updateTrashCount } from './10-trash.js';

export const renderBreadcrumb = (path) => {
    const container = document.getElementById("bm-breadcrumb-container");
    if (!container) return;

    container.innerHTML = "";
    const homeLink = document.createElement("a");
    homeLink.href = "#";
    homeLink.className = "bm-breadcrumb__home";
    homeLink.innerHTML = `<i class="fa-solid fa-house"></i>`;
    homeLink.addEventListener("click", (e) => {
        e.preventDefault();
        helpers.navigateToFolder('');
    });
    container.appendChild(homeLink);

    if (!path || path === 'root') return;

    const parts = path.split('/').filter(p => p && p !== 'root');
    let accumulatedPath = 'root';

    parts.forEach((part, index) => {
        accumulatedPath += `/${part}`;
        const targetPath = accumulatedPath;
        const divider = document.createElement("span");
        divider.className = "bm-breadcrumb__divider";
        divider.textContent = "/";
        container.appendChild(divider);

        if (index === parts.length - 1) {
            const currentSpan = document.createElement("span");
            currentSpan.className = "bm-breadcrumb__current";
            currentSpan.textContent = part;
            container.appendChild(currentSpan);
        } else {
            const folderLink = document.createElement("a");
            folderLink.href = "#";
            folderLink.className = "bm-breadcrumb__item";
            folderLink.textContent = part;
            folderLink.addEventListener("click", (e) => {
                e.preventDefault();
                helpers.navigateToFolder(targetPath);
            });
            container.appendChild(folderLink);
        }
    });
};

const updateCountInfo = (totalFiles, totalFolders) => {
    const infoSpan = document.getElementById("bm-subnav-info");
    if (!infoSpan) return;

    infoSpan.textContent = helpers.getTrans('info_count', '({files} File - {folders} Thư mục)')
        .replace("{files}", totalFiles)
        .replace("{folders}", totalFolders);
};

// Báo lỗi BASE_URL trực quan: toast và dải đỏ phía trên giao diện
const showBaseWarning = (message) => {
    helpers.showToast(message, 'error', 10000);

    let banner = document.getElementById('bm-config-warning-banner');
    if (!banner) {
        banner = document.createElement('div');
        banner.id = 'bm-config-warning-banner';
        banner.style.cssText = "background: #dc3545; color: white; padding: 12px 20px; font-weight: 500; font-size: 14px; text-align: center; z-index: 9999; position: relative; margin-bottom: 1rem;";
        document.querySelector('.bm-file-manager')?.prepend(banner);
    }
    banner.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${helpers.escapeHtml(message)} <b>Hãy kiểm tra lại file config.php!</b>`;
};

const createBackButton = () => {
    const backBtn = document.createElement('div');
    backBtn.className = 'bm-item is-back-btn';
    backBtn.innerHTML = `
        <div class="bm-item__checkbox" style="visibility: hidden;"></div>
        <div class="bm-item__preview"><i class="fa-solid fa-arrow-left bm-item__back-icon"></i></div>
        <div class="bm-item__name">${helpers.getTrans('back', 'Quay lại')}</div>
        <div class="bm-item__type">-</div><div class="bm-item__size">-</div>
        <div class="bm-item__date">-</div><div class="bm-item__dim">-</div>
        <div class="bm-item__actions"></div>
    `;
    backBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const parts = state.currentPath.split('/').filter(Boolean);
        parts.pop();
        helpers.navigateToFolder(parts.join('/'));
    });
    return backBtn;
};

const fetchItems = async (path, page) => {
    const query = new URLSearchParams({
        action: 'list', fldr: path, page, limit: window.bm_vars.items_per_page,
        type: state.typeFilter, filter: state.activeFileType, q: state.keyword,
        sort: state.currentSortField, order: state.currentSortOrder
    });
    try {
        const response = await fetch(`${window.bm_vars.api_url}?${query}`, {
            headers: { 'X-CSRF-TOKEN': config.getCsrfToken() }
        });
        return await response.json();
    } catch (error) {
        console.error('Lỗi kết nối Server PHP:', error);
        return { status: 'error', message: 'Lỗi kết nối máy chủ!' };
    }
};

// Tải một trang của thư mục. Trang 1 thay danh sách đang hiện, các trang sau nối thêm vào cuối
export const renderItems = async (path, page = 1) => {
    const contentContainer = document.querySelector('#bm-view-container .bm-content');
    const scrollLoader = document.getElementById('bm-scroll-loader');
    if (!contentContainer) return;

    const request = ++state.listRequest;
    state.isLoading = true;
    if (scrollLoader) scrollLoader.classList.add('is-active');

    if (page === 1) {
        renderBreadcrumb(path);
        // Sang thư mục khác thì bỏ ngay danh sách cũ, để không bấm nhầm file của thư mục trước
        if (contentContainer.dataset.path !== path) contentContainer.innerHTML = '';
        contentContainer.dataset.path = path;
    }

    const result = await fetchItems(path, page);
    if (request !== state.listRequest) return; // Đã có lần tải mới hơn

    state.isLoading = false;
    if (scrollLoader) scrollLoader.classList.remove('is-active');
    if (result.status !== 'success') {
        helpers.showToast(result.message || 'Lỗi tải dữ liệu!', 'error', 6000);
        return;
    }

    if (result.base_warning) showBaseWarning(result.base_warning);
    updateTrashCount(result.trash || 0);
    state.currentPage = page;
    state.hasMore = result.pagination.has_more;
    updateCountInfo(result.pagination.total_files, result.pagination.total_folders);

    if (page === 1) {
        contentContainer.innerHTML = '';
        if (path !== 'root' && path !== '') contentContainer.appendChild(createBackButton());
    }

    result.data.forEach(item => {
        const itemEl = document.createElement('div');
        itemEl.dataset.rawName = item.name;
        if (item.can_edit) itemEl.dataset.canEdit = '1';
        if (item.can_delete) itemEl.dataset.canDelete = '1';
        const name = helpers.escapeHtml(item.name);

        // Lấy các chuỗi dịch tooltip theo ngôn ngữ hiện tại
        const tRename = helpers.getTrans('tooltip_rename', 'Đổi tên');
        const tDelete = helpers.getTrans('tooltip_delete', 'Xóa');
        const tCopyPath = helpers.getTrans('tooltip_copy_path', 'Sao chép đường dẫn');
        const tDownload = helpers.getTrans('tooltip_download', 'Tải xuống');
        const tPreview = helpers.getTrans('tooltip_preview', 'Xem trước');

        const manageButtons = (item.can_edit ? `<button class="bm-act-btn btn-rename-item" tooltip="${tRename}" flow="right"><i class="fa-solid fa-pencil"></i></button>` : '')
            + (item.can_delete ? `<button class="bm-act-btn btn-delete-item" tooltip="${tDelete}" flow="right"><i class="fa-solid fa-trash"></i></button>` : '');

        if (item.type === 'folder') {
            const folderText = helpers.getTrans('folder', 'Thư mục');
            itemEl.className = 'bm-item is-folder';
            itemEl.dataset.folderName = item.name;
            itemEl.innerHTML = `
                <div class="bm-item__checkbox"></div>
                <div class="bm-item__preview"><i class="fa-solid fa-folder bm-item__folder-icon"></i></div>
                <div class="bm-item__name">${name}</div>
                <div class="bm-item__type">${folderText}</div>
                <div class="bm-item__size">-</div>
                <div class="bm-item__date">${item.date || '-'}</div>
                <div class="bm-item__dim">${item.dim || '-'}</div>
                <div class="bm-item__actions">
                    ${manageButtons}
                </div>
            `;
        } else {
            const fileUrl = item.url;
            // URL chỉ để hiển thị: đổi theo phiên bản file. fileUrl (sao chép / chèn vào bài viết) giữ nguyên
            const viewUrl = `${fileUrl}?v=${item.ver}`;
            const safeUrl = helpers.escapeHtml(fileUrl);
            const safeViewUrl = helpers.escapeHtml(viewUrl);
            itemEl.className = `bm-item bm-item--file ${item.fileType === 'pdf' ? 'bm-item--pdf' : ''}`;
            itemEl.dataset.fileType = item.fileType;
            itemEl.dataset.fileUrl = fileUrl;
            itemEl.dataset.viewUrl = viewUrl;
            itemEl.dataset.fileName = item.name;
            if (item.uploader) itemEl.dataset.uploader = item.uploader;

            let previewHtml = `<i class="fa-solid fa-file"></i>`;
            if (item.fileType === 'image') previewHtml = `<img loading="lazy" decoding="async" src="${item.thumb ? helpers.escapeHtml(item.thumb) : safeViewUrl}" alt="${name}" class="bm-item__img" />`;
            else if (item.fileType === 'pdf') previewHtml = `<i class="fa-solid fa-file-pdf"></i>`;
            else if (item.fileType === 'video') previewHtml = `<i class="fa-solid fa-file-video"></i>`;
            else if (item.fileType === 'audio' || item.fileType === 'mp3') previewHtml = `<i class="fa-solid fa-file-audio"></i>`;

            itemEl.innerHTML = `
                <div class="bm-item__checkbox"></div>
                <div class="bm-item__preview">${previewHtml}</div>
                <div class="bm-item__name">${name}</div>
                <div class="bm-item__type">${item.ext || item.fileType}</div>
                <div class="bm-item__size">${item.size || '-'}</div>
                <div class="bm-item__date">${item.date || '-'}</div>
                <div class="bm-item__dim">${item.dim || '-'}</div>
                <div class="bm-item__actions">
                    <button class="bm-act-btn bm-act-btn--copy" tooltip="${tCopyPath}" flow="left" data-copy="${safeUrl}"><i class="fa-regular fa-copy"></i></button>
                    <a href="${safeUrl}" download="${name}" class="bm-act-btn" tooltip="${tDownload}" flow="left"><i class="fa-solid fa-download"></i></a>
                    <button class="bm-act-btn btn-preview-file" tooltip="${tPreview}" flow="left" data-url="${safeViewUrl}" data-name="${name}" data-type="${item.fileType}"><i class="fa-solid fa-eye"></i></button>
                    ${manageButtons}
                </div>
            `;
        }
        contentContainer.appendChild(itemEl);
    });

    toolbar.updateToolbarButtons();
};
