document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".switch input").forEach(function (input) {
        input.addEventListener("change", function () {
            let td = this.closest("td");
            if (!td) return;

            let group = td.querySelector(".group-control");
            if (!group) return;

            if (this.checked) {
                group.classList.remove("hide");
                let formControl = group.querySelector(".form-control");
                if (formControl) formControl.focus();
            } else {
                group.classList.add("hide");
            }
        });
    });
});
