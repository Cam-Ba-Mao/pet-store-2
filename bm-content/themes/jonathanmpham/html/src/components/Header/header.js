(function () {
    const body = document.body;
   
    const handleNavCollapse = function () {
        const toggler = document.querySelector('.bm-header-toggler');
        const sidebarMenu = document.querySelector('.bm-sidebar-menu');

        if (!toggler || !sidebarMenu) return;

        toggler.addEventListener('click', function () {
            // Toggle class cho chính nó và sidebarMenu
            sidebarMenu.classList.toggle('is-active');

            if (typeof openPopupOverlay === "function") openPopupOverlay();

            // Kiểm tra nếu menu vừa bị đóng (không còn class is-active)
            if (!sidebarMenu.classList.contains('is-active')) {
                
                // Xóa class caret ở các menu con
                document.querySelectorAll('.menu-item-has-children').forEach(item => {
                    item.classList.remove('caret');
                });

                // Ẩn tất cả các sub-menu
                document.querySelectorAll('.sub-menu').forEach(subMenu => {
                    subMenu.classList.remove('is-show');
                });

                if (typeof closePopupOverlay === "function") closePopupOverlay();
            }

            // 2. Đóng popup (Sử dụng Event Delegation cho các nút đóng)
            document.addEventListener('click', function (e) {
                const isCloseBtn = e.target.closest('#sidebar-menu-close');
                
                if (isCloseBtn) {
                    e.preventDefault();
                    if (sidebarMenu) {
                        sidebarMenu.classList.remove('is-active');
                        if (typeof closePopupOverlay === 'function') closePopupOverlay();
                    }
                }

                // 3. Click vào lớp overlay để đóng (Click outside)
                if (e.target.classList.contains('bm-popup-overlay')) {
                    if (sidebarMenu) {
                        sidebarMenu.classList.remove('is-active');
                        if (typeof closePopupOverlay === 'function') closePopupOverlay();
                    }
                }
            });
        });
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

    const handleSearch = () => {
        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('.bm-btn-search');
            if (!trigger) return;

            e.preventDefault();

            BMLib.modal("searchModal", {
                animation: "fade", // fade, zoom, bounce, flip
                position: "center",  // top, center, bottom
                backdrop: "static",
            });
        });

        if (typeof BMLib.placeholder === "function") {
            const inputEl = document.querySelector('.bm-search-form input');
            
            // Lấy danh sách text từ attribute data-placeholders, nếu không có thì fallback về mảng mặc định
            let placeholderTexts = ["Bạn cần tìm gì..", "Nhập nội dung tìm kiếm.."];
            
            if (inputEl && inputEl.dataset.placeholders) {
                try {
                    placeholderTexts = JSON.parse(inputEl.dataset.placeholders);
                } catch (err) {
                    console.error("Lỗi parse placeholders JSON:", err);
                }
            }

            const typewriter = BMLib.placeholder('.bm-search-form input', {
                text: placeholderTexts,
                delay: 30,
                pause: 2000
            });

            // Kích hoạt hiệu ứng chạy
            typewriter.start();
        }
    };

    document.addEventListener('DOMContentLoaded',function(e) {
        handleNavCollapse();
        handleReizeMenuNav();
        handleSubMenu();
        handleSearch();
    });

    let resizeTimer;
        
    window.addEventListener("resize", function () {
        handleReizeMenuNav();
        clearTimeout(resizeTimer);
    });

})();