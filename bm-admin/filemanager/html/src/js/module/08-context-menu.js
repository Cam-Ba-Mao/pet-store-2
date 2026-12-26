import { state } from './01-config.js';
import { helpers } from './02-helpers.js';
import { toolbar } from './04-toolbar.js';
import { modals } from './07-modals.js';

export const contextMenu = {
    initContextMenu: () => {
        const viewContainer = document.getElementById("bm-view-container");
        const contextMenuEl = document.getElementById("bmContextMenu");
        const ctxPasteBtn = document.getElementById("ctxPasteBtn");
        let targetContextItem = null;

        if (viewContainer && contextMenuEl) {
            viewContainer.addEventListener("contextmenu", (e) => {
                e.preventDefault(); 
                const item = e.target.closest(".bm-item");
                if (!item || item.classList.contains("is-back-btn")) {
                    e.preventDefault();
                    targetContextItem = null;
                    if (!state.clipboard) return (contextMenuEl.style.display = "none");

                    contextMenuEl.querySelectorAll("li").forEach(li => li.style.display = li.dataset.action === "paste" ? "" : "none");
                    contextMenuEl.querySelectorAll(".bm-context-divider").forEach(div => div.style.display = "none");
                    ctxPasteBtn.classList.remove("disabled");
                    showMenu(e.clientX, e.clientY);
                    return;
                }
                
                targetContextItem = item;
                const isFolder = item.classList.contains("is-folder");

                contextMenuEl.querySelectorAll("li, .bm-context-divider").forEach(el => el.style.display = "");
                contextMenuEl.querySelectorAll(".ctx-file-only").forEach(el => el.style.display = isFolder ? "none" : "");

                if (state.clipboard && isFolder) {
                    ctxPasteBtn.style.display = "";
                    ctxPasteBtn.classList.remove("disabled");
                } else {
                    ctxPasteBtn.style.display = "none";
                }

                // Ẩn những việc không có quyền
                const { canEdit, canDelete } = item.dataset;
                const allowed = { "cut": canEdit, "copy-item": window.bm_vars.can.create, "rename": canEdit, "delete": canDelete };
                Object.entries(allowed).forEach(([action, can]) => {
                    if (!can) contextMenuEl.querySelector(`li[data-action="${action}"]`).style.display = "none";
                });
                // Không để thừa đường kẻ ở đầu, cuối menu
                const visible = [...contextMenuEl.querySelector("ul").children].filter(el => el.style.display !== "none");
                const isDivider = (el) => el?.classList.contains("bm-context-divider");
                while (isDivider(visible[0])) visible.shift().style.display = "none";
                while (isDivider(visible[visible.length - 1])) visible.pop().style.display = "none";
                if (!visible.length) return (contextMenuEl.style.display = "none");

                showMenu(e.clientX, e.clientY);
            });
        }

        function showMenu(posX, posY) {
            const menuWidth = contextMenuEl.offsetWidth || 200;
            const menuHeight = contextMenuEl.offsetHeight || 220;
            if (posX + menuWidth > window.innerWidth) posX = window.innerWidth - menuWidth - 10;
            if (posY + menuHeight > window.innerHeight) posY = window.innerHeight - menuHeight - 10;
            contextMenuEl.style.left = `${posX}px`;
            contextMenuEl.style.top = `${posY}px`;
            contextMenuEl.style.display = "block";
        }

        contextMenuEl?.addEventListener("click", async (e) => {
            const actionLi = e.target.closest("li[data-action]");
            if (!actionLi || actionLi.classList.contains("disabled")) return;

            const action = actionLi.dataset.action;
            const rawName = targetContextItem?.dataset.rawName;

            switch (action) {
                case "preview": targetContextItem?.querySelector(".btn-preview-file")?.click(); break;
                case "download": targetContextItem?.querySelector("a[download]")?.click(); break;
                case "copy-link": targetContextItem?.querySelector(".bm-act-btn--copy")?.click(); break;
                case "copy-item": if (rawName) toolbar.setClipboard('copy', [targetContextItem]); break;
                case "cut": if (rawName) toolbar.setClipboard('cut', [targetContextItem]); break;
                case "paste":
                    toolbar.paste(targetContextItem?.classList.contains("is-folder") ? helpers.itemPath(rawName) : state.currentPath);
                    break;
                case "rename": targetContextItem?.querySelector(".btn-rename-item")?.click(); break;
                case "delete": if (rawName) modals.deleteItem(rawName); break;
            }

            contextMenuEl.style.display = "none";
        });

        document.addEventListener("click", (e) => { if (!contextMenuEl?.contains(e.target)) contextMenuEl.style.display = "none"; });
        window.addEventListener("scroll", () => { if (contextMenuEl) contextMenuEl.style.display = "none"; }, true);
    }
};
