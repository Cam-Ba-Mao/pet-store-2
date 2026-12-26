import { config, state } from './01-config.js';
import { renderItems } from './06-render.js';

export const helpers = {
    // Hàm lấy câu dịch theo key và ngôn ngữ hiện tại
    getTrans: (key, fallback) => {
        const currentLang = typeof i18n !== 'undefined' ? i18n.getCurrentLang() : 'vi';
        return (typeof LANG_DATA !== 'undefined' && LANG_DATA[currentLang]?.[key]) || fallback;
    },

    showToast: (title, type = 'info', duration = 3000) => {
        if (window.BMLib?.toast) {
            window.BMLib.toast({ type, title, duration, showProgress: true });
        }
    },

    apiRequest: async (action, data = {}, params = {}) => {
        const csrfToken = config.getCsrfToken();
        const query = new URLSearchParams({ action, fldr: state.currentPath, ...params }).toString();
        const formData = new FormData();
        formData.append('csrf_token', csrfToken);
        Object.entries(data).forEach(([key, val]) => formData.append(key, val));

        try {
            const res = await fetch(`${window.bm_vars.api_url}?${query}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });
            return await res.json();
        } catch (err) {
            console.error(`Lỗi API [${action}]:`, err);
            return { status: 'error', message: 'Lỗi kết nối máy chủ!' };
        }
    },

    getItems: (selector = ".bm-item:not(.is-back-btn)") => document.querySelectorAll(selector),

    // Tên file có thể chứa ký tự HTML
    escapeHtml: (text) => String(text ?? '').replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`),

    // Thư mục đang mở, tính từ uploads/. Thư mục gốc là chuỗi rỗng
    currentFolder: () => (state.currentPath || '').replace(/^root(\/|$)/, ''),

    // Đường dẫn của một mục trong thư mục đang mở
    itemPath: (name) => [helpers.currentFolder(), name].filter(Boolean).join('/'),

    navigateToFolder: (folderPath) => {
        state.currentPath = folderPath || 'root';

        const url = new URL(window.location.href);
        if (folderPath && folderPath !== 'root') {
            url.searchParams.set('fldr', folderPath);
        } else {
            url.searchParams.delete('fldr');
        }

        window.history.pushState({ path: state.currentPath }, '', url.toString());

        // Từ khóa chỉ áp dụng cho thư mục vừa tìm
        state.keyword = '';
        const searchInput = document.querySelector('.bm-search-input');
        if (searchInput) searchInput.value = '';

        renderItems(state.currentPath);
    },

    clearCutStyle: () => {
        document.querySelectorAll(".bm-item.is-cut").forEach(el => el.classList.remove("is-cut"));
    }
};
