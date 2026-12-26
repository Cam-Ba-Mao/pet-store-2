import { state, config, mockData } from './01-config.js';
import { helpers } from './02-helpers.js';
import { renderItems } from './06-render.js';
import { deleteItems } from './10-trash.js';

export const modals = {
    // Cập nhật trong file 07-modals.js của bạn
    openFileModal: async (name, type, url) => {
        const titleEl = document.getElementById('modalFileTitle');
        const bodyEl = document.getElementById('modalFileBody');
        if (!titleEl || !bodyEl) return;

        titleEl.textContent = name;
        bodyEl.innerHTML = 'Đang tải nội dung...';

        if (type === 'image') {
            // Thêm style="display: none;" cho thẻ img gốc để không bị nhân đôi hình
            bodyEl.innerHTML = `
                <div style="display: flex; justify-content: center; align-items: center; height: 70vh; overflow: hidden; background-color: #f0f0f0; background-image: linear-gradient(45deg, #e0e0e0 25%, transparent 25%), linear-gradient(-45deg, #e0e0e0 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e0e0e0 75%), linear-gradient(-45deg, transparent 75%, #e0e0e0 75%); background-size: 20px 20px; background-position: 0 0, 0 10px, 10px -10px, -10px 0px; border-radius: 4px; position: relative;">
                    <img id="bmViewerImage" src="${url}" alt="${name}" style="display: none;" />
                </div>
            `;
            // bodyEl.innerHTML = `<img src="${url}" alt="${name}" style="max-width: 100%; max-height: 70vh; object-fit: contain;" />`;

            setTimeout(() => {
                const imgEl = document.getElementById('bmViewerImage');
                if (!imgEl) return;

                if (imgEl._viewer) {
                    imgEl._viewer.destroy();
                }

                const viewer = new Viewer(imgEl, {
                    inline: true,
                    button: false,
                    navbar: false,
                    title: false,
                    toolbar: {
                        zoomIn: 1,
                        zoomOut: 1,
                        reset: 1,
                        rotateLeft: 1,
                        rotateRight: 1,
                        flipHorizontal: 1,
                        flipVertical: 1,
                    },
                    hidden: function () {
                        viewer.destroy();
                    },
                });
                imgEl._viewer = viewer;
            }, 50);
        }
        else if (type === 'pdf') {
            bodyEl.innerHTML = `<iframe src="${url}" style="width: 100%; height: 70vh; border: none;"></iframe>`;
        } 
        else if (type === 'video') {
            bodyEl.innerHTML = `<video src="${url}" controls autoplay style="max-width: 100%; max-height: 70vh;"></video>`;
        } 
        else if (type === 'audio' || type === 'mp3') {
            bodyEl.innerHTML = `<audio src="${url}" controls autoplay style="width: 100%; margin: 20px 0;"></audio>`;
        } 
        else {
            bodyEl.innerHTML = `<p>Không hỗ trợ đọc nội dung file.</p>`;
        }

        if (window.BMLib) {
            window.BMLib.modal('modalFilePreview', { 
                show: true, 
                position: 'center', 
                animation: 'fade',
                backdrop: 'static', 
                onClose: () => { 
                    // Xóa nội dung và hủy viewer khi đóng modal
                    const imgEl = document.getElementById('bmViewerImage');
                    if (imgEl && imgEl._viewer) {
                        imgEl._viewer.destroy();
                    }
                    document.getElementById('modalFileBody').innerHTML = '';
                }
            });
        }
    },

    deleteItem: (name) => {
        if (window.bm_vars?.use_mock) {
            if (mockData[state.currentPath]) mockData[state.currentPath] = mockData[state.currentPath].filter(i => i.name !== name);
            renderItems(state.currentPath);
            return;
        }
        deleteItems([name]);
    },

    initFolderAndRenameModals: () => {
        // Nút Copyright & Refresh
        document.addEventListener('click', function(event) {
            if (event.target.closest(".bm-btn-copyright") && window.BMLib) {
                window.BMLib.modal('modalCopyright', { show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true });
            }
            if (event.target.closest(".bm-btn-refresh")) location.reload();
            
            // Mở modal ở chế độ "Tạo thư mục"
            if (event.target.closest(".bm-btn-create-folder") && window.BMLib) {
                const modalEl = document.getElementById("modalFolderRename");
                const titleEl = document.getElementById("modalFolderRenameTitle");
                const inputName = modalEl?.querySelector(".input-folder-rename-shared");
                
                if (modalEl) modalEl.dataset.mode = "create";
                // 👇 Gán đúng key i18n và cập nhật text theo ngôn ngữ hiện tại
                if (titleEl) {
                    titleEl.setAttribute("data-i18n", "modal_enter_folder_title");
                    const currentLang = typeof i18n !== 'undefined' ? i18n.getCurrentLang() : 'vi';
                    titleEl.textContent = LANG_DATA[currentLang]?.["modal_enter_folder_title"] || "Nhập tên thư mục:";
                }
                if (inputName) inputName.value = "";

                window.BMLib.modal('modalFolderRename', {
                    show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true,
                    onShown: () => inputName?.focus()
                });
            }
        });

        // Xử lý sự kiện trong Modal Gộp (Tạo thư mục & Đổi tên)
        const modalEl = document.getElementById("modalFolderRename");
        if (modalEl) {
            const inputName = modalEl.querySelector(".input-folder-rename-shared");
            const btnCancel = modalEl.querySelector(".btn-folder-rename-cancel");
            const btnOk = modalEl.querySelector(".btn-folder-rename-ok");

            const closeModal = () => {
                if (inputName) inputName.value = "";
                if (window.BMLib) window.BMLib.modal("modalFolderRename", "hide");
                state.targetItemForRename = null;
            };

            btnCancel?.addEventListener("click", closeModal);

            const handleConfirm = async () => {
                const val = inputName?.value.trim();
                const mode = modalEl.dataset.mode; // 'create' hoặc 'rename'

                if (!val) {
                    helpers.showToast("Vui lòng nhập tên hợp lệ!", "warning");
                    inputName?.focus();
                    return;
                }

                // 1. Khi tạo thư mục thành công / thất bại:
                if (mode === "create") {
                    // --- XỬ LÝ TẠO THƯ MỤC ---
                    if (window.bm_vars?.use_mock) {
                        if (!mockData[state.currentPath]) mockData[state.currentPath] = [];
                        mockData[state.currentPath].unshift({ type: 'folder', name: val, date: helpers.getFormattedDate() });
                        renderItems(state.currentPath);
                        helpers.showToast(helpers.getTrans('toast_create_folder_success', 'Tạo thư mục thành công!'), 'success');
                    } else {
                        const result = await helpers.apiRequest('create_folder', { name: val });
                        if (result.status === 'success') {
                            renderItems(state.currentPath);
                            helpers.showToast(helpers.getTrans('toast_create_folder_success', 'Tạo thư mục thành công!'), 'success');
                        } else {
                            helpers.showToast(result.message || getTrans('toast_create_folder_fail', 'Tạo thư mục thất bại!'), 'error', 6000);
                        }
                    }
                } else if (mode === "rename") {
                    // --- XỬ LÝ ĐỔI TÊN ---
                    let newName = val;
                    if (!state.targetItemForRename) return;

                    const oldRawName = state.targetItemForRename.dataset.rawName;
                    const isFolder = state.targetItemForRename.classList.contains('is-folder');

                    if (!isFolder && oldRawName.includes('.')) {
                        const oldExt = oldRawName.split('.').pop();
                        if (!newName.toLowerCase().endsWith('.' + oldExt.toLowerCase())) {
                            newName = `${newName}.${oldExt}`;
                        }
                    }

                    if (window.bm_vars?.use_mock) {
                        const itemsList = mockData[state.currentPath] || [];
                        const itemObj = itemsList.find(i => i.name === oldRawName);
                        if (itemObj) {
                            itemObj.name = newName;
                            if (itemObj.type === 'folder' && mockData[oldRawName]) {
                                mockData[newName] = mockData[oldRawName];
                                delete mockData[oldRawName];
                            }
                        }
                        renderItems(state.currentPath);
                        helpers.showToast(helpers.getTrans('toast_rename_success', 'Đổi tên thành công!'), 'success');
                    } else {
                        const result = await helpers.apiRequest('rename', { oldName: oldRawName, newName });
                        if (result.status === 'success') {
                            renderItems(state.currentPath);
                            helpers.showToast(helpers.getTrans('toast_rename_success', 'Đổi tên thành công!'), 'success');
                        } else {
                            helpers.showToast(result.message || getTrans('toast_rename_fail', 'Đổi tên thất bại!'), 'error', 6000);
                        }
                    }
                }

                closeModal();
            };

            btnOk?.addEventListener("click", handleConfirm);
            inputName?.addEventListener("keydown", (e) => {
                if (e.key === "Enter") {
                    e.preventDefault();
                    handleConfirm();
                }
            });
        }
    },

    initUploadModal: () => {
        const btnUploadTrigger = document.querySelector(".bm-toolbar__left .bm-btn__primary");
        const btnBackFiles = document.getElementById("bmBtnBackFiles");

        btnUploadTrigger?.addEventListener("click", () => window.BMLib && window.BMLib.modal("modalUpload", { show: true, animation: "fade", position: "center", backdrop: "static", keyboard: true }));
        btnBackFiles?.addEventListener("click", () => window.BMLib && window.BMLib.modal("modalUpload", "hide"));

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

        if (totalProgressBar) totalProgressBar.style.width = '0%';
        if (totalPercentText) totalPercentText.textContent = '0%';

        btnStartUpload?.addEventListener("click", async () => {
            const filesToUpload = pendingFiles.filter(f => f.progress < 100);
            if (filesToUpload.length === 0) {
                helpers.showToast(helpers.getTrans('toast_select_at_least_one', "Vui lòng chọn ít nhất một file để upload!"), "warning");
                return;
            }

            isUploading = true;
            btnStartUpload.disabled = true;
            if (progressTotalContainer) progressTotalContainer.style.display = "block";

            if (window.bm_vars?.use_mock) {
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
                            if (!mockData[state.currentPath]) mockData[state.currentPath] = [];
                            mockData[state.currentPath].unshift({
                                type: 'file',
                                fileType: helpers.detectFileType(ext),
                                name: itemObj.file.name.replace(/\.[^/.]+$/, ""),
                                ext: ext,
                                size: (itemObj.file.size / 1024).toFixed(0) + " KB",
                                date: helpers.getFormattedDate(),
                                url: URL.createObjectURL(itemObj.file)
                            });

                            renderItems(state.currentPath);

                            if (completedCount === filesToUpload.length) {
                                isUploading = false;
                                btnStartUpload.disabled = false;
                                helpers.showToast(helpers.getTrans('toast_upload_all_success', "Tất cả file đã tải lên thành công!"), 'success', 2500);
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
            const csrfToken = config.getCsrfToken();
            formData.append('csrf_token', csrfToken);
            formData.append('fldr', state.currentPath);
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
                            helpers.showToast(result.message || "Tải lên thành công!", 'success');
                            renderItems(state.currentPath);
                        } else {
                            helpers.showToast(result.message || "Tải lên thất bại", 'error', 6000);
                            filesToUpload.forEach(itemObj => itemObj.status = "Lỗi");
                            renderPendingFiles();
                        }
                    } catch (e) {
                        helpers.showToast("Lỗi phản hồi từ máy chủ!", 'error', 6000);
                    }
                } else {
                    helpers.showToast(`Lỗi máy chủ (${xhr.status})!`, 'error', 6000);
                }
            });

            xhr.open("POST", `${window.bm_vars.api_url}?action=upload&fldr=${encodeURIComponent(state.currentPath)}`, true);
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            xhr.send(formData);
        });

        document.getElementById("bmBtnStartUrlUpload")?.addEventListener("click", async () => {
            const bmUrlInput = document.getElementById("bmUrlInput");
            const fileUrl = bmUrlInput?.value.trim();
            if (!fileUrl) return helpers.showToast(helpers.getTrans('toast_url_empty', "Vui lòng nhập đường dẫn URL hợp lệ!"), "warning");
            if (window.bm_vars?.use_mock) return helpers.showToast(helpers.getTrans('toast_url_mock_unsupported', "Chức năng tải từ URL chưa hỗ trợ ở chế độ MOCK!"));

            const result = await helpers.apiRequest('upload_url', { url: fileUrl });
            if (result.status === 'success') {
                helpers.showToast(helpers.getTrans('toast_url_success', "Tải file từ URL thành công!"), 'success');
                if (bmUrlInput) bmUrlInput.value = "";
                renderItems(state.currentPath);
            } else {
                helpers.showToast(result.message || helpers.getTrans('toast_url_fail', "Không thể tải tệp từ URL!"), 'error', 6000);
            }
        });

        function updateOverallProgress() {
            if (pendingFiles.length === 0) return;
            const avgProgress = Math.round(pendingFiles.reduce((acc, item) => acc + item.progress, 0) / pendingFiles.length);
            if (totalProgressBar) totalProgressBar.style.width = `${avgProgress}%`;
            if (totalPercentText) totalPercentText.textContent = `${avgProgress}%`;
        }
    },

    initLanguageModal: () => {
        const selectLang = document.getElementById("new_lang_select");
        const modalLangEl = document.getElementById("modalLanguage");
        const currentLang = new URLSearchParams(window.location.search).get("lang") || "vi";
        if (selectLang) selectLang.value = currentLang;

        if (typeof window.BMSelect === "function" && selectLang) window.BMSelect('#new_lang_select', { floating: true });

        document.addEventListener("click", (e) => {
            if (e.target.closest(".bm-btn-lang") && window.BMLib) {
                window.BMLib.modal('modalLanguage', { show: true, animation: 'fade', position: 'center', backdrop: 'static', keyboard: true });
            }
        });

        if (modalLangEl) {
            modalLangEl.querySelector(".btn-ok-lang")?.addEventListener("click", () => {
                const url = new URL(window.location.href);
                url.searchParams.set("lang", selectLang ? selectLang.value : "vi");
                window.location.href = url.toString();
            });
            modalLangEl.querySelector(".btn-cancel-lang")?.addEventListener("click", () => window.BMLib && window.BMLib.modal("modalLanguage", "hide"));
        }
    }
};