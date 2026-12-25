(function () {
    //https://codepen.io/xakunamatata/pen/bGbrdmK
    const tableOfContent = {
        tocSelector: '.bm-toc', // Chọn phần TOC
        itemSelector: 'li', // Mỗi mục trong TOC là thẻ <li>
        linkSelector: 'a[href*="#"]:not([href="#"])', // Chọn tất cả link có hash (không chọn `#`)
        headingSelector: 'h1,h2,h3,h4,h5,h6', // Các tiêu đề trong bài viết
        parentSelector: '.bm-blog-single__content', // Vùng chứa nội dung bài viết
        headerSelector: '.bm-header', // Header của trang (để tính offset khi cuộn)
        activeClass: 'toc-active', // Lớp CSS để đánh dấu mục đang active
        scrollDuration: 800, // Thời gian cuộn mượt (ms)

        // Hàm khởi động TOC
        init() {
            this.header = document.querySelector(this.headerSelector);
            this.tocs = document.querySelectorAll(this.tocSelector);
            if (!this.tocs.length) return;

            window.addEventListener('load', () => this.handleHash());
            document.addEventListener('click', (e) => this.handleClick(e));
            document.querySelectorAll(this.parentSelector).forEach(parent => {
                parent.querySelectorAll(this.headingSelector).forEach(heading => this.observeHeading(heading));
            });
        },
        // Xử lý sự kiện click vào mục TOC
        handleClick(event) {
            const link = event.target.closest(this.linkSelector);
            if (!link) return;
            if (!link.closest(this.tocSelector)) return;
            event.preventDefault();
            history.replaceState(null, '', link.hash);
            BMLib.scrollTo(link.hash);
        },
        // Xử lý khi trang load có hash trên URL
        handleHash() {
            if (window.location.hash) {
                BMLib.scrollTo(window.location.hash);
            }
        },        
        // Đánh dấu mục TOC đang active
        setActive(hash) {
            // Lặp qua tất cả TOC, tìm mục có link trùng với hash và thêm class toc-active.
            this.tocs.forEach(toc => {
                toc.querySelectorAll(this.itemSelector).forEach(item => {
                    item.classList.toggle(this.activeClass, item.querySelector(`a[href="${hash}"]`) !== null);
                });
            });
        },
        // Theo dõi tiêu đề khi cuộn trang
        observeHeading(heading) {
            //IntersectionObserver giúp theo dõi khi một tiêu đề đi vào khung nhìn.
            // Khi tiêu đề xuất hiện trên màn hình (trừ 80% phía dưới), nó sẽ gọi setActive() để đánh dấu mục TOC.
            new IntersectionObserver((entries) => {
                const entry = entries[0];
                if (entry.isIntersecting) {
                    this.setActive(`#${entry.target.id}`);
                }
            }, { rootMargin: '0px 0px -80%', threshold: 0 }).observe(heading);
        }
    };

    document.addEventListener('DOMContentLoaded', () => tableOfContent.init());
})();