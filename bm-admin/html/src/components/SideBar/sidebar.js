(function () {

    const hoverShowSubmenu = function () {
        // Hover cho menu cấp 1
        document.querySelectorAll('.bm-admin-sidebar > ul > li:not(.line)').forEach(li => {
            li.addEventListener('mouseenter', () => {
                const subMenu = li.querySelector('.sub-menu');
                if ((!subMenu || !isVisible(subMenu)) && !li.classList.contains('hover')) {
                    const dropdown = li.querySelector('.dropdown-menu');
                    if (dropdown) dropdown.style.display = 'block';
                    li.classList.add('hover');
                }
            });

            li.addEventListener('mouseleave', () => {
                const dropdown = li.querySelector('.dropdown-menu');
                if (dropdown) dropdown.style.display = 'none';
                li.classList.remove('hover');
            });
        });

        // Hover cho dropdown cấp con
        document.querySelectorAll('[dropdown] > li').forEach(li => {
            li.addEventListener('mouseenter', () => {
                const ul = li.querySelector('ul');
                if (ul) ul.style.display = 'block';
                li.classList.add('active');
            });
            li.addEventListener('mouseleave', () => {
                const ul = li.querySelector('ul');
                if (ul) ul.style.display = 'none';
                li.classList.remove('active');
            });
        });
    };

    const buttonCollapseMenu = () => {
        // Toggle menu desktop
        const btnCollapse = document.querySelector('.bm-collapse-admin-menu');
        if (btnCollapse) {
            btnCollapse.addEventListener('click', e => {
                e.preventDefault();
                document.body.classList.toggle('sidebar-collapse');
                document.querySelector('.bm-admin-sidebar')?.classList.toggle('folded');

                const icon = btnCollapse.querySelector('.fa-solid');
                if (icon?.classList.contains('fa-arrow-circle-left')) {
                    icon.classList.remove('fa-arrow-circle-left');
                    icon.classList.add('fa-arrow-circle-right');
                    localStorage.setItem('sidebar', 'true');
                } else {
                    icon?.classList.remove('fa-arrow-circle-right');
                    icon?.classList.add('fa-arrow-circle-left');
                    localStorage.removeItem('sidebar');
                }
            });
        }

        // Toggle menu mobile
        const btnMobile = document.querySelector('.bm-collapse-menu-mobile');
        if (btnMobile) {
            btnMobile.addEventListener('click', e => {
                e.preventDefault();
                document.body.classList.toggle('sidebar-collapse');
                const sidebar = document.querySelector('.bm-admin-sidebar');
                sidebar?.classList.toggle('folded');

                if (sidebar?.classList.contains('folded')) {
                    localStorage.setItem('sidebar', 'true');
                } else {
                    localStorage.removeItem('sidebar');
                }
            });
        }
    };

    function sidebarCheck() {
        if (localStorage.getItem('sidebar')) {
            document.body.classList.add('sidebar-collapse');
            const sidebar = document.querySelector('.bm-admin-sidebar');
            sidebar?.classList.add('folded');

            const icon = document.querySelector('.bm-collapse-admin-menu .fa-solid');
            if (icon) {
                icon.classList.remove('fa-arrow-circle-left');
                icon.classList.add('fa-arrow-circle-right');
            }
        }
    }

    function isVisible(el) {
        if (!el) return false;
        const style = window.getComputedStyle(el);
        return (
            style.display !== 'none' &&
            style.visibility !== 'hidden' &&
            style.opacity !== '0' &&
            el.offsetParent !== null
        );
    }

    const handleDropdownSidebar = () => {        
        // 1. Tạo duy nhất 1 hộp chứa dropdown dùng chung ngoài body (nếu chưa có)
        let sharedDropdown = document.querySelector('.dropdown-menu-sidebar[dropdown-shared]');
        if (!sharedDropdown) {
            sharedDropdown = document.createElement('ul');
            sharedDropdown.className = 'dropdown-menu-sidebar';
            sharedDropdown.setAttribute('dropdown-shared', '');
            sharedDropdown.style.position = 'absolute';
            sharedDropdown.style.display = 'none';
            document.body.appendChild(sharedDropdown);
            
            // Giữ dropdown luôn mở nếu người dùng rê chuột từ menu vào chính nó
            sharedDropdown.addEventListener('mouseenter', () => {
                // Xóa đếm ngược ẩn menu khi chuột đã vào trong dropdown dùng chung
                clearTimeout(window.sharedDropdownHideTimeout);
            });

            sharedDropdown.addEventListener('mouseleave', () => {
                sharedDropdown.style.display = 'none';
            });
        }

        // 2. Lắng nghe sự kiện hover trên từng mục menu chính
        document.querySelectorAll('.bm-admin-sidebar > ul > li').forEach(li => {
            if (li.classList.contains('active')) return;
            const subMenu = li.querySelector('.sub-menu');
            if (!subMenu) return;

            // Khi rê chuột vào mục menu cha
            li.addEventListener('mouseenter', () => {
                clearTimeout(window.sharedDropdownHideTimeout);
                
                // Cập nhật nội dung mới từ sub-menu hiện tại vào hộp dùng chung
                sharedDropdown.innerHTML = subMenu.innerHTML;
                sharedDropdown.classList.remove("is-turn-up"); // reset class quay lên

                // Tính toán vị trí hiển thị chuẩn xác
                const rect = li.getBoundingClientRect();
                const windowWidth = window.innerWidth;
                const windowHeight = window.innerHeight;
                const spacing = 4;

                // Hiển thị tạm để lấy kích thước thật của nội dung mới nạp vào
                sharedDropdown.style.visibility = 'hidden';
                sharedDropdown.style.display = 'block';
                const dropdownWidth = sharedDropdown.offsetWidth;
                const dropdownHeight = sharedDropdown.offsetHeight;
                sharedDropdown.style.visibility = 'visible';

                let adjustedLeft = rect.right + window.scrollX;
                let adjustedTop = rect.top + window.scrollY;

                // Xử lý tràn màn hình bên phải
                if (adjustedLeft + dropdownWidth > windowWidth) {
                    adjustedLeft = windowWidth - dropdownWidth - spacing;
                }

                // Xử lý tràn màn hình phía dưới (quay ngược menu lên)
                if (windowHeight - rect.bottom < dropdownHeight) {
                    sharedDropdown.classList.add("is-turn-up");
                    adjustedTop = rect.bottom + window.scrollY - dropdownHeight;
                }

                // Áp dụng tọa độ thực tế
                sharedDropdown.style.top = `${adjustedTop}px`;
                sharedDropdown.style.left = `${adjustedLeft}px`;
            });

            // Khi rời chuột khỏi mục menu cha
            li.addEventListener('mouseleave', () => {
                // Gắn timeout vào đối tượng window để tất cả các li dùng chung 1 bộ đếm ngược duy nhất
                window.sharedDropdownHideTimeout = setTimeout(() => {
                    sharedDropdown.style.display = 'none';
                }, 80); // Tăng lên 80ms để trải nghiệm di chuột mượt mà hơn, không bị hụt
            });
        });
    };

    // Dùng Polling AJAX thay thế cho SSE EventSource
    let noticeInterval = null;

    function handleNoticeAjax() {
        if (!location.pathname.startsWith('/bm-admin')) return;

        const fetchNotice = () => {
            // Lấy CSRF Token nếu cần
            const bodyData = new URLSearchParams({
                _token: bm_vars.csrf_token,
                action: 'admin_notice',
            });

            fetch(bm_vars.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: bodyData
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(response => {
                const sidebar = document.querySelector(".bm-admin-sidebar");
                if (!sidebar) return;

                // 1. Xử lý Đổi Document Title
                if (response.num > 0) {
                    if (!sidebar.dataset.title) {
                        sidebar.dataset.title = document.title;
                    }
                    document.title = response.notice;
                } else if (sidebar.dataset.title) {
                    document.title = sidebar.dataset.title;
                    delete sidebar.dataset.title;
                }

                // 2. Cập nhật Badge trên Menu Sidebar
                if (Array.isArray(response.hooks)) {
                    response.hooks.forEach(obj => {
                        const node = document.getElementById("menu-" + obj.hook);
                        if (!node) return;

                        let small = node.querySelector("small");
                        
                        if (obj.notice) {
                            // Nếu có thông báo mới -> Thêm hoặc thay thế badge
                            if (!small) {
                                let a = node.querySelector("a");
                                if (a) a.insertAdjacentHTML("beforeend", obj.notice);
                            } else {
                                small.outerHTML = obj.notice;
                            }
                        } else {
                            // Nếu không có thông báo -> Xóa badge
                            if (small) small.remove();
                        }
                    });
                }
            })
            .catch(err => {
                console.error("❌ Lỗi Fetch Admin Notice:", err);
            });
        };

        // Hàm bắt đầu Polling với chu kỳ 10 giây
        const startPolling = () => {
            fetchNotice(); // Gọi ngay lập tức lần đầu
            if (noticeInterval) clearInterval(noticeInterval);
            noticeInterval = setInterval(fetchNotice, 10000); // 10 giây / lần
        };

        // Hàm dừng Polling
        const stopPolling = () => {
            if (noticeInterval) {
                clearInterval(noticeInterval);
                noticeInterval = null;
            }
        };

        // 1. Khởi chạy Polling lần đầu tiên nếu tab đang active
        if (!document.hidden) {
            startPolling();
        }

        // 2. Lắng nghe sự kiện chuyển/ẩn tab trình duyệt
        document.addEventListener("visibilitychange", () => {
            if (document.hidden) {
                // Tab bị ẩn / người dùng chuyển sang tab khác -> Ngừng gửi request
                stopPolling();
            } else {
                // Người dùng quay lại tab -> Kích hoạt lại ngay lập tức
                startPolling();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        hoverShowSubmenu();
        buttonCollapseMenu();
        sidebarCheck();
        handleDropdownSidebar();
        handleNoticeAjax();

        document.querySelectorAll('.bm-adminbar .dropdown-menu > li').forEach(function(item) {
            item.addEventListener('mouseenter', function() {
                const submenu = item.querySelector('.dropdown-submenu');
                if (submenu) submenu.style.display = 'block';
            });
            item.addEventListener('mouseleave', function() {
                const submenu = item.querySelector('.dropdown-submenu');
                if (submenu) submenu.style.display = 'none';
            });
        });

        window.addEventListener('resize', () => {
            // Có thể thêm xử lý nếu cần
        });
    });

})();