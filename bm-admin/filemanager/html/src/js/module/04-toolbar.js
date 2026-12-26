import { state } from './01-config.js';
import { helpers } from './02-helpers.js';
import { renderItems } from './06-render.js';
import { confirmIfUsed, deleteItems } from './10-trash.js';

export const toolbar = {
    updateToolbarButtons: () => {
        const ticked = [...document.querySelectorAll(".bm-item.bm-is-tick")];
        const canAll = (right) => ticked.length > 0 && ticked.every(item => item.dataset[right]);
        const btnDelete = document.getElementById("bm-btn-delete-selected");
        const btnCopy = document.getElementById("bm-btn-copy-selected");
        const btnCut = document.getElementById("bm-btn-cut-selected");
        const btnPaste = document.getElementById("bm-btn-paste-selected");

        if (btnDelete) btnDelete.style.display = canAll('canDelete') ? "block" : "none";
        if (btnCopy) btnCopy.style.display = ticked.length && window.bm_vars.can.create ? "block" : "none";
        if (btnCut) btnCut.style.display = canAll('canEdit') ? "block" : "none";

        if (btnPaste) {
            btnPaste.style.display = (state.clipboard && state.clipboard.sources.length > 0) ? "block" : "none";
        }
    },

    // Sao chép / cắt các mục vào bộ nhớ tạm, dùng chung cho thanh công cụ và menu chuột phải
    setClipboard: (type, items) => {
        if (!items.length) return;

        helpers.clearCutStyle();
        if (type === 'cut') items.forEach(item => item.classList.add("is-cut"));
        state.clipboard = {
            type,
            folder: helpers.currentFolder(),
            sources: items.map(item => ({
                source: helpers.itemPath(item.dataset.rawName),
                isFolder: item.classList.contains("is-folder")
            }))
        };

        const msg = items.length === 1
            ? helpers.getTrans(`toast_${type}_clipboard`, 'Đã lưu vào bộ nhớ tạm')
            : helpers.getTrans(`toast_${type}_multiple`, 'Đã lưu {count} mục vào bộ nhớ tạm').replace('{count}', items.length);
        helpers.showToast(msg, 'info', 2000);
        toolbar.updateToolbarButtons();
    },

    paste: async (targetPath) => {
        const clipboard = state.clipboard;
        if (!clipboard?.sources.length) return;

        const run = async () => {
            let success = 0;
            let message = '';
            for (const { source } of clipboard.sources) {
                const result = await helpers.apiRequest('paste', { source, type: clipboard.type, target_fldr: targetPath });
                if (result.status === 'success') success++;
                else message = result.message;
            }

            const total = clipboard.sources.length;
            if (success) {
                helpers.showToast(helpers.getTrans('toast_paste_success', 'Đã dán thành công {success}/{total} mục!')
                    .replace('{success}', success).replace('{total}', total), 'success');
            }
            if (success < total) helpers.showToast(message || helpers.getTrans('toast_paste_fail', 'Dán thất bại!'), 'error', 6000);

            state.clipboard = null;
            helpers.clearCutStyle();
            renderItems(state.currentPath);
        };

        const moving = clipboard.type === 'cut' && clipboard.folder !== targetPath.replace(/^root(\/|$)/, '');
        if (!moving) return run();
        confirmIfUsed(clipboard.sources.map(({ source, isFolder }) => source + (isFolder ? '/' : '')), 'move', run);
    },

    initToolbarEvents: () => {
        // Nút Chọn tất cả
        document.getElementById("bm-btn-select-all")?.addEventListener("click", () => {
            helpers.getItems().forEach(item => {
                item.classList.add("bm-is-tick");
            });
            toolbar.updateToolbarButtons();
        });

        // Nút Bỏ chọn
        document.getElementById("bm-btn-deselect-all")?.addEventListener("click", () => {
            helpers.getItems().forEach(item => item.classList.remove("bm-is-tick"));
            toolbar.updateToolbarButtons();
        });

        // Nút Copy, Cut, Dán
        const tickedItems = () => [...document.querySelectorAll(".bm-item.bm-is-tick")];
        document.getElementById("bm-btn-copy-selected")?.addEventListener("click", () => toolbar.setClipboard('copy', tickedItems()));
        document.getElementById("bm-btn-cut-selected")?.addEventListener("click", () => toolbar.setClipboard('cut', tickedItems()));
        document.getElementById("bm-btn-paste-selected")?.addEventListener("click", () => toolbar.paste(state.currentPath));

        // Nút Xóa các mục đã chọn
        document.getElementById("bm-btn-delete-selected")?.addEventListener("click", async () => {
            const activeItems = document.querySelectorAll(".bm-item.bm-is-tick");
            if (activeItems.length === 0) return;

            deleteItems(Array.from(activeItems).map(item => item.dataset.rawName).filter(Boolean));
        });
    }
};
