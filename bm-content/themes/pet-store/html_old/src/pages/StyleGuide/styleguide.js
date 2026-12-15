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
            } 
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        handleSubmitForm();
    });
})();