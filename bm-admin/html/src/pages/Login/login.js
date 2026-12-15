(function () {
    function handleButtonEyePwd() {
        if (document.body.classList.contains("module-login")) {
            document.addEventListener("click", function(e) {
                const button = e.target.closest(".button-eye");
                if (button) {
                    e.preventDefault();

                    // Tìm input cùng field
                    const wrap = button.closest(".bm-form-field__wrap");
                    if (!wrap) return;

                    const input = wrap.querySelector("input[type=password], input[type=text]");
                    const icon = button.querySelector("i");

                    if (!input) return;

                    if (input.type === "password") {
                        input.type = "text";
                        icon.className = "fa fa-eye-slash";
                        button.classList.add("show-pwd");
                    } else {
                        input.type = "password";
                        icon.className = "fa fa-eye";
                        button.classList.remove("show-pwd");
                    }

                    input.focus();
                }

                const element = e.target;
                if (element.matches('.bm-generate-pw')) {
                    let password = '';
                    const fieldPwd = document.getElementById('reset-pwd');
                    const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+{}[]:;<>,.?/=|~`-';
                    for (let i = 0; i < 16; i++) {
                        let randomIndex = Math.floor(Math.random() * charset.length);
                        password += charset[randomIndex];
                    }
                    fieldPwd.value = password;
                    fieldPwd.focus();
                    checkPasswordStrength();
                }
            });
        }
    }

    function handleLoginFormValidation() {
        // 1. Tìm đúng form (tìm theo action hoặc class field chứa nó)
        const form = document.querySelector('form[action*="bm-login"]');
        if (!form) return;

        // 2. Lấy đúng các input thực tế có trong HTML
        const inputs = [
            form.querySelector('[name=log]'),
            form.querySelector('[name=pwd]'),
            form.querySelector('[name=inputProtect]')
        ].filter(Boolean); // Lọc bỏ input null nếu form không có

        // 3. Tìm đúng nút submit hoặc container nút
        const submitBtn = form.querySelector('.bm-btn-submit');
        if (!submitBtn) return;

        function updateButtonStatus() {
            // Check xem có ô nào bị trống không
            const hasEmptyField = inputs.some(input => input.value.trim() === '');
            
            // Thêm/Xóa thuộc tính disabled hoặc class
            submitBtn.disabled = hasEmptyField;
            submitBtn.classList.toggle('is-disable', hasEmptyField);
        }

        // Lắng nghe sự kiện input trên form
        form.addEventListener('input', updateButtonStatus);

        // Kích hoạt kiểm tra ngay khi load (cho trường hợp trình duyệt tự điền)
        updateButtonStatus();
    }

    document.addEventListener("DOMContentLoaded", function() {
        handleButtonEyePwd();
        handleLoginFormValidation();

        const input = document.getElementById("reset-pwd");
        if(input) {
            // Kiểm tra mật khẩu khi người dùng gõ
            input.addEventListener("input", checkPasswordStrength);

            // Kiểm tra lại nếu input đã có sẵn value khi F5
            if (input.value.trim() !== "") {
                checkPasswordStrength();
            }
        }     
    });
})();