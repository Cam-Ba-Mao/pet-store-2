(function () {
    let paged = 1;

    function showBlogCategory() {
        const filterBar = document.querySelector('.blog-filter-bar');
        const filterContainer = document.querySelector('.bm-blog__filter');

        if (filterBar && filterContainer) {
            // Mở filter khi click vào bar
            filterBar.addEventListener('click', function () {
                filterContainer.classList.add('is-active');
            });

            // Đóng filter khi click ra ngoài vùng container
            document.addEventListener('mouseup', function (e) {
                if (!filterContainer.contains(e.target) && e.target !== filterBar) {
                    filterContainer.classList.remove('is-active');
                }
            });
        }
    }

    function handleLoadBlogMore() {
        // Sử dụng Event Delegation tương đương $(document).on('click', ...)
        document.addEventListener('click', function (e) {
            const element = e.target.closest('.load-more-blog');
            if (!element) return;

            e.preventDefault();

            let link = element.getAttribute('data-url');
            const total = parseInt(element.getAttribute('data-total'));
            paged++;

            const fullLink = `${link}/page/${paged}`;

            // Hiệu ứng loading
            element.classList.add('is-loading');

            // Sử dụng Fetch API thay cho $.ajax
            fetch(fullLink)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.text();
                })
                .then(htmlString => {
                    // Tạo một tài liệu ảo để parse HTML trả về
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(htmlString, 'text/html');
                    const newItems = doc.querySelector('.bm-blog__list .row');
                    const targetContainer = document.querySelector('.bm-blog__list .row');

                    if (newItems && targetContainer) {
                        targetContainer.insertAdjacentHTML('beforeend', newItems.innerHTML);
                    }

                    element.classList.remove('is-loading');

                    // Ẩn nút nếu đã hết trang
                    if (paged >= total) {
                        const wrapper = element.closest('.bm-blog__load-more');
                        if (wrapper) wrapper.classList.add('d-none');
                    }
                })
                .catch(error => {
                    console.error('Error loading more blogs:', error);
                    element.classList.remove('is-loading');
                });
        });
    }

    // Tương đương $(function() { ... }) - Chạy khi DOM đã sẵn sàng
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            handleLoadBlogMore();
            showBlogCategory();
        });
    } else {
        handleLoadBlogMore();
        showBlogCategory();
    }
})();