(function () {

    function DemoAdminBarMode() {
        const enableAdminBar = document.querySelector('#enable-admin-bar');
        if (!enableAdminBar) return;

        enableAdminBar.addEventListener('change', function () {
            const adminBarModeStatus = this.checked;

            if (adminBarModeStatus) {
                document.documentElement.classList.add('admin-bar-html');
                document.body.classList.add('admin-bar');

                // Tạo admin bar nếu chưa có
                if (!document.querySelector('#wpadminbar')) {
                    const adminBar = document.createElement('div');
                    adminBar.id = 'wpadminbar';
                    adminBar.textContent = 'WP Admin bar';
                    document.body.appendChild(adminBar);
                }
            } else {
                document.documentElement.classList.remove('admin-bar-html');
                document.body.classList.remove('admin-bar');

                const adminBar = document.querySelector('#wpadminbar');
                if (adminBar) adminBar.remove();

                document.querySelectorAll('.js-bm-navbar').forEach(el => {
                    el.style.marginTop = '';
                });
            }

            // Chỉ chạy logic scroll nếu màn hình nhỏ hơn hoặc bằng 600px
            if (window.innerWidth <= 600) {
                DemoNavbarMove();

                window.addEventListener('scroll', DemoNavbarMove);
            }

            function DemoNavbarMove() {
                const top = window.scrollY;
                const offsetTop = 46 - top > 0 ? 46 - top : 0;

                const wpadminbar = document.querySelector('#wpadminbar');
                const navbars = document.querySelectorAll('.js-bm-navbar');

                if (wpadminbar && navbars.length) {
                    navbars.forEach(el => {
                        el.style.marginTop = `${offsetTop}px`;
                    });
                } else {
                    navbars.forEach(el => {
                        el.style.marginTop = '';
                    });
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        DemoAdminBarMode();
    });

})();
