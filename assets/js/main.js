/* =====================================================================
   main.js - the JavaScript of the Digital Library (plain JavaScript).
   It only HELPS the user: every rule is checked again on the server in PHP.
     1. Form validation in the browser (Bootstrap styles + custom checks)
     2. Confirm before deleting / cancelling
     3. Live return-date preview on the borrow form
     4. Show / hide password and a password strength hint
     5. (moved) every Ajax request is in assets/js/ajax.js
     6. Cover image preview before upload
     7. Character counters, print buttons, auto-hide success messages
     8. Dark / light theme switch (dark is the main theme, remembered in localStorage)
     9. Type-to-filter box for long drop-downs (desk loan)
    10. Featured series on the home page: series buttons + arrows
   ===================================================================== */
(function () {
    'use strict';

    /* ---- 1. Form validation --------------------------------------- */
    function isbnIsValid(value) {
        var isbn = value.replace(/[-\s]/g, '').toUpperCase();
        var sum = 0, i;
        if (/^\d{13}$/.test(isbn)) {
            for (i = 0; i < 12; i++) { sum += parseInt(isbn[i], 10) * (i % 2 === 0 ? 1 : 3); }
            return (10 - (sum % 10)) % 10 === parseInt(isbn[12], 10);
        }
        if (/^\d{9}[\dX]$/.test(isbn)) {
            for (i = 0; i < 10; i++) { sum += (isbn[i] === 'X' ? 10 : parseInt(isbn[i], 10)) * (10 - i); }
            return sum % 11 === 0;
        }
        return false;
    }

    function runCustomChecks(form) {
        // "Confirm password" must match the field named in data-match.
        form.querySelectorAll('[data-match]').forEach(function (input) {
            var other = form.querySelector(input.getAttribute('data-match'));
            input.setCustomValidity(other && input.value !== other.value ? 'The passwords do not match.' : '');
        });
        // ISBN check digit.
        form.querySelectorAll('[data-isbn]').forEach(function (input) {
            input.setCustomValidity(input.value.trim() !== '' && !isbnIsValid(input.value) ? 'Invalid ISBN.' : '');
        });
        // Password: at least one letter and one number.
        form.querySelectorAll('input[type=password][minlength="8"]').forEach(function (input) {
            if (input.value !== '' && (!/[A-Za-z]/.test(input.value) || !/\d/.test(input.value))) {
                input.setCustomValidity('Use a letter and a number.');
            } else if (!input.hasAttribute('data-match')) {
                input.setCustomValidity('');
            }
        });
    }

    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            runCustomChecks(form);
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                var firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) { firstInvalid.focus(); }
            }
            form.classList.add('was-validated');
        });
        form.addEventListener('input', function () {
            if (form.classList.contains('was-validated')) { runCustomChecks(form); }
        });
    });

    /* ---- 2. Confirm dialogs --------------------------------------- */
    // Before deleting / cancelling, a Bootstrap window (#confirm-modal in
    // layout/footer.php) asks "Are you sure?". "Yes" sends the form.
    var confirmModal = document.getElementById('confirm-modal');
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirmModal || !window.jQuery) {          // no Bootstrap: the browser's own box
                if (!window.confirm(form.getAttribute('data-confirm'))) { event.preventDefault(); }
                return;
            }
            event.preventDefault();
            confirmModal.querySelector('.js-confirm-text').textContent = form.getAttribute('data-confirm');
            confirmModal.querySelector('.js-confirm-yes').onclick = function () {
                this.disabled = true;
                form.submit();                               // submit() does not ask again
            };
            window.jQuery(confirmModal).modal('show');
        });
    });
    if (confirmModal && window.jQuery) {
        window.jQuery(confirmModal).on('shown.bs.modal', function () {
            confirmModal.querySelector('.js-confirm-yes').disabled = false;
            confirmModal.querySelector('.js-confirm-yes').focus();
        });
    }

    /* ---- 3. Return-date preview on borrow.php --------------------- */
    var duePreview = document.getElementById('due-preview');
    if (duePreview) {
        var days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        document.querySelectorAll('input[name=loan_days]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                var parts = radio.getAttribute('data-due').split('-');   // date from the server: YYYY-MM-DD
                var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                duePreview.textContent = days[d.getDay()] + ' ' + ('0' + d.getDate()).slice(-2) + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
            });
        });
    }

    /* ---- 4. Show / hide password + strength hint ------------------ */
    document.querySelectorAll('.js-toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.getAttribute('data-target'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
        });
    });
    document.querySelectorAll('[data-strength]').forEach(function (input) {
        var hint = document.querySelector(input.getAttribute('data-strength'));
        input.addEventListener('input', function () {
            var v = input.value, score = 0;
            if (v.length >= 8) { score++; }
            if (/[A-Za-z]/.test(v) && /\d/.test(v)) { score++; }
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) { score++; }
            var labels = ['Too short', 'Weak', 'Good', 'Strong'];
            var classes = ['text-danger', 'text-warning', 'text-info', 'text-success'];
            hint.className = 'form-text ' + classes[score];
            hint.textContent = v === '' ? 'At least 8 characters with a letter and a number.' : 'Strength: ' + labels[score];
        });
    });

    /* ---- 6. Cover preview + file checks before upload ------------- */
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            var preview = document.querySelector(input.getAttribute('data-preview'));
            var label = input.nextElementSibling;
            var max = parseInt(input.getAttribute('data-max-size'), 10);
            var box = input.closest('.custom-file') || input;
            var error = box.parentNode.querySelector('.js-file-error');
            if (!error) {                                    // the red line under the file box
                error = document.createElement('div');
                error.className = 'small text-danger mt-1 js-file-error';
                error.setAttribute('role', 'alert');
                box.parentNode.insertBefore(error, box.nextSibling);
            }
            error.textContent = '';
            input.setCustomValidity('');
            if (!file) { return; }
            if (label) { label.textContent = file.name; }
            if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
                error.textContent = '"' + file.name + '" is not an image. Please choose a JPG, PNG, WEBP or GIF image.';
                input.value = '';
                if (label) { label.textContent = 'Choose an image...'; }
                return;
            }
            if (max && file.size > max) {
                error.textContent = 'The image is too big. The maximum is ' + Math.round(max / 1048576) + ' MB.';
                input.value = '';
                if (label) { label.textContent = 'Choose an image...'; }
                return;
            }
            if (preview) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
                if (preview.previousElementSibling) { preview.previousElementSibling.classList.add('d-none'); }
            }
        });
    });

    /* ---- 7. Small helpers ----------------------------------------- */
    document.querySelectorAll('[data-counter]').forEach(function (field) {
        var counter = document.querySelector(field.getAttribute('data-counter'));
        var max = field.getAttribute('maxlength');
        var update = function () { counter.textContent = field.value.length + ' / ' + max; };
        field.addEventListener('input', update);
        update();
    });

    document.querySelectorAll('.js-print').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });

    setTimeout(function () {
        document.querySelectorAll('.js-autohide').forEach(function (alert) {
            if (window.jQuery) { window.jQuery(alert).alert('close'); } else { alert.remove(); }
        });
    }, 6000);

    // Open the "New loan at the desk" form when the link has #desk-loan.
    if (window.location.hash === '#desk-loan' && window.jQuery) {
        window.jQuery('#desk-loan').collapse('show');
    }

    /* ---- 9. Filter a long drop-down (desk loan: 1000+ books) ------ */
    // Typing in the box hides the options that do not contain the text,
    // and picks the first match so Enter / Tab works straight away.
    document.querySelectorAll('[data-filter-select]').forEach(function (box) {
        var select = document.querySelector(box.getAttribute('data-filter-select'));
        if (!select) { return; }
        box.addEventListener('input', function () {
            var text = box.value.trim().toLowerCase();
            var first = null;
            Array.prototype.forEach.call(select.options, function (opt) {
                if (opt.value === '') { return; }
                var show = text === '' || opt.text.toLowerCase().indexOf(text) !== -1;
                opt.hidden = !show;
                opt.disabled = !show;
                if (show && first === null) { first = opt; }
            });
            if (text !== '' && first !== null && (select.selectedIndex < 1 || select.options[select.selectedIndex].hidden)) {
                select.value = first.value;
            }
        });
    });

    /* ---- 8. Dark / light theme ------------------------------------ */
    // Dark is the main theme (<html data-theme="dark"> in layout/header.php).
    // The sun / moon button switches to light and back; the choice is saved in
    // the browser (localStorage) and the small script in the <head> applies it
    // before the page is drawn.
    var themeColor = document.querySelector('meta[name="theme-color"]');
    document.querySelectorAll('.js-theme-toggle').forEach(function (button) {
        var root = document.documentElement;
        var sync = function () {
            var dark = root.getAttribute('data-theme') !== 'light';
            button.setAttribute('aria-pressed', dark ? 'true' : 'false');
            button.setAttribute('aria-label', dark ? 'Dark theme' : 'Light theme');
            button.title = dark ? 'Switch to the light theme' : 'Switch to the dark theme';
            if (themeColor) { themeColor.setAttribute('content', dark ? '#0a0e1a' : '#f6f4ef'); }
        };
        sync();
        button.addEventListener('click', function () {
            var dark = root.getAttribute('data-theme') === 'light';   // light now -> go dark
            root.setAttribute('data-theme', dark ? 'dark' : 'light');
            try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) { /* private mode */ }
            sync();
        });
    });

    /* ---- 10. Featured series (home page front row) ---------------- */
    // The series buttons show one series (or all); the arrows scroll the row.
    // Without JavaScript the row still scrolls sideways and shows every book.
    document.querySelectorAll('.featured').forEach(function (section) {
        var shelf = section.querySelector('.js-shelf');
        if (!shelf) { return; }
        var pills = section.querySelectorAll('.js-series-pill');
        pills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                var series = pill.getAttribute('data-series');
                pills.forEach(function (p) {
                    var on = p === pill;
                    p.classList.toggle('is-active', on);
                    p.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                shelf.querySelectorAll('.shelf-item').forEach(function (item) {
                    item.classList.toggle('is-hidden', series !== 'all' && item.getAttribute('data-series') !== series);
                });
                shelf.scrollLeft = 0;
            });
        });
        var step = function (dir) { shelf.scrollBy({ left: dir * shelf.clientWidth * 0.8, behavior: 'smooth' }); };
        var prev = section.querySelector('.js-shelf-prev');
        var next = section.querySelector('.js-shelf-next');
        if (prev) { prev.addEventListener('click', function () { step(-1); }); }
        if (next) { next.addEventListener('click', function () { step(1); }); }
    });
}());
