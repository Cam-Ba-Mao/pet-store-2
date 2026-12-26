import { config, state, fileTypeMap, mockData } from './01-config.js';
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

    getFormattedDate: () => {
        const d = new Date();
        return `${String(d.getFullYear()).slice(-2)}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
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

    detectFileType: (ext) => {
        ext = (ext || '').toLowerCase();
        for (const [type, exts] of Object.entries(fileTypeMap)) {
            if (exts.includes(ext)) return type;
        }
        return 'file';
    },

    navigateToFolder: (folderPath) => {
        state.currentPath = folderPath || 'root';

        const url = new URL(window.location.href);
        if (folderPath && folderPath !== 'root') {
            url.searchParams.set('fldr', folderPath);
        } else {
            url.searchParams.delete('fldr');
        }

        window.history.pushState({ path: state.currentPath }, '', url.toString());

        state.currentPage = 1;
        state.hasMore = true;
        renderItems(state.currentPath, 1, false);
    },

    parseSizeToBytes: (sizeStr) => {
        if (!sizeStr || sizeStr === '-' || sizeStr === '0') return 0;
        const [valStr, unit] = sizeStr.trim().split(/\s+/);
        const val = parseFloat(valStr) || 0;
        const units = { KB: 1024, MB: 1024 ** 2, GB: 1024 ** 3, TB: 1024 ** 4 };
        return val * (units[unit?.toUpperCase()] || 1);
    },

    clearCutStyle: () => {
        document.querySelectorAll(".bm-item.is-cut").forEach(el => el.classList.remove("is-cut"));
    },

    getUniqueName: (path, originalName) => {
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
};