import { state } from './01-config.js';
import { renderItems } from './06-render.js';

// Lọc và sắp xếp do api.php làm trên cả thư mục, không chỉ những file đã hiện
const reload = () => renderItems(state.currentPath);

export const filterSort = {
    initFilterEvents: () => {
        const filterInput = document.querySelector(".bm-search-input");
        const filterTypeBtns = document.querySelectorAll("#bm-filter-type-group .bm-btn");
        const btnFilterAll = document.getElementById("bm-btn-filter-all");

        let typingTimer = null;
        filterInput?.addEventListener("input", () => {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => {
                const keyword = filterInput.value.trim();
                if (keyword === state.keyword) return;
                state.keyword = keyword;
                reload();
            }, 250);
        });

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
                reload();
            });
        });

        btnFilterAll?.addEventListener("click", () => {
            state.activeFileType = "all";
            state.keyword = "";
            if (filterInput) filterInput.value = "";
            filterTypeBtns.forEach((b) => b.classList.remove("bm-btn__active"));
            reload();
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
                reload();
            });
        });
    }
};
