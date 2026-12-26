import { state, mockData } from './01-config.js';
import { helpers } from './02-helpers.js';
import { toolbar } from './04-toolbar.js';
import { renderItems } from './06-render.js';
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
            const rawName = targetContextItem?.dataset.rawName || targetContextItem?.dataset.folderName;

            switch (action) {
                case "preview": targetContextItem?.querySelector(".btn-preview-file")?.click(); break;
                case "download": targetContextItem?.querySelector("a[download]")?.click(); break;
                case "copy-link": targetContextItem?.querySelector(".bm-act-btn--copy")?.click(); break;
                case "copy-item":
                    if (rawName) {
                        helpers.clearCutStyle();
                        state.clipboard = {
                            type: 'copy',
                            sources: [{
                                source: (state.currentPath === 'root' || !state.currentPath) ? rawName : `${state.currentPath}/${rawName}`,
                                name: rawName
                            }]
                        };
                        helpers.showToast(helpers.getTrans('toast_copy_clipboard', 'Đã sao chép vào bộ nhớ tạm'), 'info', 1500);
                        toolbar.updateToolbarButtons();
                    }
                    break;
                case "cut":
                    if (rawName) {
                        helpers.clearCutStyle();
                        targetContextItem?.classList.add("is-cut");
                        state.clipboard = {
                            type: 'cut',
                            sources: [{
                                source: (state.currentPath === 'root' || !state.currentPath) ? rawName : `${state.currentPath}/${rawName}`,
                                name: rawName
                            }]
                        };
                        helpers.showToast(helpers.getTrans('toast_cut_clipboard', 'Đã cắt vào bộ nhớ tạm'), 'info', 2000);
                        toolbar.updateToolbarButtons();
                    }
                    break;
                case "paste":
                    if (!state.clipboard || !state.clipboard.sources || state.clipboard.sources.length === 0) break;
                    
                    let targetPath = state.currentPath;
                    if (targetContextItem && targetContextItem.classList.contains("is-folder")) {
                        const folderName = targetContextItem.dataset.folderName;
                        targetPath = (state.currentPath === 'root' || !state.currentPath) ? folderName : `${state.currentPath}/${folderName}`;
                    }

                    if (window.bm_vars?.use_mock) {
                        if (!mockData[targetPath]) mockData[targetPath] = [];
                        
                        state.clipboard.sources.forEach(srcItem => {
                            const itemData = mockData[state.currentPath]?.find(i => i.name === srcItem.name);
                            if (itemData) {
                                let newObj = JSON.parse(JSON.stringify(itemData));
                                newObj.name = helpers.getUniqueName(targetPath, newObj.name);
                                mockData[targetPath].push(newObj);
                            }
                        });

                        if (state.clipboard.type === 'cut' && mockData[state.currentPath]) {
                            const cutNames = state.clipboard.sources.map(s => s.name);
                            mockData[state.currentPath] = mockData[state.currentPath].filter(i => !cutNames.includes(i.name));
                        }

                        helpers.showToast(`Đã dán ${state.clipboard.sources.length} mục!`, 'success');
                        state.clipboard = null;
                        helpers.clearCutStyle();
                        renderItems(state.currentPath);
                        toolbar.updateToolbarButtons();
                        break;
                    }

                    let successCount = 0;
                    for (const srcItem of state.clipboard.sources) {
                        try {
                            const result = await helpers.apiRequest('paste', { 
                                source: srcItem.source, 
                                type: state.clipboard.type, 
                                target_fldr: targetPath 
                            });
                            if (result && result.status === 'success') successCount++;
                        } catch (err) {
                            console.error("Lỗi khi dán item:", srcItem.name, err);
                        }
                    }

                    if (successCount > 0) {
                        const msg = helpers.getTrans('toast_paste_success', `Đã dán thành công ${successCount}/${state.clipboard.sources.length} mục!`)
                            .replace('{success}', successCount)
                            .replace('{total}', state.clipboard.sources.length);
                        helpers.showToast(msg, 'success');
                    } else {
                        helpers.showToast(helpers.getTrans('toast_paste_fail', 'Dán thất bại! Vui lòng thử lại.'), 'error');
                    }

                    state.clipboard = null;
                    helpers.clearCutStyle();
                    renderItems(state.currentPath);
                    toolbar.updateToolbarButtons();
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