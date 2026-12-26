(function () {
    const body = document.body;
   
    const handleNavCollapse = function () {
        const toggler = document.querySelector('.bm-header-toggler');
        const header = document.querySelector('header.bm-header');
        const popupSearch = document.querySelector('#search-popup');

        if (!toggler || !header) return;

        toggler.addEventListener('click', function () {
            // Toggle class cho chính nó và header
            this.classList.toggle('is-active');
            header.classList.toggle('is-active');

            BMLib.lockBody();

            // Kiểm tra nếu menu vừa bị đóng (không còn class is-active)
            if (!header.classList.contains('is-active')) {
                
                // Xóa class caret ở các menu con
                document.querySelectorAll('.menu-item-has-children').forEach(item => {
                    item.classList.remove('caret');
                });

                // Ẩn tất cả các sub-menu
                document.querySelectorAll('.sub-menu').forEach(subMenu => {
                    subMenu.classList.remove('is-show');
                });

                BMLib.unlockBody();
            }

            // Tắt popup search nếu đang mở
            if (popupSearch && popupSearch.classList.contains('show')) {
                popupSearch.classList.remove('show');
            }
        });
    };

    // https://gist.github.com/ohiosveryown/93015ccc1f43437db6169dbfb18196fa
    const handleScrollHeader = () => {
        let lastScroll = 0;
        const body = document.body;
        const header = document.querySelector(".bm-header");
        const offset = 50; // Chỉ bắt đầu xử lý khi cuộn qua 100px

        window.addEventListener("scroll", () => {
            const currentScroll = window.pageYOffset;

            // Trạng thái ở trên cùng
            if (currentScroll <= 0) {
                body.classList.remove("scroll-up", "scroll-down");
                return;
            }

            // Kiểm tra hướng cuộn
            if (currentScroll > lastScroll && currentScroll > offset) {
                // Cuộn xuống
                body.classList.remove("scroll-up");
                body.classList.add("scroll-down");
            } else if (currentScroll < lastScroll) {
                // Cuộn lên
                body.classList.remove("scroll-down");
                body.classList.add("scroll-up");
            }
            
            lastScroll = currentScroll;
        }, { passive: true }); // Tối ưu performance cho scroll event
    };
    
    const handleSubMenu = function () {
        document.addEventListener('click', function (e) {
            // Tìm phần tử gần nhất có class .menu-item-has-children (tương đương $(this) trong jQuery delegate)
            const element = e.target.closest('.menu-item-has-children');
            
            // Nếu không click trúng menu item hoặc màn hình >= 992px thì thoát
            if (!element || window.innerWidth >= 992) return;

            const subMenu = element.querySelector('.sub-menu');

            if (element.classList.contains('caret')) {
                // Trường hợp 1: Đóng menu hiện tại
                element.classList.remove('caret');
                if (subMenu) subMenu.classList.remove('is-show');
            } else {
                // Trường hợp 2: Mở menu mới
                
                // Xóa .caret của tất cả các menu khác
                document.querySelectorAll('.menu-item-has-children').forEach(item => {
                    item.classList.remove('caret');
                });
                
                // Ẩn tất cả các .sub-menu khác
                document.querySelectorAll('.sub-menu').forEach(menu => {
                    menu.classList.remove('is-show');
                });

                // Thêm class cho phần tử hiện tại
                element.classList.add('caret');
                if (subMenu) subMenu.classList.add('is-show');
            }
        });
    };

    let lastWindowWidth = window.innerWidth; // Lưu kích thước màn hình ban đầu
    const handleReizeMenuNav = () => {
        var wWin = window.innerWidth;
        
        if (lastWindowWidth < 992) {
            document.querySelectorAll(".bm-navbar-nav .sub-menu").forEach(el => {
                el.removeAttribute("style");
                el.classList.remove("is-show");
            });
            document.querySelectorAll(".menu-item-has-children.caret").forEach(el => el.classList.remove("caret"));
        }

        lastWindowWidth = wWin; // Cập nhật lại kích thước màn hình sau khi resize
    }

    document.addEventListener('DOMContentLoaded',function(e) {
        handleNavCollapse();
        handleScrollHeader();
        handleSubMenu();
        handleReizeMenuNav();
    });

    let resizeTimer;
        
    window.addEventListener("resize", function () {
        handleReizeMenuNav();
        clearTimeout(resizeTimer);
    });
})();