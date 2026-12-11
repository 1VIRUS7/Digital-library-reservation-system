/* =====================================================================
   main.js - the JavaScript of the Digital Library (plain JavaScript).
   It only HELPS the user: every rule is checked again on the server in PHP.
     1. Form validation in the browser (Bootstrap styles + custom checks)
     2. Confirm before deleting / cancelling
     3. Live return-date preview on the borrow form
     4. Show / hide password and a password strength hint
     5. Live search suggestions (AJAX -> ajax/suggest.php)
     6. Cover image preview before upload
     7. Character counters, print buttons, auto-hide success messages
   ===================================================================== */
(function () {
    'use strict';

    var base = document.body.getAttribute('data-base') || '';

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
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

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

    /* ---- 5. Live search suggestions (AJAX) ------------------------ */
    document.querySelectorAll('.js-suggest').forEach(function (input) {
        var list = document.getElementById(input.getAttribute('list'));
        var timer = null;
        if (!list || !window.fetch) { return; }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { list.innerHTML = ''; return; }
            timer = setTimeout(function () {
                fetch(base + '/ajax/suggest.php?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                    .then(function (response) { return response.ok ? response.json() : []; })
                    .then(function (books) {
                        list.innerHTML = '';
                        books.forEach(function (book) {
                            var option = document.createElement('option');
                            option.value = book.title;
                            option.label = book.author;
                            list.appendChild(option);
                        });
                    })
                    .catch(function () { list.innerHTML = ''; });
            }, 250);
        });
    });

    /* ---- 6. Cover preview + file checks before upload ------------- */
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            var preview = document.querySelector(input.getAttribute('data-preview'));
            var label = input.nextElementSibling;
            var max = parseInt(input.getAttribute('data-max-size'), 10);
            input.setCustomValidity('');
            if (!file) { return; }
            if (label) { label.textContent = file.name; }
            if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
                input.setCustomValidity('Choose a JPG, PNG, WEBP or GIF image.');
                window.alert('Please choose a JPG, PNG, WEBP or GIF image.');
                input.value = '';
                return;
            }
            if (max && file.size > max) {
                window.alert('The image is too big. The maximum is ' + Math.round(max / 1048576) + ' MB.');
                input.value = '';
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
}());
