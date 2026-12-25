(function () {
    // Nút xem mật khẩu
    document.addEventListener('click', e => {
        const button = e.target.closest('.button-eye');
        if (!button) return;

        const input = button.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.classList.toggle('active', show);
    });

    // Đổi ảnh đại diện
    function initAvatar() {
        const input = document.getElementById('avatar_logo');
        if (!input) return;

        input.addEventListener('change', async () => {
            const file = input.files[0];
            if (!file) return;

            const body = new FormData();
            body.append('action', 'upload_avatar');
            body.append('avatar', file);

            try {
                const res = await BMCore.ajax(bm_vars.ajax_url, body);
                const data = await res.json();

                if (data.success) document.querySelector('.avatar-preview').src = data.avatar_url;
                BMLib.toast({ type: data.success ? 'success' : 'error', title: data.message });
            } catch (error) {
                console.error(error);
                BMLib.toast({ type: 'error', title: 'Lỗi kết nối server!' });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initAvatar();
        initDatepicker();
    });
})();
