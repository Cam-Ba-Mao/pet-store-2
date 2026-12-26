import { state, config, mockData } from './01-config.js';
import { helpers } from './02-helpers.js';
import { filterSort } from './05-filter-sort.js';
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

export const updateCountInfo = (totalFiles = 0, totalFolders = 0) => {
    const infoSpan = document.getElementById("bm-subnav-info");
    if (!infoSpan) return;

    const currentLang = new URLSearchParams(window.location.search).get('lang') || 'vi';
    const langDict = (typeof LANG_DATA !== 'undefined' && LANG_DATA[currentLang]) 
        ? LANG_DATA[currentLang] 
        : (typeof LANG_DATA !== 'undefined' && LANG_DATA['vi'] ? LANG_DATA['vi'] : {});

    let template = langDict["info_count"] || "({files} File - {folders} Thư mục)";
    
    infoSpan.textContent = template
        .replace("{files}", totalFiles)
        .replace("{folders}", totalFolders);
};

export const renderItems = async (path, page = 1, append = false) => {
    const contentContainer = document.querySelector('#bm-view-container .bm-content');
    const scrollLoader = document.getElementById('bm-scroll-loader');
    if (!contentContainer || state.isLoading) return;

    state.isLoading = true;
    if (scrollLoader) scrollLoader.classList.add('is-active');

    if (page === 1) {
        renderBreadcrumb(path);
        if (!append) contentContainer.innerHTML = '';

        if (path !== 'root' && path !== '') {
            const backText = helpers.getTrans('back', 'Quay lại');
            const backBtn = document.createElement('div');
            backBtn.className = 'bm-item is-back-btn';
            backBtn.innerHTML = `
                <div class="bm-item__checkbox" style="visibility: hidden;"></div>
                <div class="bm-item__preview"><i class="fa-solid fa-arrow-left bm-item__back-icon"></i></div>
                <div class="bm-item__name">${backText}</div>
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
            contentContainer.appendChild(backBtn);
        }
    }

    let rawItems = [];
    let totalFiles = 0;
    let totalFolders = 0;

    if (window.bm_vars?.use_mock) {
        rawItems = mockData[path] ? [...mockData[path]] : [];
        state.hasMore = false;
        totalFolders = rawItems.filter(i => i.type === 'folder').length;
        totalFiles = rawItems.filter(i => i.type !== 'folder').length;
    } else {
        try {
            const csrfToken = config.getCsrfToken();
            const response = await fetch(`${window.bm_vars.api_url}?action=list&fldr=${encodeURIComponent(path)}&page=${page}&limit=${window.bm_vars.items_per_page}&type=${encodeURIComponent(state.typeFilter)}`, {
                method: 'GET',
                headers: { 'X-CSRF-TOKEN': csrfToken }
            });
            const result = await response.json();

            // 👇 BỔ SUNG ĐOẠN NÀY ĐỂ BÁO LỖI BASE_URL TRỰC QUAN 👇
            if (result.base_warning) {
                // 1. Hiển thị Toast thông báo lỗi
                helpers.showToast(result.base_warning, 'error', 10000);

                // 2. Tự động tạo Banner đỏ phía trên đầu giao diện để Dev thấy ngay
                let banner = document.getElementById('bm-config-warning-banner');
                if (!banner) {
                    banner = document.createElement('div');
                    banner.id = 'bm-config-warning-banner';
                    banner.style.cssText = "background: #dc3545; color: white; padding: 12px 20px; font-weight: 500; font-size: 14px; text-align: center; z-index: 9999; position: relative; margin-bottom: 1rem;";
                    const fileManagerEl = document.querySelector('.bm-file-manager');
                    if (fileManagerEl) fileManagerEl.prepend(banner);
                }
                banner.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${result.base_warning} <b>Hãy kiểm tra lại file config.php!</b>`;
            }
            // 👆 HẾT ĐOẠN BỔ SUNG 👆

            if (result.status === 'success') {
                rawItems = result.data || [];
                updateTrashCount(result.trash || 0);
                state.hasMore = result.pagination ? result.pagination.has_more : false;
                state.globalTotalFiles = result.pagination ? result.pagination.total_files : 0;
                state.globalTotalFolders = result.pagination ? result.pagination.total_folders : 0;
            } else {
                helpers.showToast(result.message || 'Lỗi tải dữ liệu!', 'error', 6000);
            }
        } catch (error) {
            console.error('Lỗi kết nối Server PHP:', error);
        }
    }

    const items = filterSort.sortItems(rawItems);

    if (page === 1) {
        updateCountInfo(totalFiles, totalFolders);
    }

    items.forEach(item => {
        const itemEl = document.createElement('div');
        itemEl.dataset.rawName = item.name;

        // Lấy các chuỗi dịch tooltip theo ngôn ngữ hiện tại
        const tRename = helpers.getTrans('tooltip_rename', 'Đổi tên');
        const tDelete = helpers.getTrans('tooltip_delete', 'Xóa');
        const tCopyPath = helpers.getTrans('tooltip_copy_path', 'Sao chép đường dẫn');
        const tDownload = helpers.getTrans('tooltip_download', 'Tải xuống');
        const tPreview = helpers.getTrans('tooltip_preview', 'Xem trước');

        if (item.type === 'folder') {
            const folderText = helpers.getTrans('folder', 'Thư mục');
            itemEl.className = 'bm-item is-folder';
            itemEl.dataset.folderName = item.name;
            itemEl.innerHTML = `
                <div class="bm-item__checkbox"></div>
                <div class="bm-item__preview"><i class="fa-solid fa-folder bm-item__folder-icon"></i></div>
                <div class="bm-item__name">${item.name}</div>
                <div class="bm-item__type">${folderText}</div>
                <div class="bm-item__size">-</div>
                <div class="bm-item__date">${item.date || '-'}</div>
                <div class="bm-item__dim">${item.dim || '-'}</div>
                <div class="bm-item__actions">
                    <button class="bm-act-btn btn-rename-item" tooltip="${tRename}" flow="right"><i class="fa-solid fa-pencil"></i></button>
                    <button class="bm-act-btn btn-delete-item" tooltip="${tDelete}" flow="right"><i class="fa-solid fa-trash"></i></button>
                </div>
            `;
        } else {
            const fullName = item.name.endsWith('.' + item.ext) || !item.ext ? item.name : `${item.name}.${item.ext}`;
            const fileUrl = item.url || '';
            // URL chỉ để hiển thị: đổi theo phiên bản file. fileUrl (sao chép / chèn vào bài viết) giữ nguyên
            const viewUrl = fileUrl && item.ver ? `${fileUrl}?v=${item.ver}` : fileUrl;
            itemEl.className = `bm-item bm-item--file ${item.fileType === 'pdf' ? 'bm-item--pdf' : ''}`;
            itemEl.dataset.fileType = item.fileType;
            itemEl.dataset.fileUrl = fileUrl;
            itemEl.dataset.viewUrl = viewUrl;
            itemEl.dataset.fileName = fullName;
            if (item.uploader) itemEl.dataset.uploader = item.uploader;

            let previewHtml = `<i class="fa-solid fa-file"></i>`;
            if (item.fileType === 'image') previewHtml = `<img loading="lazy" decoding="async" src="${item.thumb || viewUrl}" alt="${item.name}" class="bm-item__img" />`;
            else if (item.fileType === 'pdf') previewHtml = `<i class="fa-solid fa-file-pdf"></i>`;
            else if (item.fileType === 'video') previewHtml = `<i class="fa-solid fa-file-video"></i>`;
            else if (item.fileType === 'audio' || item.fileType === 'mp3') previewHtml = `<i class="fa-solid fa-file-audio"></i>`;

            itemEl.innerHTML = `
                <div class="bm-item__checkbox"></div>
                <div class="bm-item__preview">${previewHtml}</div>
                <div class="bm-item__name">${item.name}</div>
                <div class="bm-item__type">${item.ext || item.fileType}</div>
                <div class="bm-item__size">${item.size || '-'}</div>
                <div class="bm-item__date">${item.date || '-'}</div>
                <div class="bm-item__dim">${item.dim || '-'}</div>
                <div class="bm-item__actions">
                    <button class="bm-act-btn bm-act-btn--copy" tooltip="${tCopyPath}" flow="left" data-copy="${fileUrl}"><i class="fa-regular fa-copy"></i></button>
                    <a href="${fileUrl}" download="${fullName}" class="bm-act-btn" tooltip="${tDownload}" flow="left"><i class="fa-solid fa-download"></i></a>
                    <button class="bm-act-btn btn-preview-file" tooltip="${tPreview}" flow="left" data-url="${viewUrl}" data-name="${fullName}" data-type="${item.fileType}"><i class="fa-solid fa-eye"></i></button>
                    <button class="bm-act-btn btn-rename-item" tooltip="${tRename}" flow="right"><i class="fa-solid fa-pencil"></i></button>
                    <button class="bm-act-btn btn-delete-item" tooltip="${tDelete}" flow="right"><i class="fa-solid fa-trash"></i></button>
                </div>
            `;
        }
        contentContainer.appendChild(itemEl);
    });

    filterSort.applyCombinedFilter();
    toolbar.updateToolbarButtons();
    state.isLoading = false;
    if (scrollLoader) scrollLoader.classList.remove('is-active');
};

export const render = { renderBreadcrumb, updateCountInfo, renderItems };