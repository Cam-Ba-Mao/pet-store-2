(function () {
    // Chọn khoảng giá, sắp xếp hoặc bấm Enter ở ô tìm là lọc ngay, bỏ ô trống khỏi địa chỉ
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('.bm-shop__filter');
        if (!form) return;

        const apply = () => {
            const params = new URLSearchParams();
            new FormData(form).forEach((value, key) => {
                if (value.trim()) params.set(key, value.trim());
            });
            const query = params.toString();
            window.location.href = form.getAttribute('action') + (query ? '?' + query : '');
        };

        form.addEventListener('submit', e => {
            e.preventDefault();
            apply();
        });
        form.querySelectorAll('select').forEach(select => select.addEventListener('change', apply));
    });
})();
