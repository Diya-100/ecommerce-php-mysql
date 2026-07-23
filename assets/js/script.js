/**
 * assets/js/script.js
 * Small progressive-enhancement helpers. The site fully works without JS
 * (all actions are plain form POSTs); this just improves the experience.
 */
document.addEventListener('DOMContentLoaded', function () {
    // Mobile nav toggle (hamburger) for the storefront header
    var navToggle = document.getElementById('nav-toggle');
    var mainNav = document.getElementById('main-nav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            var isOpen = mainNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        // Close the menu after choosing a link (mobile)
        mainNav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                mainNav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Confirm before any destructive action (delete product, cancel order, etc.)
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('submit', function (e) {
            var message = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Simple quantity +/- steppers on any input.qty-input inside a .qty-stepper wrapper
    document.querySelectorAll('.qty-stepper').forEach(function (wrapper) {
        var input = wrapper.querySelector('.qty-input');
        var minus = wrapper.querySelector('.qty-minus');
        var plus = wrapper.querySelector('.qty-plus');
        if (!input) return;

        if (minus) {
            minus.addEventListener('click', function () {
                var val = parseInt(input.value || '1', 10);
                var min = parseInt(input.min || '1', 10);
                input.value = Math.max(min, val - 1);
            });
        }
        if (plus) {
            plus.addEventListener('click', function () {
                var val = parseInt(input.value || '1', 10);
                var max = parseInt(input.max || '999', 10);
                input.value = Math.min(max, val + 1);
            });
        }
    });

    // Live-preview a selected image file before upload (admin product forms)
    var fileInput = document.querySelector('#product_image');
    var preview = document.querySelector('#image-preview');
    if (fileInput && preview) {
        fileInput.addEventListener('change', function () {
            var file = fileInput.files && fileInput.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }
});
