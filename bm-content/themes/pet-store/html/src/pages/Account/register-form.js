(function () {
    function handleSubmitForm() {
        document.addEventListener("click", function(e) {
            const btn = e.target.closest(".bm-submit");
            if (!btn) return;

            e.preventDefault();
            const form = btn.closest("form");

            if (validateForm(form)) {
                console.log("Form hợp lệ, tiến hành submit...");
                form.submit(); // hoặc AJAX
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

        // // Check khi rời khỏi ô
        // document.addEventListener('blur', function(e) {
        //     const input = e.target.closest('.bm-form-control');
        //     if (input) {
        //         const form = input.closest('form');
        //         validateForm(form); // chỉ check lỗi, KHÔNG submit
        //     }
        // }, true); // cần thêm `true` để bắt blur ở capture phase
    }

    document.addEventListener('DOMContentLoaded', () => {
        handleSubmitForm();
        initDatepicker();
    });
})();
