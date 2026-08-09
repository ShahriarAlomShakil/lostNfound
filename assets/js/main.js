// assets/js/main.js — image preview, delete confirm, filter auto-submit (later steps)

document.addEventListener('DOMContentLoaded', function () {
    // Image preview on the report/edit item forms.
    var imageInput = document.getElementById('image');
    var imagePreview = document.getElementById('image-preview');

    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function () {
            var file = imageInput.files && imageInput.files[0];

            if (!file) {
                imagePreview.src = '';
                imagePreview.style.display = 'none';
                return;
            }

            var reader = new FileReader();
            reader.onload = function (e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }

    // Confirm before submitting any destructive form (delete item, delete comment, ...).
    document.querySelectorAll('form.js-confirm').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Auto-submit the browse filter bar when a select/checkbox changes.
    var filterBar = document.querySelector('.filter-bar');
    if (filterBar) {
        filterBar.querySelectorAll('select, input[type="checkbox"]').forEach(function (field) {
            field.addEventListener('change', function () {
                filterBar.submit();
            });
        });
    }
});
