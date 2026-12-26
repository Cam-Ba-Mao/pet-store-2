import { state, fileTypeMap } from './01-config.js';
import { helpers } from './02-helpers.js';
import { renderItems, updateCountInfo } from './06-render.js';
import { toolbar } from './04-toolbar.js';

export const filterSort = {
    applyCombinedFilter: () => {
        const filterInput = document.querySelector(".bm-search-input");
        const keyword = filterInput ? filterInput.value.toLowerCase().trim() : "";

        let visibleFiles = 0, visibleFolders = 0;
        helpers.getItems().forEach((item) => {
            const isFolder = item.classList.contains("is-folder");
            const nameText = item.querySelector(".bm-item__name")?.textContent.toLowerCase() || "";
            const matchesName = nameText.includes(keyword);

            let matchesType = false;
            if (isFolder) {
                matchesType = true;
            } else if (state.activeFileType === "all") {
                matchesType = true;
            } else {
                const itemType = (item.dataset.fileType || "").toLowerCase();
                const itemExt = (item.querySelector(".bm-item__type")?.textContent || "").toLowerCase();
                const allowedFormats = fileTypeMap[state.activeFileType] || [];
                matchesType = allowedFormats.includes(itemType) || allowedFormats.includes(itemExt);
            }

            const isVisible = matchesName && matchesType;
            item.style.display = isVisible ? "" : "none";

            if (isVisible) {
                isFolder ? visibleFolders++ : visibleFiles++;
            }
        });

        toolbar.updateToolbarButtons();

        // Sử dụng luôn hàm updateCountInfo có sẵn để cập nhật số lượng hiển thị
        if (keyword !== "" || state.activeFileType !== "all") {
            updateCountInfo(visibleFiles, visibleFolders);
        } else {
            updateCountInfo(state.globalTotalFiles, state.globalTotalFolders);
        }
    },

    sortItems: (items) => {
        return items.sort((a, b) => {
            if (a.type === 'folder' && b.type !== 'folder') return -1;
            if (a.type !== 'folder' && b.type === 'folder') return 1;

            let valA, valB;
            switch (state.currentSortField) {
                case 'name':
                    valA = (a.name || '').toLowerCase();
                    valB = (b.name || '').toLowerCase();
                    return state.currentSortOrder === 'asc' 
                        ? valA.localeCompare(valB, 'vi', { sensitivity: 'base' })
                        : valB.localeCompare(valA, 'vi', { sensitivity: 'base' });
                case 'date':
                    return state.currentSortOrder === 'asc' 
                        ? (a.date || '').localeCompare(b.date || '')
                        : (b.date || '').localeCompare(a.date || '');
                case 'size':
                    valA = helpers.parseSizeToBytes(a.size);
                    valB = helpers.parseSizeToBytes(b.size);
                    return state.currentSortOrder === 'asc' ? valA - valB : valB - valA;
                case 'fileType':
                    valA = (a.ext || a.fileType || a.type || '').toLowerCase();
                    valB = (b.ext || b.fileType || b.type || '').toLowerCase();
                    return state.currentSortOrder === 'asc' 
                        ? valA.localeCompare(valB, 'vi', { sensitivity: 'base' })
                        : valB.localeCompare(valA, 'vi', { sensitivity: 'base' });
                default: return 0;
            }
        });
    },

    initFilterEvents: () => {
        const filterInput = document.querySelector(".bm-search-input");
        const filterTypeBtns = document.querySelectorAll("#bm-filter-type-group .bm-btn");
        const btnFilterAll = document.getElementById("bm-btn-filter-all");

        filterInput?.addEventListener("keyup", filterSort.applyCombinedFilter);
        filterInput?.addEventListener("search", filterSort.applyCombinedFilter);

        filterTypeBtns.forEach((btn) => {
            btn.addEventListener("click", () => {
                if (btn.classList.contains("bm-btn__active")) {
                    btn.classList.remove("bm-btn__active");
                    state.activeFileType = "all";
                } else {
                    filterTypeBtns.forEach((b) => b.classList.remove("bm-btn__active"));
                    btn.classList.add("bm-btn__active");
                    state.activeFileType = btn.dataset.filter;
                }
                filterSort.applyCombinedFilter();
            });
        });

        btnFilterAll?.addEventListener("click", () => {
            state.activeFileType = "all";
            if (filterInput) filterInput.value = "";
            filterTypeBtns.forEach((b) => b.classList.remove("bm-btn__active"));
            filterSort.applyCombinedFilter();
        });
    },

    initSortEvents: () => {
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

                if (state.currentSortField === field) {
                    state.currentSortOrder = state.currentSortOrder === 'asc' ? 'desc' : 'asc';
                } else {
                    state.currentSortField = field;
                    state.currentSortOrder = 'asc';
                }

                sortItemsList.forEach((el) => {
                    const icon = el.querySelector('i');
                    if (el === item) {
                        el.classList.add('active');
                        if (icon) icon.className = state.currentSortOrder === 'asc' ? 'fa-solid fa-caret-up' : 'fa-solid fa-caret-down';
                    } else {
                        el.classList.remove('active');
                        if (icon) icon.className = 'fa-solid fa-caret-down';
                    }
                });
                renderItems(state.currentPath);
            });
        });
    }
};