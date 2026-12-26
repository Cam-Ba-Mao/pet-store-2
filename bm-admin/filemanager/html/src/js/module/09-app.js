import { state } from './01-config.js';
import { helpers } from './02-helpers.js';
import { views } from './03-views.js';
import { toolbar } from './04-toolbar.js';
import { filterSort } from './05-filter-sort.js';
import { renderItems } from './06-render.js';
import { modals } from './07-modals.js';
import { contextMenu } from './08-context-menu.js';
import { initTrash } from './10-trash.js';
import { initQuickUpload } from './11-quick-upload.js';

export const init = () => {
    const urlParams = new URLSearchParams(window.location.search);
    const fieldId = urlParams.get('field_id');
    const editorType = urlParams.get('editor');
    state.currentPath = urlParams.get('fldr') || 'root';

    // BỔ SUNG: Lấy giá trị type và selection từ Query String
    state.typeFilter = urlParams.get('type') || ''; 
    state.selectionType = urlParams.get('selection') || urlParams.get('type_selection') || 'multi'; 

    // NẾU TRUYỀN type=image
    if (state.typeFilter === 'image') {
        state.activeFileType = 'image';
        // Active nút filter hình ảnh trên giao diện
        const imgBtn = document.querySelector('#bm-filter-type-group .bm-btn[data-filter="image"]');
        if (imgBtn) imgBtn.classList.add('bm-btn__active');
        
        // Vô hiệu hóa nút Chọn tất cả nếu là chế độ single
        if (state.selectionType === 'single') {
            const btnSelectAll = document.getElementById("bm-btn-select-all");
            if (btnSelectAll) btnSelectAll.style.display = 'none';
        }
    }

    const viewContainer = document.getElementById("bm-view-container");

    // Khởi tạo các sự kiện giao diện
    views.initViewSwitching();
    toolbar.initToolbarEvents();
    filterSort.initFilterEvents();
    filterSort.initSortEvents();
    modals.initFolderAndRenameModals();
    modals.initUploadModal();
    modals.initLanguageModal();
    contextMenu.initContextMenu();
    initTrash();
    initQuickUpload();

    // Sự kiện Infinite Scroll cho Container chính
    if (viewContainer) {
        viewContainer.addEventListener('scroll', () => {
            if (state.isLoading || !state.hasMore) return;

            const scrollTop = viewContainer.scrollTop;
            const scrollHeight = viewContainer.scrollHeight;
            const clientHeight = viewContainer.clientHeight;

            if (scrollTop + clientHeight >= scrollHeight - 150) {
                renderItems(state.currentPath, state.currentPage + 1);
            }
        });

        // Event Delegation cho tương tác Items
        viewContainer.addEventListener('click', function (e) {
            const checkbox = e.target.closest('.bm-item__checkbox');
            if (checkbox) {
                e.stopPropagation();
                const item = checkbox.closest('.bm-item');
                if (item && !item.classList.contains('is-back-btn')) {
                    
                    // XỬ LÝ NẾU CHẾ ĐỘ LÀ SINGLE (Chỉ được chọn 1)
                    if (state.selectionType === 'single') {
                        const isAlreadyTicked = item.classList.contains('bm-is-tick');
                        // Bỏ chọn tất cả các item hiện tại
                        document.querySelectorAll('.bm-item.bm-is-tick').forEach(el => el.classList.remove('bm-is-tick'));
                        // Nếu item chưa được chọn trước đó thì bật chọn nó
                        if (!isAlreadyTicked) {
                            item.classList.add('bm-is-tick');
                        }
                    } else {
                        // CHẾ ĐỘ MULTI (Chọn nhiều bình thường)
                        item.classList.toggle('bm-is-tick');
                    }
                    
                    toolbar.updateToolbarButtons();
                }
                return;
            }

            const copyBtn = e.target.closest('.bm-act-btn--copy');
            if (copyBtn) {
                e.stopPropagation();
                const textToCopy = copyBtn.getAttribute('data-copy');
                if (textToCopy && window.BMLib) {
                    window.BMLib.copyToClipboard(textToCopy);
                    helpers.showToast('Đã sao chép đường dẫn!', 'info', 2000);
                }
                return;
            }

            const previewBtn = e.target.closest('.btn-preview-file');
            if (previewBtn) {
                e.stopPropagation();
                modals.openFileModal(
                    previewBtn.dataset.name || 'Xem trước File',
                    previewBtn.dataset.type, 
                    previewBtn.dataset.url
                );
                return;
            }

            const renameBtn = e.target.closest('.btn-rename-item');
            if (renameBtn) {
                e.stopPropagation();
                const item = renameBtn.closest('.bm-item');
                if (!item) return;

                state.targetItemForRename = item;
                const rawName = item.dataset.rawName || '';
                
                // Cấu hình Modal sang chế độ Rename
                const modalEl = document.getElementById("modalFolderRename");
                const titleEl = document.getElementById("modalFolderRenameTitle");
                const inputRename = modalEl?.querySelector(".input-folder-rename-shared");

                if (modalEl) modalEl.dataset.mode = "rename";
                
                if (titleEl) {
                    titleEl.setAttribute("data-i18n", "modal_rename_title");
                    const currentLang = typeof i18n !== 'undefined' ? i18n.getCurrentLang() : 'vi';
                    titleEl.textContent = LANG_DATA[currentLang]?.["modal_rename_title"] || "Đổi tên:";
                }
                                
                // Nếu là file, có thể cắt bỏ phần mở rộng khi hiện lên input cho người dùng dễ sửa (tùy chọn)
                if (inputRename) {
                    inputRename.value = rawName;
                    // Bôi đen toàn bộ tên để dễ sửa nhanh
                    setTimeout(() => inputRename.select(), 50);
                }

                if (window.BMLib) {
                    window.BMLib.modal('modalFolderRename', { show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true });
                }
                return;
            }

            const deleteBtn = e.target.closest('.btn-delete-item');
            if (deleteBtn) {
                e.stopPropagation();
                const rawName = deleteBtn.closest('.bm-item')?.dataset.rawName;
                if (rawName) modals.deleteItem(rawName);
                return;
            }

            if (e.target.closest('.bm-act-btn')) return;

            const item = e.target.closest('.bm-item');
            if (!item) return;

            if (item.classList.contains('is-folder')) {
                const folderName = item.dataset.folderName;
                const targetPath = (state.currentPath === 'root' || !state.currentPath) 
                    ? folderName 
                    : `${state.currentPath}/${folderName}`;
                    
                helpers.navigateToFolder(targetPath);
            } else {
                // XỬ LÝ CHỌN FILE (CKEditor / TinyMCE / Custom Field)
                const fileUrl = item.dataset.fileUrl;
                const funcNum = urlParams.get('CKEditorFuncNum');

                if (editorType === 'ckeditor' || funcNum) {
                    if (funcNum) {
                        const ckEditorObj = (window.opener && window.opener.CKEDITOR) || (window.parent && window.parent.CKEDITOR);
                        if (ckEditorObj) {
                            ckEditorObj.tools.callFunction(funcNum, fileUrl);
                            if (window.opener) window.close();
                            else if (window.parent && window.parent.Fancybox) window.parent.Fancybox.close();
                            return;
                        }
                    }

                    const targetWin = window.opener || window.parent;
                    if (targetWin) {
                        targetWin.postMessage({ source: 'bm-filemanager', action: 'select_file', url: fileUrl }, '*');
                        if (window.opener) window.close();
                        return;
                    }
                }

                if (editorType === 'tinymce') {
                    const targetWin = window.opener || window.parent;
                    if (targetWin) {
                        if (typeof targetWin.responsive_filemanager_callback === 'function') {
                            targetWin.responsive_filemanager_callback(fileUrl);
                            return;
                        }

                        targetWin.postMessage({ mceAction: 'insert', content: fileUrl, alt: item.dataset.fileName || '' }, '*');
                        if (window.opener) window.close();
                        return;
                    }
                }
                
                if (fieldId && window.parent) {
                    const targetInput = window.parent.document.getElementById(fieldId);
                    if (targetInput) {
                        targetInput.value = fileUrl;
                        targetInput.dispatchEvent(new Event('change', { bubbles: true }));

                        if (typeof window.parent.responsive_filemanager_callback === 'function') {
                            window.parent.responsive_filemanager_callback(fieldId);
                        } else if (window.parent.BMLib && window.parent.BMLib.modal) {
                            window.parent.BMLib.modal('bm-filemanager-modal', 'hide');
                        }
                    }

                    if (window.parent.jQuery && window.parent.jQuery.fancybox) {
                        window.parent.jQuery.fancybox.close();
                    }
                    return;
                }

                modals.openFileModal(
                    item.dataset.fileName || 'Xem trước File',
                    item.dataset.fileType, 
                    item.dataset.viewUrl || fileUrl
                );
            }
        });
    }

    // Tải dữ liệu ban đầu
    renderItems(state.currentPath);
};

// Khởi chạy khi DOM đã load thành công
document.addEventListener("DOMContentLoaded", () => {
    init();
});