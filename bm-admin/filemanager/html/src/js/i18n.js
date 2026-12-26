const i18n = {
    loadLang(lang) {
        try {
            let translations = LANG_DATA[lang] || LANG_DATA['vi'];
            
            // Dịch nội dung chữ (Text Content)
            this.applyTranslations(translations);
            
            // Dịch Thuộc tính (Attributes: placeholder, title, alt...)
            this.applyAttributeTranslations(translations);
        } catch (error) {
            console.error("Lỗi khi tải ngôn ngữ:", error);
        }
    },

    // 1. Xử lý textContent thông thường
    applyTranslations(translations) {
        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (translations && translations[key] !== undefined) {
                el.textContent = translations[key];
            }
        });
    },

    // 2. Xử lý thuộc tính (data-i18n-attr="attrName:key")
    applyAttributeTranslations(translations) {
        document.querySelectorAll('[data-i18n-attr]').forEach(el => {
            const attrValue = el.getAttribute('data-i18n-attr'); // Vd: "placeholder:search_placeholder,title:close_title"
            if (!attrValue) return;

            // Tách các cặp attr:key
            const pairs = attrValue.split(',');
            pairs.forEach(pair => {
                const [attr, key] = pair.split(':').map(item => item.trim());
                if (attr && key && translations && translations[key] !== undefined) {
                    el.setAttribute(attr, translations[key]);
                }
            });
        });
    },

    getCurrentLang() {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('lang') || 'vi';
    },

    init() {
        const currentLang = this.getCurrentLang();
        this.loadLang(currentLang);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    i18n.init();
});