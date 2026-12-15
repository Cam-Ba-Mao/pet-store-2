const handlChangeBlogName = () => {
    const blogname = document.getElementById('blogname');
    if (blogname) {
        blogname.addEventListener('input', () => {
            const selectors = ['a.site-name .title', '.site-icon-preview-site-title'];
            
            selectors.forEach(sel => {
                const element = document.querySelector(sel);
                // Kiểm tra nếu element khác null thì mới gán giá trị
                if (element) {
                    element.textContent = blogname.value;
                }
            });
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    handlChangeBlogName();
});