import { state } from './01-config.js';
import { helpers } from './02-helpers.js';
import { renderItems } from './06-render.js';
import { deleteItems } from './10-trash.js';

export const toolbar = {
    updateToolbarButtons: () => {
        const activeCount = document.querySelectorAll(".bm-item.bm-is-tick").length;
        const btnDelete = document.getElementById("bm-btn-delete-selected");
        const btnCopy = document.getElementById("bm-btn-copy-selected");
        const btnCut = document.getElementById("bm-btn-cut-selected");
        const btnPaste = document.getElementById("bm-btn-paste-selected");

        const showBatchActions = activeCount > 0;
        if (btnDelete) btnDelete.style.display = showBatchActions ? "block" : "none";
        if (btnCopy) btnCopy.style.display = showBatchActions ? "block" : "none";
        if (btnCut) btnCut.style.display = showBatchActions ? "block" : "none";

        if (btnPaste) {
            btnPaste.style.display = (state.clipboard && state.clipboard.sources.length > 0) ? "block" : "none";
        }
    },

    initToolbarEvents: () => {
        // Nút Chọn tất cả
        document.getElementById("bm-btn-select-all")?.addEventListener("click", () => {
            helpers.getItems().forEach(item => {
                if (item.style.display !== "none") item.classList.add("bm-is-tick");
            });
            toolbar.updateToolbarButtons();
        });

        // Nút Bỏ chọn
        document.getElementById("bm-btn-deselect-all")?.addEventListener("click", () => {
            helpers.getItems().forEach(item => item.classList.remove("bm-is-tick"));
            toolbar.updateToolbarButtons();
        });

        // Nút Copy
        document.getElementById("bm-btn-copy-selected")?.addEventListener("click", () => {
            const activeItems = document.querySelectorAll(".bm-item.bm-is-tick");
            if (activeItems.length === 0) return;

            helpers.clearCutStyle();
            const sources = Array.from(activeItems).map(item => {
                const rawName = item.dataset.rawName || item.dataset.folderName;
                return {
                    source: (state.currentPath === 'root' || !state.currentPath) ? rawName : `${state.currentPath}/${rawName}`,
                    name: rawName
                };
            });

            state.clipboard = { type: 'copy', sources };
            const msg = helpers.getTrans('toast_copy_multiple', `Đã sao chép ${sources.length} mục vào bộ nhớ tạm`).replace('{count}', sources.length);
            helpers.showToast(msg, 'info', 2000);
            toolbar.updateToolbarButtons();
        });

        // Nút Cut
        document.getElementById("bm-btn-cut-selected")?.addEventListener("click", () => {
            const activeItems = document.querySelectorAll(".bm-item.bm-is-tick");
            if (activeItems.length === 0) return;

            helpers.clearCutStyle();
            const sources = Array.from(activeItems).map(item => {
                item.classList.add("is-cut");
                const rawName = item.dataset.rawName || item.dataset.folderName;
                return {
                    source: (state.currentPath === 'root' || !state.currentPath) ? rawName : `${state.currentPath}/${rawName}`,
                    name: rawName
                };
            });

            state.clipboard = { type: 'cut', sources };
            const msg = helpers.getTrans('toast_cut_multiple', `Đã cắt ${sources.length} mục vào bộ nhớ tạm`).replace('{count}', sources.length);
            helpers.showToast(msg, 'info', 2000);
            toolbar.updateToolbarButtons();
        });

        // Nút Dán
        document.getElementById("bm-btn-paste-selected")?.addEventListener("click", async () => {
            if (!state.clipboard || !state.clipboard.sources || state.clipboard.sources.length === 0) return;

            let successCount = 0;
            for (const item of state.clipboard.sources) {
                const result = await helpers.apiRequest('paste', {
                    source: item.source,
                    type: state.clipboard.type,
                    target_fldr: state.currentPath
                });
                if (result.status === 'success') successCount++;
            }

            const msg = helpers.getTrans('toast_paste_success', `Đã dán thành công ${successCount}/${state.clipboard.sources.length} mục!`)
                            .replace('{success}', successCount)
                            .replace('{total}', state.clipboard.sources.length);
            helpers.showToast(msg, 'success');
            state.clipboard = null;
            helpers.clearCutStyle();
            renderItems(state.currentPath);
            toolbar.updateToolbarButtons();
        });

        // Nút Xóa các mục đã chọn
        document.getElementById("bm-btn-delete-selected")?.addEventListener("click", async () => {
            const activeItems = document.querySelectorAll(".bm-item.bm-is-tick");
            if (activeItems.length === 0) return;

            if (window.bm_vars?.use_mock) {
                activeItems.forEach(item => item.remove());
                toolbar.updateToolbarButtons();
                return;
            }

            deleteItems(Array.from(activeItems).map(item => item.dataset.rawName).filter(Boolean));
        });
    }
};