/* ==========================================================================
## Function Helper
========================================================================== */

var BMCore = {
    getCsrfToken: function() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    },
    refreshCsrfToken: async function() {
        try {
            const res = await fetch('/refresh-csrf');
            const data = await res.json();
            document.querySelector('meta[name="csrf-token"]').setAttribute('content', data.token);
        } catch (e) {
            console.error('Không thể làm mới CSRF token:', e);
            alert('Phiên làm việc đã hết. Vui lòng tải lại trang.');
            location.reload();
        }
    },
    ajax: async function(url, data) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': BMCore.getCsrfToken() },
            body: data
        });

        // Nếu lỗi CSRF → tự làm mới và thử lại 1 lần
        if (res.status === 419) {
            console.warn('CSRF hết hạn, làm mới token...');
            await BMCore.refreshCsrfToken(); // Cập nhật token mới vào thẻ meta

            const newToken = BMCore.getCsrfToken();
            return await fetch(url, {
                method: 'POST',
                headers: newToken ? { 'X-CSRF-TOKEN': newToken } : {},
                body: data
            });
        }

        return res;
    },
    showCuteAlert: function() {
        alert("🛑 Xin lỗi! Nội dung được bảo vệ bản quyền bởi PetStore. Vui lòng liên hệ bộ phận Marketing (096.181.4411) để được hỗ trợ. Cảm ơn bạn! 💖");
    },
    protect: function() {
        // Vô hiệu hóa chuột phải
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            BMCore.showCuteAlert();
        });

        // Vô hiệu hóa tổ hợp phím Ctrl + C, Ctrl + X, Ctrl + U, Ctrl + S, Ctrl + A
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && ['u'].indexOf(e.key.toLowerCase()) !== -1) {
                e.preventDefault();
                BMCore.showCuteAlert();
            }
            // Vô hiệu hóa phím F12 (DevTools)
            if (e.key === 'F12') {
                e.preventDefault();
                BMCore.showCuteAlert();
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {

});