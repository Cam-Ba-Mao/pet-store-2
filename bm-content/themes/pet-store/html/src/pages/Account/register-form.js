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

    function handleSubmitForm() {
        document.addEventListener("click", function(e) {
            const btn = e.target.closest(".bm-submit");
            if (!btn) return;

            e.preventDefault();
            const form = btn.closest("form");

            if (validateForm(form)) {
                btn.classList.add('is-loading');
                form.submit();
            } else {
                // Lấy tất cả group lỗi
                const errorGroups = form.querySelectorAll(".bm-has-error");

                errorGroups.forEach(group => {
                    const inputs = group.querySelectorAll(".bm-form-control, input[type='radio'], input[type='checkbox']");

                    inputs.forEach(input => {
                        if (input.type === "radio" || input.type === "checkbox") {
                            if (!input.dataset.changeBound) {
                                input.addEventListener("change", function () {
                                    const group = input.closest('.bm-field');
                                    if (group) {
                                        // lấy 1 input required trong group làm đại diện
                                        const representative = group.querySelector("input[required]") || group.querySelector("input");
                                        if (representative) {
                                            validateInput(representative);
                                        }
                                    }
                                });
                                input.dataset.changeBound = "1";
                            }
                        }
                        else {
                            if (!input.dataset.blurBound) {
                                input.addEventListener("blur", function () {
                                    validateInput(input);
                                });
                                input.dataset.blurBound = "1";
                            }
                        }
                    });
                });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        handleSubmitForm();
        initDatepicker();
    });
})();
