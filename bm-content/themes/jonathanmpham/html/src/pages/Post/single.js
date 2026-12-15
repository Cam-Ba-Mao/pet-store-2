document.addEventListener('DOMContentLoaded', function () {
    var sidebarElement = document.querySelector('.bm-single__col:last-child');

    if (sidebarElement) {
        // Mặc định topSpacing là 85
        var currentTopSpacing = 85;

        // Kiểm tra nếu body có class bm-admin-bar (hoặc admin bar của WP như admin-bar)
        if (document.body.classList.contains('bm-admin-bar')) {
            // Cộng thêm chiều cao của admin bar (ví dụ admin bar cao 40px => 85 + 40 = 125)
            // Hoặc bạn có thể lấy động chiều cao thực tế của thanh admin bar nếu có element cụ thể
            currentTopSpacing += 40; 
        }

        var sidebar = new StickySidebar(sidebarElement, {
            topSpacing: currentTopSpacing,                  
            bottomSpacing: 16,              
            minWidth: 992,                   // Chỉ chạy trên màn hình >= 992px
            innerWrapperSelector: '.bm-single__inner',
            containerSelector: '.bm-single__row'       // Giới hạn trong row bài viết
        });
    }
});