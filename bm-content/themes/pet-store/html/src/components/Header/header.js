(function () {
    const isMobile = () => window.innerWidth < 992;

    function initMenu() {
        const header = document.querySelector('.bm-header');
        const nav = document.getElementById('bm-nav');
        const toggler = document.querySelector('.bm-header-toggler');
        if (!header || !nav || !toggler) return;

        const setOpen = open => {
            if (header.classList.contains('is-active') === open) return;
            header.classList.toggle('is-active', open);
            toggler.setAttribute('aria-expanded', open);
            open ? BMLib.lockBody() : BMLib.unlockBody();
            (open ? nav.querySelector('.bm-nav__close') : toggler).focus();
        };

        // Nút mở menu con, chỉ hiện trên điện thoại
        nav.querySelectorAll('.menu-item-has-children').forEach(item => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'bm-nav__toggle';
            button.setAttribute('aria-label', item.querySelector('a').textContent.trim());
            button.setAttribute('aria-expanded', 'false');
            item.querySelector(':scope > a').after(button);

            button.addEventListener('click', () => {
                const open = item.classList.toggle('caret');
                item.querySelector(':scope > .sub-menu').classList.toggle('is-show', open);
                button.setAttribute('aria-expanded', open);
            });
        });

        toggler.addEventListener('click', () => setOpen(true));
        nav.querySelector('.bm-nav__close').addEventListener('click', () => setOpen(false));
        // Bấm vào lớp mờ (thuộc chính header) hoặc phím Esc thì đóng
        header.addEventListener('click', e => e.target === header && setOpen(false));
        document.addEventListener('keydown', e => e.key === 'Escape' && setOpen(false));
        window.addEventListener('resize', () => !isMobile() && setOpen(false));
    }

    // body có class scroll-down khi cuộn xuống, scroll-up khi cuộn lên
    function initScrollDirection() {
        let last = window.scrollY;

        window.addEventListener('scroll', () => {
            const current = window.scrollY;
            if (Math.abs(current - last) < 6) return;

            const down = current > last && current > 80;
            document.body.classList.toggle('scroll-down', down);
            document.body.classList.toggle('scroll-up', !down && current > 0);
            last = current;
        }, { passive: true });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMenu();
        initScrollDirection();
    });
})();
