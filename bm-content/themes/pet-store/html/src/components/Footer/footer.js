(function () {
    // Nút lên đầu trang
    document.addEventListener('DOMContentLoaded', () => {
        const button = document.querySelector('.bm-scroll-to-top');
        if (!button) return;

        button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

        const update = () => button.classList.toggle('visible', window.scrollY > 600);
        window.addEventListener('scroll', update, { passive: true });
        update();
    });
})();
