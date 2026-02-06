document.addEventListener("DOMContentLoaded", function() {

    const forms = document.querySelectorAll("form");

    forms.forEach(form => {
        form.addEventListener("submit", function(e) {
            alert("Form submitted successfully (Frontend only)");
        });
    });

});
