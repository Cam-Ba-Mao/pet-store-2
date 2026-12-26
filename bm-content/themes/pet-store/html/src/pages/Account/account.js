const showAlert = (text) => {
    // Tạo div container
    const alertBox = document.createElement("div");
    alertBox.className = "ws_alert_box";

    // Tạo text
    const alertText = document.createElement("div");
    alertText.className = "ws_alert_box_text";
    alertText.textContent = text ? text : "Đã copy";

    // Thêm text vào box
    alertBox.appendChild(alertText);

    // Append vào body
    document.body.appendChild(alertBox);

    // Trigger animation bằng cách thêm class active
    setTimeout(() => {
        alertText.classList.add("active");
    }, 50);

    // Tự động ẩn & remove sau 2s
    setTimeout(() => {
        alertText.classList.remove("active");
        setTimeout(() => {
            alertBox.remove();
        }, 300);
    }, 2000);
};

const handleUpload = (id, options) => {
    const form = document.getElementById(id);
    if(form) {
        Dropzone.autoDiscover = false;
        new Dropzone('#'+id, {
            thumbnailWidth: options.thumbnailWidth,
            thumbnailHeight: options.thumbnailHeight,
            paramName: options.paramName,
            maxFilesize: 5, // MB
            acceptedFiles: 'image/*',
            dictFileTooBig: "Tệp quá lớn ({{filesize}}MB). Tối đa cho phép: {{maxFilesize}}MB.",
            dictInvalidFileType: "Bạn không thể tải lên các tập tin loại này.",
            success: function(file, response) {
                toast({
                    type: "success",
                    position: "top-right",
                    title: response.message,
                    redirect: window.location.href,
                });
            },
            error: function (file, message) {
                toast({
                    type: "error",
                    position: "top-right",
                    title: message,
                });
                form.classList.remove('dz-started');
                $(form).find('.dz-preview').remove();
                return false;

            }
        });
    }
}

const changeAvatar = (id) => {
    const input = document.getElementById(id);

    if (!input) return;

    input.addEventListener('change', async function () {
        if (!input.files || !input.files[0]) return;

        // Hiển thị ảnh preview tạm
        const reader = new FileReader();
        reader.onload = function (e) {
            const preview = document.querySelector('.bm-account-rank__icon .avatar-preview');
            if (preview) preview.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);

        // Chuẩn bị FormData để gửi lên server
        const formData = new FormData();
        formData.append('action', 'upload_avatar'); // tuỳ backend của bạn
        formData.append('avatar', input.files[0]);

        if (typeof bm_vars === 'undefined' || !bm_vars || !bm_vars.ajax_url) {
            console.error('❌ Missing bm_vars.ajax_url');
            return;
        }

        // Gửi ảnh lên server
        try {
            const res = await BMCore.ajax(bm_vars.ajax_url, formData);
            const json = await res.json();

            BMLib.toast({
                type: json.success ? 'success' : 'error',
                title: json.message
            });
        } catch (e) {
            BMLib.toast({
                type: 'error',
                title: 'Lỗi kết nối server!'
            });
            console.error(e);
        }
    });
};

document.addEventListener('DOMContentLoaded', () => {
    changeAvatar('avatar_logo');
});