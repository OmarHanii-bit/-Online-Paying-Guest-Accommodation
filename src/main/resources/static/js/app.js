/* Progressive enhancement only: every control also works without JavaScript. */
(function () {
    "use strict";

    document.querySelectorAll("[data-nav-toggle]").forEach(function (button) {
        button.addEventListener("click", function () {
            var menu = document.getElementById("primary-menu");
            if (!menu) return;
            var open = menu.classList.toggle("is-open");
            button.setAttribute("aria-expanded", open ? "true" : "false");
        });
    });

    document.querySelectorAll("[data-auto-submit]").forEach(function (select) {
        select.addEventListener("change", function () {
            if (select.form) select.form.requestSubmit();
        });
    });

    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.getAttribute("data-confirm"))) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll("[data-dismiss]").forEach(function (button) {
        button.addEventListener("click", function () {
            var alert = button.closest(".alert");
            if (alert) alert.remove();
        });
    });

    document.querySelectorAll("[data-password-toggle]").forEach(function (button) {
        button.addEventListener("click", function () {
            var input = document.getElementById(button.getAttribute("data-password-toggle"));
            if (!input) return;
            var visible = input.getAttribute("type") === "text";
            input.setAttribute("type", visible ? "password" : "text");
            button.setAttribute("aria-label", visible ? "Show password" : "Hide password");
        });
    });
})();
