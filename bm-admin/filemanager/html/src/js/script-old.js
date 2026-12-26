// Default configuration (fallback if bm_vars is not defined externally)
if (typeof bm_vars === 'undefined') {
    window.bm_vars = {
        csrf_token: 'abc',
        use_mock: false,
        items_per_page: 60,
        api_url: 'api.php'
    };
}

const getCsrfToken = () => bm_vars.csrf_token ?? '';

document.addEventListener("DOMContentLoaded", () => {
    const csrfToken = getCsrfToken();
    const viewContainer = document.getElementById("bm-view-container");
    // Thêm tham số editor bên cạnh fieldId
    const urlParams = new URLSearchParams(window.location.search);
    const fieldId = urlParams.get('field_id');
    const editorType = urlParams.get('editor'); // 👈 Lấy tham số editor=tinymce hoặc editor=ckeditor
    let currentPath = urlParams.get('fldr') || 'root';
   
    let targetItemForRename = null;
    let clipboard = null; // { type, source, sourceName }

    // Biến quản lý Infinite Scroll / Phân trang
    let currentPage = 1;
    let hasMore = true;
    let isLoading = false;

    // THÊM 2 BIẾN NÀY ĐỂ LƯU TỔNG SỐ LƯỢNG TỪ API
    let globalTotalFiles = 0;
    let globalTotalFolders = 0;

    // ==========================================
    // 🛠️ HELPER FUNCTIONS (GOM CHỨC NĂNG DÙNG CHUNG)
    // ==========================================
    const showToast = (title, type = 'info', duration = 3000) => {
        if (window.BMLib?.toast) {
            BMLib.toast({ type, title, duration, showProgress: true });
        }
    };

    const getFormattedDate = () => {
        const d = new Date();
        return `${String(d.getFullYear()).slice(-2)}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    // Hàm gọi API gom nhóm tập trung
    async function apiRequest(action, data = {}, params = {}) {
        const query = new URLSearchParams({ action, fldr: currentPath, ...params }).toString();
        const formData = new FormData();
        formData.append('csrf_token', csrfToken);
        Object.entries(data).forEach(([key, val]) => formData.append(key, val));

        try {
            const res = await fetch(`${bm_vars.api_url}?${query}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });
            return await res.json();
        } catch (err) {
            console.error(`Lỗi API [${action}]:`, err);
            return { status: 'error', message: 'Lỗi kết nối máy chủ!' };
        }
    }

    const getItems = (selector = ".bm-item:not(.is-back-btn)") => document.querySelectorAll(selector);

    // MAP LOẠI FILE CHUẨN WORDPRESS
    const fileTypeMap = {
        text: [
            'pdf', 'doc', 'docx', 'ppt', 'pptx', 'pps', 'ppsx', 
            'xls', 'xlsx', 'odt', 'key'
        ],
        image: ['jpg', 'jpeg', 'png', 'gif', 'ico', 'webp', 'avif'],
        archive: [], // WordPress mặc định không mở ZIP/RAR
        video: ['mp4', 'm4v', 'mov', 'wmv', 'avi', 'mpg', 'ogv', '3gp', '3g2'],
        audio: ['mp3', 'm4a', 'ogg', 'oga', 'wav', 'wma']
    };

    function detectFileType(ext) {
        ext = (ext || '').toLowerCase();
        for (const [type, exts] of Object.entries(fileTypeMap)) {
            if (exts.includes(ext)) return type;
        }
        return 'file';
    }

    // Helper duy trì tất cả query params hiện tại (như lang) và chỉ cập nhật param fldr
    function navigateToFolder(folderPath) {
        currentPath = folderPath || 'root';

        const url = new URL(window.location.href);
        if (folderPath && folderPath !== 'root') {
            url.searchParams.set('fldr', folderPath);
        } else {
            url.searchParams.delete('fldr');
        }
        // window.location.href = url.toString();

        window.history.pushState({ path: currentPath }, '', url.toString());

        // Reset về trang 1
        currentPage = 1;
        hasMore = true;
        renderItems(currentPath, 1, false);
    }

    // ==========================================
    // 1. SWITCH VIEW
    // ==========================================
    const btnGrid = document.getElementById("bm-view-grid");
    const btnList = document.getElementById("bm-view-list");
    const btnColumns = document.getElementById("bm-view-columns");
    const viewBtns = [btnGrid, btnList, btnColumns];

    function switchView(viewClass, activeBtn) {
        if (!viewContainer) return;
        viewContainer.className = "bm-view " + viewClass;
        viewBtns.forEach(btn => btn?.classList.remove("bm-btn--active"));
        activeBtn?.classList.add("bm-btn--active");
    }

    btnGrid?.addEventListener("click", () => switchView("bm-view-grid", btnGrid));
    btnList?.addEventListener("click", () => switchView("bm-view-list", btnList));
    btnColumns?.addEventListener("click", () => switchView("bm-view-columns", btnColumns));

    // ==========================================
    // 2. CHỌN ITEM / SELECT ALL / DELETE
    // ==========================================
    // ----------------------------------------------------
    // HÀM CẬP NHẬT TRẠNG THÁI ẨN/HIỆN CÁC NÚT TRÊN TOOLBAR
    // ----------------------------------------------------
    function updateToolbarButtons() {
        const activeCount = document.querySelectorAll(".bm-item.bm-is-tick").length;
        const btnDelete = document.getElementById("bm-btn-delete-selected");
        const btnCopy = document.getElementById("bm-btn-copy-selected");
        const btnCut = document.getElementById("bm-btn-cut-selected");
        const btnPaste = document.getElementById("bm-btn-paste-selected");

        // Nếu có chọn ít nhất 1 mục -> Hiện Delete, Copy, Cut
        const showBatchActions = activeCount > 0;
        if (btnDelete) btnDelete.style.display = showBatchActions ? "inline-flex" : "none";
        if (btnCopy) btnCopy.style.display = showBatchActions ? "inline-flex" : "none";
        if (btnCut) btnCut.style.display = showBatchActions ? "inline-flex" : "none";

        // Nếu bộ nhớ tạm (clipboard) có dữ liệu -> Hiện nút Dán
        if (btnPaste) {
            btnPaste.style.display = (clipboard && clipboard.sources.length > 0) ? "inline-flex" : "none";
        }
    }
   
    // ----------------------------------------------------
    // XỬ LÝ SỰ KIỆN CÁC NÚT TRÊN TOOLBAR
    // ----------------------------------------------------
    
    // Nút Chọn tất cả
    document.getElementById("bm-btn-select-all")?.addEventListener("click", () => {
        getItems().forEach(item => {
            if (item.style.display !== "none") item.classList.add("bm-is-tick");
        });
        updateToolbarButtons();
    });

    // Nút Bỏ chọn
    document.getElementById("bm-btn-deselect-all")?.addEventListener("click", () => {
        getItems().forEach(item => item.classList.remove("bm-is-tick"));
        updateToolbarButtons();
    });

    // Nút Copy các mục đã chọn
    document.getElementById("bm-btn-copy-selected")?.addEventListener("click", () => {
        const activeItems = document.querySelectorAll(".bm-item.bm-is-tick");
        if (activeItems.length === 0) return;

        clearCutStyle();
        const sources = Array.from(activeItems).map(item => {
            const rawName = item.dataset.rawName || item.dataset.folderName;
            return {
                source: (currentPath === 'root' || !currentPath) ? rawName : `${currentPath}/${rawName}`,
                name: rawName
            };
        });

        clipboard = { type: 'copy', sources };
        showToast(`Đã sao chép ${sources.length} mục vào bộ nhớ tạm`, 'info', 2000);
        updateToolbarButtons();
    });

    // Nút Cut (Di chuyển) các mục đã chọn
    document.getElementById("bm-btn-cut-selected")?.addEventListener("click", () => {
        const activeItems = document.querySelectorAll(".bm-item.bm-is-tick");
        if (activeItems.length === 0) return;

        clearCutStyle();
        const sources = Array.from(activeItems).map(item => {
            item.classList.add("is-cut");
            const rawName = item.dataset.rawName || item.dataset.folderName;
            return {
                source: (currentPath === 'root' || !currentPath) ? rawName : `${currentPath}/${rawName}`,
                name: rawName
            };
        });

        clipboard = { type: 'cut', sources };
        showToast(`Đã cắt ${sources.length} mục vào bộ nhớ tạm`, 'info', 2000);
        updateToolbarButtons();
    });

    // Nút Dán các mục từ Toolbar
    document.getElementById("bm-btn-paste-selected")?.addEventListener("click", async () => {
        if (!clipboard || !clipboard.sources || clipboard.sources.length === 0) return;

        let successCount = 0;
        for (const item of clipboard.sources) {
            const result = await apiRequest('paste', {
                source: item.source,
                type: clipboard.type,
                target_fldr: currentPath
            });
            if (result.status === 'success') successCount++;
        }

        showToast(`Đã dán thành công ${successCount}/${clipboard.sources.length} mục!`, 'success');
        clipboard = null;
        clearCutStyle();
        renderItems(currentPath);
        updateToolbarButtons();
    });

    document.getElementById("bm-btn-delete-selected")?.addEventListener("click", async () => {
        const activeItems = document.querySelectorAll(".bm-item.bm-is-tick");
        if (activeItems.length === 0) return;

        if (confirm(`Bạn có chắc chắn muốn xóa ${activeItems.length} mục đã chọn?`)) {
            const itemNames = Array.from(activeItems).map(item => item.dataset.rawName).filter(Boolean);

            if (bm_vars.use_mock) {
                activeItems.forEach(item => item.remove());
                updateToolbarButtons();
                showToast('Xóa các mục đã chọn (Mock)!', 'success');
                return;
            }

            let successCount = 0;
            for (const name of itemNames) {
                const res = await apiRequest('delete', { name });
                if (res.status === 'success') successCount++;
            }
            showToast(`Đã xóa ${successCount} mục!`, 'success');
            renderItems(currentPath);
        }
    });

    // ==========================================
    // 3. FILTER & SEARCH
    // ==========================================
    const filterInput = document.querySelector(".bm-input");
    const filterTypeBtns = document.querySelectorAll("#bm-filter-type-group .bm-btn");
    const btnFilterAll = document.getElementById("bm-btn-filter-all");
    let activeFileType = "all";

    function applyCombinedFilter() {
        const keyword = filterInput ? filterInput.value.toLowerCase().trim() : "";

        // ĐẾM CÁC MỤC ĐANG HIỂN THỊ SAU KHI LỌC
        let visibleFiles = 0, visibleFolders = 0;
        getItems().forEach((item) => {
            const nameText = item.querySelector(".bm-item__name")?.textContent.toLowerCase() || "";
            const matchesName = nameText.includes(keyword);

            let matchesType = false;
            if (activeFileType === "all") {
                matchesType = true;
            } else if (!item.classList.contains("is-folder")) {
                const itemType = (item.dataset.fileType || "").toLowerCase();
                const itemExt = (item.querySelector(".bm-item__type")?.textContent || "").toLowerCase();
                const allowedFormats = fileTypeMap[activeFileType] || [];
                matchesType = allowedFormats.includes(itemType) || allowedFormats.includes(itemExt);
            }

            const isVisible = matchesName && matchesType;
            item.style.display = isVisible ? "" : "none";

            // Đếm trực tiếp tại đây
            if (isVisible) {
                item.classList.contains("is-folder") ? visibleFolders++ : visibleFiles++;
            }
        });

        updateToolbarButtons();

        // CẬP NHẬT THÔNG TIN ĐẾM
        if (keyword !== "" || activeFileType !== "all") {
            // Nếu ĐANG TÌM KIẾM/LỌC -> Hiển thị số lượng các phần tử đang khớp trên màn hình
            const infoSpan = document.getElementById("bm-subnav-info");
            if (infoSpan) {
                const currentLang = new URLSearchParams(window.location.search).get('lang') || 'vi';
                const langDict = (typeof LANG_DATA !== 'undefined' && LANG_DATA[currentLang]) ? LANG_DATA[currentLang] : {};
                let template = langDict["info_count"] || "({files} File - {folders} Thư mục)";
                
                infoSpan.textContent = template
                    .replace("{files}", visibleFiles)
                    .replace("{folders}", visibleFolders);
            }
        } else {
            // Nếu ĐÃ XÓA TÌM KIẾM (quay về mặc định) -> Gọi lại hàm hiển thị tổng gốc từ API
            updateCountInfo(globalTotalFiles, globalTotalFolders);
        }
    }

    filterInput?.addEventListener("keyup", applyCombinedFilter);

    filterTypeBtns.forEach((btn) => {
        btn.addEventListener("click", () => {
            if (btn.classList.contains("bm-btn--active")) {
                btn.classList.remove("bm-btn--active");
                activeFileType = "all";
            } else {
                filterTypeBtns.forEach((b) => b.classList.remove("bm-btn--active"));
                btn.classList.add("bm-btn--active");
                activeFileType = btn.dataset.filter;
            }
            applyCombinedFilter();
        });
    });

    btnFilterAll?.addEventListener("click", () => {
        activeFileType = "all";
        if (filterInput) filterInput.value = "";
        filterTypeBtns.forEach((b) => b.classList.remove("bm-btn--active"));
        applyCombinedFilter();
    });

    // ==========================================
    // 4. SORT LOGIC
    // ==========================================
    function parseSizeToBytes(sizeStr) {
        if (!sizeStr || sizeStr === '-' || sizeStr === '0') return 0;
        const [valStr, unit] = sizeStr.trim().split(/\s+/);
        const val = parseFloat(valStr) || 0;
        const units = { KB: 1024, MB: 1024 ** 2, GB: 1024 ** 3, TB: 1024 ** 4 };
        return val * (units[unit?.toUpperCase()] || 1);
    }

    let currentSortField = 'name';
    let currentSortOrder = 'asc';

    function sortItems(items) {
        return items.sort((a, b) => {
            if (a.type === 'folder' && b.type !== 'folder') return -1;
            if (a.type !== 'folder' && b.type === 'folder') return 1;

            let valA, valB;
            switch (currentSortField) {
                case 'name':
                    valA = (a.name || '').toLowerCase();
                    valB = (b.name || '').toLowerCase();
                    return currentSortOrder === 'asc' 
                        ? valA.localeCompare(valB, 'vi', { sensitivity: 'base' })
                        : valB.localeCompare(valA, 'vi', { sensitivity: 'base' });
                case 'date':
                    return currentSortOrder === 'asc' 
                        ? (a.date || '').localeCompare(b.date || '')
                        : (b.date || '').localeCompare(a.date || '');
                case 'size':
                    valA = parseSizeToBytes(a.size);
                    valB = parseSizeToBytes(b.size);
                    return currentSortOrder === 'asc' ? valA - valB : valB - valA;
                case 'fileType':
                    valA = (a.ext || a.fileType || a.type || '').toLowerCase();
                    valB = (b.ext || b.fileType || b.type || '').toLowerCase();
                    return currentSortOrder === 'asc' 
                        ? valA.localeCompare(valB, 'vi', { sensitivity: 'base' })
                        : valB.localeCompare(valA, 'vi', { sensitivity: 'base' });
                default: return 0;
            }
        });
    }

    function initSortEvents() {
        const sortMenu = document.querySelector('.bm-sort .bm-dropdown-menu');
        if (!sortMenu) return;

        const sortItemsList = sortMenu.querySelectorAll('.sorter');
        sortItemsList.forEach((item) => {
            item.addEventListener('click', (e) => {
                e.stopPropagation();
                let field = 'name';
                if (item.classList.contains('sort-date')) field = 'date';
                else if (item.classList.contains('sort-size')) field = 'size';
                else if (item.classList.contains('sort-extension')) field = 'fileType';

                if (currentSortField === field) {
                    currentSortOrder = currentSortOrder === 'asc' ? 'desc' : 'asc';
                } else {
                    currentSortField = field;
                    currentSortOrder = 'asc';
                }

                sortItemsList.forEach((el) => {
                    const icon = el.querySelector('i');
                    if (el === item) {
                        el.classList.add('active');
                        if (icon) icon.className = currentSortOrder === 'asc' ? 'fa-solid fa-caret-up' : 'fa-solid fa-caret-down';
                    } else {
                        el.classList.remove('active');
                        if (icon) icon.className = 'fa-solid fa-caret-down';
                    }
                });
                renderItems(currentPath);
            });
        });
    }
    initSortEvents();

    // ==========================================
    // 5. MOCK DATA & RENDER ITEMS
    // ==========================================
    const mockData = {
        'root': [
            { type: 'folder', name: 'post_category', date: '26-06-29' },
            { type: 'folder', name: 'post', date: '26-07-17' },
            { type: 'folder', name: 'page', date: '26-08-10' },
            { type: 'file', fileType: 'pdf', name: 'tap-san-q2-2025-cai-toi-ban-sac-ca-nhan', size: '3 MB', date: '26-08-10', url: './uploads/tap-san-q2-2025-cai-toi-ban-sac-ca-nhan.pdf' },
            { type: 'file', fileType: 'image', name: 'no-thumbnail', ext: 'png', size: '1 KB', date: '26-07-01', dim: '800x600', url: './uploads/no-thumbnail.png' },
            { type: 'file', fileType: 'image', name: 'logo', ext: 'png', size: '3 KB', date: '26-07-01', dim: '500x200', url: './uploads/logo.png' },
            { type: 'file', fileType: 'image', name: 'bang-ten-cho-cho-meo', ext: 'webp', size: '3 KB', date: '26-07-01', dim: '500x200', url: './uploads/bang-ten-cho-cho-meo.webp' },
            { type: 'file', fileType: 'video', name: 'pm-puppies', ext: 'mp4', size: '15 MB', date: '26-08-12', url: './uploads/pm-puppies.mp4' },
            { type: 'file', fileType: 'video', name: 'pm-bird', ext: 'mp4', size: '15 MB', date: '26-08-12', url: './uploads/pm-bird.mp4' },
            { type: 'file', fileType: 'audio', name: 'start', ext: 'mp3', size: '15 MB', date: '26-08-12', url: './uploads/start.mp3' },
        ],
        'post_category': [
            { type: 'file', fileType: 'image', name: 'category-thumb', ext: 'jpg', size: '12 KB', date: '26-08-01', url: './uploads/logo.png' }
        ]
    };

    // Hàm render items (Hỗ trợ Append khi cuộn)
    async function renderItems(path, page = 1, append = false) {
        const contentContainer = document.querySelector('#bm-view-container .bm-content');
        const scrollLoader = document.getElementById('bm-scroll-loader');
        if (!contentContainer || isLoading) return;

        isLoading = true;

        // Hiển thị loader khi bắt đầu gọi API
        if (scrollLoader) scrollLoader.classList.add('is-active');
        
        // Nút quay lại chỉ hiển thị ở trang 1
        if (page === 1) {
            renderBreadcrumb(path);
            if (!append) contentContainer.innerHTML = '';

            if (path !== 'root' && path !== '') {
                const backBtn = document.createElement('div');
                backBtn.className = 'bm-item is-back-btn';
                backBtn.innerHTML = `
                    <div class="bm-item__checkbox" style="visibility: hidden;"></div>
                    <div class="bm-item__preview"><i class="fa-solid fa-arrow-left bm-item__back-icon"></i></div>
                    <div class="bm-item__name">Quay lại</div>
                    <div class="bm-item__type">-</div><div class="bm-item__size">-</div>
                    <div class="bm-item__date">-</div><div class="bm-item__dim">-</div>
                    <div class="bm-item__actions"></div>
                `;
                backBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const parts = currentPath.split('/').filter(Boolean);
                    parts.pop();
                    navigateToFolder(parts.join('/'));
                });
                contentContainer.appendChild(backBtn);
            }
        }

        let rawItems = [];
        let totalFiles = 0;
        let totalFolders = 0;

        if (bm_vars.use_mock) {
            // Mock data trả về toàn bộ
            rawItems = mockData[path] ? [...mockData[path]] : [];
            hasMore = false;

            // Đếm trực tiếp trên mockData
            totalFolders = rawItems.filter(i => i.type === 'folder').length;
            totalFiles = rawItems.filter(i => i.type !== 'folder').length;
        } else {
            try {
                const response = await fetch(`${bm_vars.api_url}?action=list&fldr=${encodeURIComponent(path)}&page=${page}&limit=${bm_vars.items_per_page}`, {
                    method: 'GET',
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                });
                const result = await response.json();
   
                if (result.status === 'success') {
                    rawItems = result.data || [];
                    hasMore = result.pagination ? result.pagination.has_more : false;

                    // Cập nhật vào biến toàn cục
                    globalTotalFiles = result.pagination ? result.pagination.total_files : 0;
                    globalTotalFolders = result.pagination ? result.pagination.total_folders : 0;
                } else {
                    showToast(result.message || 'Lỗi tải dữ liệu!', 'error', 6000);
                }
            } catch (error) {
                console.error('Lỗi kết nối Server PHP:', error);
            }
        }

        const items = sortItems(rawItems);

        // Cập nhật tổng số lượng ngay ở lần tải trang đầu tiên (page === 1)
        if (page === 1) {
            updateCountInfo(totalFiles, totalFolders);
        }

        // Render danh sách items
        items.forEach(item => {
            const itemEl = document.createElement('div');
            itemEl.dataset.rawName = item.name;

            if (item.type === 'folder') {
                itemEl.className = 'bm-item is-folder';
                itemEl.dataset.folderName = item.name;
                itemEl.innerHTML = `
                    <div class="bm-item__checkbox"></div>
                    <div class="bm-item__preview"><i class="fa-solid fa-folder bm-item__folder-icon"></i></div>
                    <div class="bm-item__name">${item.name}</div>
                    <div class="bm-item__type">Thư mục</div>
                    <div class="bm-item__size">-</div>
                    <div class="bm-item__date">${item.date || '-'}</div>
                    <div class="bm-item__dim">${item.dim || '-'}</div>
                    <div class="bm-item__actions">
                        <button class="bm-act-btn btn-rename-item" tooltip="Đổi tên" flow="right"><i class="fa-solid fa-pencil"></i></button>
                        <button class="bm-act-btn btn-delete-item" tooltip="Xóa" flow="right"><i class="fa-solid fa-trash"></i></button>
                    </div>
                `;
            } else {
                const fullName = item.name.endsWith('.' + item.ext) || !item.ext ? item.name : `${item.name}.${item.ext}`;
                const fileUrl = item.url || '';
                itemEl.className = `bm-item bm-item--file ${item.fileType === 'pdf' ? 'bm-item--pdf' : ''}`;
                itemEl.dataset.fileType = item.fileType;
                itemEl.dataset.fileUrl = fileUrl;
                itemEl.dataset.fileName = fullName;

                let previewHtml = `<i class="fa-solid fa-file"></i>`;
                if (item.fileType === 'image') previewHtml = `<img src="${fileUrl}" alt="${item.name}" class="bm-item__img" />`;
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
                        <button class="bm-act-btn bm-act-btn--copy" tooltip="Sao chép đường dẫn" flow="left" data-copy="${fileUrl}"><i class="fa-regular fa-copy"></i></button>
                        <a href="${fileUrl}" download="${fullName}" class="bm-act-btn" tooltip="Tải xuống" flow="left"><i class="fa-solid fa-download"></i></a>
                        <button class="bm-act-btn btn-preview-file" tooltip="Xem trước" flow="left" data-url="${fileUrl}" data-name="${fullName}" data-type="${item.fileType}"><i class="fa-solid fa-eye"></i></button>
                        <button class="bm-act-btn btn-rename-item" tooltip="Đổi tên" flow="right"><i class="fa-solid fa-pencil"></i></button>
                        <button class="bm-act-btn btn-delete-item" tooltip="Xóa" flow="right"><i class="fa-solid fa-trash"></i></button>
                    </div>
                `;
            }
            contentContainer.appendChild(itemEl);
        });

        applyCombinedFilter();
        updateToolbarButtons();
        // Tắt loading sau khi render thành công
        isLoading = false;
        if (scrollLoader) scrollLoader.classList.remove('is-active');
    }

    async function openFileModal(name, type, url) {
        const titleEl = document.getElementById('modalFileTitle');
        const bodyEl = document.getElementById('modalFileBody');
        if (!titleEl || !bodyEl) return;

        titleEl.textContent = name;
        bodyEl.innerHTML = 'Đang tải nội dung...';

        if (type === 'image') bodyEl.innerHTML = `<img src="${url}" alt="${name}" style="max-width: 100%; max-height: 70vh; object-fit: contain;" />`;
        else if (type === 'pdf') bodyEl.innerHTML = `<iframe src="${url}" style="width: 100%; height: 600px; border: none;"></iframe>`;
        else if (type === 'video') bodyEl.innerHTML = `<video src="${url}" controls autoplay style="max-width: 100%; max-height: 70vh;"></video>`;
        else if (type === 'audio' || type === 'mp3') bodyEl.innerHTML = `<audio src="${url}" controls autoplay style="width: 100%; margin: 20px 0;"></audio>`;
        else {
            bodyEl.innerHTML = `<p>Không hỗ trợ đọc nội dung file.</p>`;
        }

        BMLib.modal('modalFilePreview', { 
            show: true, 
            position: 'center', 
            animation: 'fade' ,
            backdrop: 'static', 
            onClose: () => { 
                // Khi ẩn modal preview thì xả content để tắt âm thanh/video
                document.getElementById('modalFileBody').innerHTML = '';
            }
        });
    }

    async function deleteItem(name) {
        if (!confirm(`Bạn có chắc chắn muốn xóa "${name}"?`)) return;

        if (bm_vars.use_mock) {
            if (mockData[currentPath]) mockData[currentPath] = mockData[currentPath].filter(i => i.name !== name);
            renderItems(currentPath);
            showToast('Xóa thành công (Mock)!', 'success');
            return;
        }

        const result = await apiRequest('delete', { name });
        if (result.status === 'success') {
            showToast('Đã xóa thành công!', 'success');
            renderItems(currentPath);
        } else {
            showToast(result.message || 'Xóa thất bại!', 'error', 6000);
        }
    }

    // ==========================================
    // 6. EVENT DELEGATION CONTAINER CHÍNH
    // ==========================================
    if (viewContainer) {
        viewContainer.addEventListener('scroll', () => {
            if (isLoading || !hasMore) return;

            // Bắt khoảng cách cách đáy 150px
            const scrollTop = viewContainer.scrollTop;
            const scrollHeight = viewContainer.scrollHeight;
            const clientHeight = viewContainer.clientHeight;

            if (scrollTop + clientHeight >= scrollHeight - 150) {
                currentPage++;
                renderItems(currentPath, currentPage, true);
            }
        });

        viewContainer.addEventListener('click', function (e) {
            const checkbox = e.target.closest('.bm-item__checkbox');
            if (checkbox) {
                e.stopPropagation();
                const item = checkbox.closest('.bm-item');
                if (item && !item.classList.contains('is-back-btn')) {
                    item.classList.toggle('bm-is-tick');
                    updateToolbarButtons();
                }
                return;
            }

            const copyBtn = e.target.closest('.bm-act-btn--copy');
            if (copyBtn) {
                e.stopPropagation();
                const textToCopy = copyBtn.getAttribute('data-copy');
                if (textToCopy && window.BMLib) {
                    BMLib.copyToClipboard(textToCopy);
                    showToast('Đã sao chép đường dẫn!', 'info', 2000);
                }
                return;
            }

            const previewBtn = e.target.closest('.btn-preview-file');
            if (previewBtn) {
                e.stopPropagation();
                openFileModal(
                    previewBtn.dataset.name || 'Xem trước File',
                    previewBtn.dataset.type, 
                    previewBtn.dataset.url,
                    previewBtn.closest('.bm-item')?.dataset.rawName
                );
                return;
            }

            const renameBtn = e.target.closest('.btn-rename-item');
            if (renameBtn) {
                e.stopPropagation();
                const item = renameBtn.closest('.bm-item');
                if (!item) return;

                targetItemForRename = item;
                const inputRename = document.getElementById("modalRenameItem")?.querySelector(".input-rename");
                if (inputRename) inputRename.value = item.dataset.rawName || '';

                if (window.BMLib) {
                    BMLib.modal('modalRenameItem', { show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true });
                }
                return;
            }

            const deleteBtn = e.target.closest('.btn-delete-item');
            if (deleteBtn) {
                e.stopPropagation();
                const rawName = deleteBtn.closest('.bm-item')?.dataset.rawName;
                if (rawName) deleteItem(rawName);
                return;
            }

            if (e.target.closest('.bm-act-btn')) return;

            const item = e.target.closest('.bm-item');
            if (!item) return;

            if (item.classList.contains('is-folder')) {
                const folderName = item.dataset.folderName;
                // Nếu ở root thì path mới là folderName, nếu ở thư mục con thì cộng dồn path
                const targetPath = (currentPath === 'root' || !currentPath) 
                    ? folderName 
                    : `${currentPath}/${folderName}`;
                    
                navigateToFolder(targetPath);
            } else {
                // ----------------------------------------------------
                // XỬ LÝ CHỌN FILE HOẶC XEM TRƯỚC
                // ----------------------------------------------------
                const fileUrl = item.dataset.fileUrl;

                // Lấy tham số CKEditorFuncNum từ URL
                const funcNum = urlParams.get('CKEditorFuncNum');

                // ----------------------------------------------------
                // TRƯỜNG HỢP 1: TRẢ VỀ CHO CKEDITOR (v4 / v5)
                // ----------------------------------------------------
                if (editorType === 'ckeditor' || funcNum) {
                    // CKEditor 4
                    if (funcNum) {
                        const ckEditorObj = (window.opener && window.opener.CKEDITOR) 
                                        || (window.parent && window.parent.CKEDITOR);

                        if (ckEditorObj) {
                            // Gọi hàm trả URL về cho CKEditor
                            ckEditorObj.tools.callFunction(funcNum, fileUrl);
                            
                            // Đóng Popup hoặc Fancybox Modal
                            if (window.opener) {
                                window.close();
                            } else if (window.parent && window.parent.Fancybox) {
                                window.parent.Fancybox.close();
                            }
                            return;
                        }
                    }

                    // CKEditor 5 (Truyền message qua Opener / Parent)
                    const targetWin = window.opener || window.parent;
                    if (targetWin) {
                        targetWin.postMessage({
                            source: 'bm-filemanager',
                            action: 'select_file',
                            url: fileUrl
                        }, '*');
                        if (window.opener) window.close();
                        return;
                    }
                }

                // ----------------------------------------------------
                // TRƯỜNG HỢP 2: TRẢ VỀ CHO TINYMCE (v4 / v5 / v6 / v7)
                // ----------------------------------------------------
                if (editorType === 'tinymce') {
                    const targetWin = window.opener || window.parent;

                    if (targetWin) {
                        // 1. Nếu có hàm responsive_filemanager_callback, truyền trực tiếp fileUrl vào
                        if (typeof targetWin.responsive_filemanager_callback === 'function') {
                            targetWin.responsive_filemanager_callback(fileUrl);
                            return;
                        }

                        // 2. Gửi qua postMessage (nếu dùng iframe/popup tiêu chuẩn TinyMCE)
                        targetWin.postMessage({
                            mceAction: 'insert',
                            content: fileUrl,
                            alt: item.dataset.fileName || ''
                        }, '*');

                        if (window.opener) window.close();
                        return;
                    }
                }
                
                // TRƯỜNG HỢP 3: TRẢ VỀ CHO CUSTOM FIELD (Nút chọn ảnh đơn)
                if (fieldId && window.parent) {
                    const targetInput = window.parent.document.getElementById(fieldId);
                    if (targetInput) {
                        targetInput.value = fileUrl;
                        
                        // Bắn sự kiện change cho input
                        targetInput.dispatchEvent(new Event('change', { bubbles: true }));

                        // Gọi hàm callback nếu trang mẹ có định nghĩa
                        if (typeof window.parent.responsive_filemanager_callback === 'function') {
                            window.parent.responsive_filemanager_callback(fieldId);
                        } else if (window.parent.BMLib && window.parent.BMLib.modal) {
                            // Tự đóng BMLib modal ở trang mẹ
                            window.parent.BMLib.modal('bm-filemanager-modal', 'hide');
                        }
                    }

                    // Đóng Fancybox nếu dùng Fancybox
                    if (window.parent.jQuery && window.parent.jQuery.fancybox) {
                        window.parent.jQuery.fancybox.close();
                    }
                    return;
                }

                // ----------------------------------------------------
                // TRƯỜNG HỢP MẶC ĐỊNH: Mở Modal Preview File
                // ----------------------------------------------------
                openFileModal(
                    item.dataset.fileName || 'Xem trước File',
                    item.dataset.fileType, 
                    fileUrl,
                    item.closest('.bm-item')?.dataset.rawName
                );
            }
        });
    }

    // ==========================================
    // 7. MODALS: TẠO FOLDER & ĐỔI TÊN
    // ==========================================
    document.addEventListener('click', function(event) {
        if (event.target.closest(".bm-btn-copyright") && window.BMLib) BMLib.modal('modalCopyright', { show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true });
        if (event.target.closest(".bm-btn-refresh")) location.reload();
        if (event.target.closest(".bm-btn-create-folder")) {
            BMLib.modal('modalEnterFolderName', {
                show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true,
                onClose: () => document.querySelector(".input-folder-name").value = ""
            });
        }
    });

    const modalFolderEl = document.getElementById("modalEnterFolderName");
    if (modalFolderEl) {
        const inputName = modalFolderEl.querySelector(".input-folder-name");
        const btnCancel = modalFolderEl.querySelector(".bm-modal-footer button:nth-child(1)");
        const btnOk = modalFolderEl.querySelector(".bm-modal-footer button:nth-child(2)");

        btnCancel?.addEventListener("click", () => {
            if (inputName) inputName.value = "";
            BMLib.modal("modalEnterFolderName", "hide");
        });

        btnOk?.addEventListener("click", () => {
            const folderName = inputName?.value.trim();
            if (!folderName) {
                showToast("Vui lòng nhập tên thư mục!", "warning");
                inputName?.focus();
                return;
            }
            document.dispatchEvent(new CustomEvent("folderCreated", { detail: { folderName } }));
            if (inputName) inputName.value = "";
            BMLib.modal("modalEnterFolderName", "hide");
        });

        inputName?.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                btnOk?.click();
            }
        });
    }

    document.addEventListener("folderCreated", async (e) => {
        const { folderName } = e.detail;
        
        if (bm_vars.use_mock) {
            if (!mockData[currentPath]) mockData[currentPath] = [];
            mockData[currentPath].unshift({ type: 'folder', name: folderName, date: getFormattedDate() });
            renderItems(currentPath);
            showToast('Tạo thư mục thành công!', 'success');
            return;
        }

        const result = await apiRequest('create_folder', { name: folderName });
        if (result.status === 'success') {
            renderItems(currentPath);
            showToast('Tạo thư mục thành công!', 'success');
        } else {
            showToast(result.message || 'Tạo thư mục thất bại!', 'error', 6000);
        }
    });

    const modalRenameEl = document.getElementById("modalRenameItem");
    if (modalRenameEl) {
        const inputRename = modalRenameEl.querySelector(".input-rename");
        const btnCancel = modalRenameEl.querySelector(".btn-cancel");
        const btnOk = modalRenameEl.querySelector(".btn-ok");

        btnCancel?.addEventListener("click", () => {
            BMLib.modal("modalRenameItem", "hide");
            targetItemForRename = null;
        });

        // Thêm logic xử lý nối extension gốc nếu là File trong handleRenameConfirm:
        const handleRenameConfirm = async () => {
            let newName = inputRename?.value.trim();
            if (!newName || !targetItemForRename) return;

            const oldRawName = targetItemForRename.dataset.rawName;
            const isFolder = targetItemForRename.classList.contains('is-folder');

            // Nếu là file và người dùng lỡ xóa mất đuôi file gốc, tự động bù lại đuôi gốc cho họ
            if (!isFolder && oldRawName.includes('.')) {
                const oldExt = oldRawName.split('.').pop();
                if (!newName.toLowerCase().endsWith('.' + oldExt.toLowerCase())) {
                    newName = `${newName}.${oldExt}`;
                }
            }

            if (bm_vars.use_mock) {
                const itemsList = mockData[currentPath] || [];
                const itemObj = itemsList.find(i => i.name === oldRawName);
                if (itemObj) {
                    itemObj.name = newName;
                    if (itemObj.type === 'folder' && mockData[oldRawName]) {
                        mockData[newName] = mockData[oldRawName];
                        delete mockData[oldRawName];
                    }
                }
                renderItems(currentPath);
            } else {
                const result = await apiRequest('rename', { oldName: oldRawName, newName });
                if (result.status === 'success') renderItems(currentPath);
                else showToast(result.message || 'Đổi tên thất bại!', 'error', 6000);
            }

            BMLib.modal("modalRenameItem", "hide");
            targetItemForRename = null;
        };

        btnOk?.addEventListener("click", handleRenameConfirm);
        inputRename?.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                handleRenameConfirm();
            }
        });
    }

    // ==========================================
    // 8. LOGIC MODAL TẢI LÊN (UPLOAD)
    // ==========================================
    const btnUploadTrigger = document.querySelector(".bm-toolbar__left .bm-btn--primary");
    const btnBackFiles = document.getElementById("bmBtnBackFiles");

    btnUploadTrigger?.addEventListener("click", () => window.BMLib && BMLib.modal("modalUpload", { show: true, animation: "fade", position: "center", backdrop: "static", keyboard: true }));
    btnBackFiles?.addEventListener("click", () => window.BMLib && BMLib.modal("modalUpload", "hide"));

    const fileInput = document.getElementById("bmFileInput");
    const dropzone = document.getElementById("bmDropzone");
    const fileListContainer = document.getElementById("bmFileList");
    const btnStartUpload = document.getElementById("bmBtnStartUpload");
    const progressTotalContainer = document.getElementById("bmUploadProgressTotal");
    const totalProgressBar = document.getElementById("bmTotalProgressBar");
    const totalPercentText = document.getElementById("bmTotalPercent");

    let pendingFiles = [];
    let isUploading = false;

    function renderPendingFiles() {
        if (!fileListContainer) return;
        fileListContainer.innerHTML = "";

        pendingFiles.forEach((itemObj, index) => {
            const item = document.createElement("div");
            item.className = "bm-upload-file-item";
            const sizeKb = (itemObj.file.size / 1024).toFixed(1) + " KB";
            item.innerHTML = `
                <div class="file-main-info">
                    <span class="file-name">${itemObj.file.name}</span>
                    <span class="file-size">${sizeKb}</span>
                    <span class="file-status">${itemObj.status}</span>
                    ${!isUploading && itemObj.progress === 0 ? `<button type="button" class="file-remove" data-index="${index}"><i class="fa-solid fa-xmark"></i></button>` : ''}
                </div>
                <div class="file-progress-bg">
                    <div class="file-progress-fill" id="file-progress-${index}" style="width: ${itemObj.progress || 0}%;"></div>
                </div>
            `;
            fileListContainer.appendChild(item);
        });
    }

    const addFilesToPending = (files) => {
        files.forEach(file => pendingFiles.push({ file, progress: 0, status: 'Chờ upload' }));
        renderPendingFiles();
    };

    fileInput?.addEventListener("change", (e) => {
        addFilesToPending(Array.from(e.target.files || []));
        fileInput.value = "";
    });

    dropzone?.addEventListener("dragover", (e) => { e.preventDefault(); dropzone.classList.add("drag-over"); });
    dropzone?.addEventListener("dragleave", () => dropzone.classList.remove("drag-over"));
    dropzone?.addEventListener("drop", (e) => {
        e.preventDefault();
        dropzone.classList.remove("drag-over");
        addFilesToPending(Array.from(e.dataTransfer.files || []));
    });

    fileListContainer?.addEventListener("click", (e) => {
        const removeBtn = e.target.closest(".file-remove");
        if (removeBtn && !isUploading) {
            pendingFiles.splice(parseInt(removeBtn.dataset.index, 10), 1);
            renderPendingFiles();
        }
    });

    // Thêm vào đầu sự kiện click btnStartUpload
    if (totalProgressBar) totalProgressBar.style.width = '0%';
    if (totalPercentText) totalPercentText.textContent = '0%';

    btnStartUpload?.addEventListener("click", async () => {
        const filesToUpload = pendingFiles.filter(f => f.progress < 100);
        if (filesToUpload.length === 0) {
            showToast("Vui lòng chọn ít nhất một file để upload!", "warning");
            return;
        }

        isUploading = true;
        btnStartUpload.disabled = true;
        if (progressTotalContainer) progressTotalContainer.style.display = "block";

        if (bm_vars.use_mock) {
            let completedCount = 0;
            filesToUpload.forEach((itemObj) => {
                itemObj.status = "Đang tải lên...";
                renderPendingFiles();

                let currentProgress = 0;
                const interval = setInterval(() => {
                    currentProgress += Math.floor(Math.random() * 15) + 5;
                    if (currentProgress >= 100) {
                        currentProgress = 100;
                        clearInterval(interval);
                        itemObj.progress = 100;
                        itemObj.status = "Hoàn tất";
                        completedCount++;

                        const ext = itemObj.file.name.split('.').pop().toLowerCase();
                        if (!mockData[currentPath]) mockData[currentPath] = [];
                        mockData[currentPath].unshift({
                            type: 'file',
                            fileType: detectFileType(ext),
                            name: itemObj.file.name.replace(/\.[^/.]+$/, ""),
                            ext: ext,
                            size: (itemObj.file.size / 1024).toFixed(0) + " KB",
                            date: getFormattedDate(),
                            url: URL.createObjectURL(itemObj.file)
                        });

                        renderItems(currentPath);

                        if (completedCount === filesToUpload.length) {
                            isUploading = false;
                            btnStartUpload.disabled = false;
                            showToast("Tất cả file đã tải lên thành công!", 'success', 2500);
                        }
                    } else {
                        itemObj.progress = currentProgress;
                    }

                    renderPendingFiles();
                    updateOverallProgress();
                }, 200);
            });
            return;
        }

        const formData = new FormData();
        formData.append('csrf_token', csrfToken);
        formData.append('fldr', currentPath);
        filesToUpload.forEach(itemObj => {
            formData.append('files[]', itemObj.file);
            itemObj.status = "Đang tải lên...";
        });
        renderPendingFiles();

        const xhr = new XMLHttpRequest();
        xhr.upload.addEventListener("progress", (event) => {
            if (event.lengthComputable) {
                const percent = Math.round((event.loaded / event.total) * 100);
                filesToUpload.forEach(itemObj => { itemObj.progress = percent; });
                renderPendingFiles();
                
                // Cập nhật tiến trình tổng
                if (totalProgressBar) totalProgressBar.style.width = `${percent}%`;
                if (totalPercentText) totalPercentText.textContent = `${percent}%`;
            }
        });

        xhr.addEventListener("load", () => {
            isUploading = false;
            btnStartUpload.disabled = false;
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const result = JSON.parse(xhr.responseText);
                    if (result.status === 'success') {
                        filesToUpload.forEach(itemObj => { itemObj.progress = 100; itemObj.status = "Hoàn tất"; });
                        renderPendingFiles();
                        showToast(result.message || "Tải lên thành công!", 'success');
                        renderItems(currentPath);
                    } else {
                        showToast(result.message || "Tải lên thất bại", 'error', 6000);
                        filesToUpload.forEach(itemObj => itemObj.status = "Lỗi");
                        renderPendingFiles();
                    }
                } catch (e) {
                    showToast("Lỗi phản hồi từ máy chủ!", 'error', 6000);
                }
            } else {
                showToast(`Lỗi máy chủ (${xhr.status})!`, 'error', 6000);
            }
        });

        xhr.open("POST", `${bm_vars.api_url}?action=upload&fldr=${encodeURIComponent(currentPath)}`, true);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        xhr.send(formData);
    });

    document.getElementById("bmBtnStartUrlUpload")?.addEventListener("click", async () => {
        const bmUrlInput = document.getElementById("bmUrlInput");
        const fileUrl = bmUrlInput?.value.trim();
        if (!fileUrl) return showToast("Vui lòng nhập đường dẫn URL hợp lệ!", "warning");
        if (bm_vars.use_mock) return showToast("Chức năng tải từ URL chưa hỗ trợ ở chế độ MOCK!");

        const result = await apiRequest('upload_url', { url: fileUrl });
        if (result.status === 'success') {
            showToast("Tải file từ URL thành công!", 'success');
            if (bmUrlInput) bmUrlInput.value = "";
            renderItems(currentPath);
        } else {
            showToast(result.message || "Không thể tải tệp từ URL!", 'error', 6000);
        }
    });

    function updateOverallProgress() {
        if (pendingFiles.length === 0) return;
        const avgProgress = Math.round(pendingFiles.reduce((acc, item) => acc + item.progress, 0) / pendingFiles.length);
        if (totalProgressBar) totalProgressBar.style.width = `${avgProgress}%`;
        if (totalPercentText) totalPercentText.textContent = `${avgProgress}%`;
    }

    // ==========================================
    // 10. LANGUAGE MODAL
    // ==========================================
    const selectLang = document.getElementById("new_lang_select");
    const modalLangEl = document.getElementById("modalLanguage");
    const currentLang = new URLSearchParams(window.location.search).get("lang") || "vi";
    if (selectLang) selectLang.value = currentLang;

    if (typeof BMSelect === "function" && selectLang) BMSelect('#new_lang_select', { floating: true });

    document.addEventListener("click", (e) => {
        if (e.target.closest(".bm-btn-lang") && window.BMLib) {
            BMLib.modal('modalLanguage', { show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true });
        }
    });

    if (modalLangEl) {
        modalLangEl.querySelector(".btn-ok-lang")?.addEventListener("click", () => {
            const url = new URL(window.location.href);
            url.searchParams.set("lang", selectLang ? selectLang.value : "vi");
            window.location.href = url.toString();
        });
        modalLangEl.querySelector(".btn-cancel-lang")?.addEventListener("click", () => window.BMLib && BMLib.modal("modalLanguage", "hide"));
    }

    // ==========================================
    // 11. BREADCRUMB & COUNT
    // ==========================================
    function renderBreadcrumb(path) {
        const container = document.getElementById("bm-breadcrumb-container");
        if (!container) return;

        container.innerHTML = "";
        const homeLink = document.createElement("a");
        homeLink.href = "#";
        homeLink.className = "bm-breadcrumb__home";
        homeLink.innerHTML = `<i class="fa-solid fa-house"></i>`;
        homeLink.addEventListener("click", (e) => {
            e.preventDefault();
            navigateToFolder('');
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
                    navigateToFolder(targetPath);
                });
                container.appendChild(folderLink);
            }
        });
    }

    function updateCountInfo(totalFiles = 0, totalFolders = 0) {
        const infoSpan = document.getElementById("bm-subnav-info");
        if (!infoSpan) return;

        // Lấy ngôn ngữ hiện tại
        const currentLang = new URLSearchParams(window.location.search).get('lang') || 'vi';
        const langDict = (typeof LANG_DATA !== 'undefined' && LANG_DATA[currentLang]) 
            ? LANG_DATA[currentLang] 
            : (LANG_DATA['vi'] || {});

        // Lấy template chữ dịch
        let template = langDict["info_count"] || "({files} File - {folders} Thư mục)";
        
        // Thay thế số lượng tổng vào chuỗi
        infoSpan.textContent = template
            .replace("{files}", totalFiles)
            .replace("{folders}", totalFolders);
    }

    // ==========================================
    // 12. CONTEXT MENU
    // ==========================================
    const contextMenu = document.getElementById("bmContextMenu");
    const ctxPasteBtn = document.getElementById("ctxPasteBtn");
    let targetContextItem = null;

    if (viewContainer && contextMenu) {
        viewContainer.addEventListener("contextmenu", (e) => {
            e.preventDefault(); 
            const item = e.target.closest(".bm-item");
            if (!item || item.classList.contains("is-back-btn")) {
                e.preventDefault();
                targetContextItem = null;
                if (!clipboard) return (contextMenu.style.display = "none");

                contextMenu.querySelectorAll("li").forEach(li => li.style.display = li.dataset.action === "paste" ? "" : "none");
                contextMenu.querySelectorAll(".bm-context-divider").forEach(div => div.style.display = "none");
                ctxPasteBtn.classList.remove("disabled");
                showMenu(e.clientX, e.clientY);
                return;
            }
            
            targetContextItem = item;
            const isFolder = item.classList.contains("is-folder");

            contextMenu.querySelectorAll("li, .bm-context-divider").forEach(el => el.style.display = "");
            contextMenu.querySelectorAll(".ctx-file-only").forEach(el => el.style.display = isFolder ? "none" : "");

            if (clipboard && isFolder) {
                ctxPasteBtn.style.display = "";
                ctxPasteBtn.classList.remove("disabled");
            } else {
                ctxPasteBtn.style.display = "none";
            }

            showMenu(e.clientX, e.clientY);
        });
    }

    function showMenu(posX, posY) {
        const menuWidth = contextMenu.offsetWidth || 200;
        const menuHeight = contextMenu.offsetHeight || 220;
        if (posX + menuWidth > window.innerWidth) posX = window.innerWidth - menuWidth - 10;
        if (posY + menuHeight > window.innerHeight) posY = window.innerHeight - menuHeight - 10;
        contextMenu.style.left = `${posX}px`;
        contextMenu.style.top = `${posY}px`;
        contextMenu.style.display = "block";
    }

    contextMenu?.addEventListener("click", async (e) => {
        const actionLi = e.target.closest("li[data-action]");
        if (!actionLi || actionLi.classList.contains("disabled")) return;

        const action = actionLi.dataset.action;
        const rawName = targetContextItem?.dataset.rawName || targetContextItem?.dataset.folderName;

        switch (action) {
            case "preview": targetContextItem?.querySelector(".btn-preview-file")?.click(); break;
            case "download": targetContextItem?.querySelector("a[download]")?.click(); break;
            case "copy-link": targetContextItem?.querySelector(".bm-act-btn--copy")?.click(); break;
            case "copy-item":
                if (rawName) {
                    clearCutStyle();
                    clipboard = {
                        type: 'copy',
                        sources: [{
                            source: (currentPath === 'root' || !currentPath) ? rawName : `${currentPath}/${rawName}`,
                            name: rawName
                        }]
                    };
                    showToast('Đã sao chép vào bộ nhớ tạm', 'info', 1500);
                    updateToolbarButtons();
                }
                break;
            case "cut":
                if (rawName) {
                    clearCutStyle();
                    targetContextItem?.classList.add("is-cut");
                    clipboard = {
                        type: 'cut',
                        sources: [{
                            source: (currentPath === 'root' || !currentPath) ? rawName : `${currentPath}/${rawName}`,
                            name: rawName
                        }]
                    };
                    showToast('Đã cắt vào bộ nhớ tạm', 'info', 2000);
                    updateToolbarButtons();
                }
                break;
            case "paste":
                if (!clipboard || !clipboard.sources || clipboard.sources.length === 0) break;
                
                let targetPath = currentPath;
                // Nếu click trực tiếp vào 1 folder thì dán vào folder đó, ngược lại dán vào thư mục hiện tại
                if (targetContextItem && targetContextItem.classList.contains("is-folder")) {
                    const folderName = targetContextItem.dataset.folderName;
                    targetPath = (currentPath === 'root' || !currentPath) ? folderName : `${currentPath}/${folderName}`;
                }

                if (bm_vars.use_mock) {
                    if (!mockData[targetPath]) mockData[targetPath] = [];
                    
                    clipboard.sources.forEach(srcItem => {
                        // Lấy nguồn từ currentPath (hoặc đúng path của srcItem nếu có)
                        const itemData = mockData[currentPath]?.find(i => i.name === srcItem.name);
                        if (itemData) {
                            let newObj = JSON.parse(JSON.stringify(itemData));
                            newObj.name = getUniqueName(targetPath, newObj.name);
                            mockData[targetPath].push(newObj);
                        }
                    });

                    if (clipboard.type === 'cut' && mockData[currentPath]) {
                        const cutNames = clipboard.sources.map(s => s.name);
                        mockData[currentPath] = mockData[currentPath].filter(i => !cutNames.includes(i.name));
                    }

                    showToast(`Đã dán ${clipboard.sources.length} mục!`, 'success');
                    clipboard = null;
                    clearCutStyle();
                    renderItems(currentPath);
                    updateToolbarButtons();
                    break;
                }

                // Backend Real: Lặp dán từng item trong sources
                let successCount = 0;
                for (const srcItem of clipboard.sources) {
                    try {
                        const result = await apiRequest('paste', { 
                            source: srcItem.source, 
                            type: clipboard.type, 
                            target_fldr: targetPath 
                        });
                        if (result && result.status === 'success') successCount++;
                    } catch (err) {
                        console.error("Lỗi khi dán item:", srcItem.name, err);
                    }
                }

                // Hiển thị thông báo theo kết quả thực tế
                if (successCount > 0) {
                    showToast(`Đã dán thành công ${successCount}/${clipboard.sources.length} mục!`, 'success');
                } else {
                    showToast('Dán thất bại! Vui lòng thử lại.', 'error');
                }

                clipboard = null;
                clearCutStyle();
                renderItems(currentPath);
                updateToolbarButtons();
                break;
            case "rename": targetContextItem?.querySelector(".btn-rename-item")?.click(); break;
            case "delete": if (rawName) deleteItem(rawName); break;
        }

        contextMenu.style.display = "none";
    });

    function getUniqueName(path, originalName) {
        const items = mockData[path] || [];
        let name = originalName;
        let counter = 1;
        const extIndex = originalName.lastIndexOf('.');
        const baseName = extIndex !== -1 ? originalName.substring(0, extIndex) : originalName;
        const ext = extIndex !== -1 ? originalName.substring(extIndex) : '';

        while (items.some(i => i.name === name)) {
            name = `${baseName} (Copy ${counter})${ext}`;
            counter++;
        }
        return name;
    }

    function clearCutStyle() {
        document.querySelectorAll(".bm-item.is-cut").forEach(el => el.classList.remove("is-cut"));
    }

    document.addEventListener("click", (e) => { if (!contextMenu?.contains(e.target)) contextMenu.style.display = "none"; });
    window.addEventListener("scroll", () => { if (contextMenu) contextMenu.style.display = "none"; }, true);

    // Chạy tải dữ liệu ban đầu
    renderItems(currentPath, 1, false);
});