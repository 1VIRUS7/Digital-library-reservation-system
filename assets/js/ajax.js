/* =====================================================================
   ajax.js - every Ajax request of the Digital Library, in one place.

   Each feature sends a request in the background with fetch(), gets a JSON
   answer from a file in the ajax/ folder (that file only calls a controller
   method, see includes/controllers/), and changes ONE part of the page
   without reloading it. Without JavaScript the normal forms still work,
   and the server checks everything again (login, role, CSRF token, rules).

     1. Live search suggestions        GET   ajax/suggest.php       list.php + home
     2. Live catalogue results         GET   ajax/catalogue.php     list.php
     3. "Is this email free?"          GET   ajax/check_email.php   register.php
     4. Renew a loan                   POST  ajax/renew.php         my.php
     5. Mark a message read / unread   POST  ajax/message_read.php  admin/messages.php
     6. Live badges of the panel menu  GET   ajax/panel_counts.php  admin panel, every 30 s
   ===================================================================== */
(function () {
    'use strict';

    if (!window.fetch || !window.FormData) { return; }   // very old browser: the normal forms are used

    /**
     * Sends one Ajax request and gives back the JSON answer.
     * The X-Requested-With header tells PHP (is_ajax()) to answer errors with JSON too.
     */
    function ajax(url, options) {
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };
        return fetch(url, options).then(function (response) {
            return response.json()
                .catch(function () { return { ok: false, message: 'The server did not answer correctly.' }; })
                .then(function (data) {
                    if (!response.ok) { data.ok = false; }
                    return data;
                });
        });
    }

    /** Shows a message at the top of the page (like the PHP flash messages). */
    function notify(type, message) {
        var box = document.querySelector('main#content > .container') || document.querySelector('main#content');
        if (!box) { return; }
        var alert = document.createElement('div');
        alert.className = 'alert alert-' + type + ' alert-dismissible fade show';
        alert.setAttribute('role', 'alert');
        alert.textContent = message;
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'close';
        close.setAttribute('data-dismiss', 'alert');
        close.setAttribute('aria-label', 'Close');
        close.innerHTML = '<span aria-hidden="true">&times;</span>';
        alert.appendChild(close);
        box.insertBefore(alert, box.firstChild);
        if (type === 'success') {
            setTimeout(function () { if (window.jQuery) { jQuery(alert).alert('close'); } else { alert.remove(); } }, 4000);
        }
    }

    /* ---- 1. Live search suggestions --------------------------------- */
    document.querySelectorAll('.js-suggest').forEach(function (input) {
        var list = document.getElementById(input.getAttribute('list'));
        var base = document.body.getAttribute('data-base') || '';
        var timer = null;
        if (!list) { return; }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { list.innerHTML = ''; return; }
            timer = setTimeout(function () {
                ajax(base + '/ajax/suggest.php?q=' + encodeURIComponent(q)).then(function (books) {
                    list.innerHTML = '';
                    (Array.isArray(books) ? books : []).forEach(function (book) {
                        var option = document.createElement('option');
                        option.value = book.title;
                        option.label = book.author;
                        list.appendChild(option);
                    });
                }).catch(function () { list.innerHTML = ''; });
            }, 250);
        });
    });

    /* ---- 2. Live catalogue results ---------------------------------- */
    var liveForm = document.querySelector('.js-live-search');
    if (liveForm) {
        var results = document.querySelector(liveForm.getAttribute('data-target'));
        var typing = null;
        var lastQuery = null;

        // The filters of the form as "q=...&category=..." (empty fields are left out).
        var formQuery = function () {
            var params = new URLSearchParams();
            new FormData(liveForm).forEach(function (value, key) {
                if (String(value).trim() !== '') { params.append(key, value); }
            });
            return params.toString();
        };

        var loadResults = function (query) {
            if (query === lastQuery) { return; }
            lastQuery = query;
            results.classList.add('is-loading');
            ajax(liveForm.getAttribute('data-ajax-url') + '?' + query).then(function (data) {
                results.classList.remove('is-loading');
                if (!data.ok) { notify('danger', data.message || 'The search failed.'); return; }
                results.innerHTML = data.html;
                // Keep the address bar in step, so the page can be bookmarked or shared.
                history.replaceState(null, '', liveForm.getAttribute('action') + (query ? '?' + query : ''));
            }).catch(function () {
                results.classList.remove('is-loading');
                liveForm.submit();               // network problem: do a normal search
            });
        };

        liveForm.addEventListener('submit', function (event) {
            event.preventDefault();
            loadResults(formQuery());
        });
        liveForm.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () { loadResults(formQuery()); });
        });
        liveForm.querySelector('input[name="q"]').addEventListener('input', function () {
            clearTimeout(typing);
            typing = setTimeout(function () { loadResults(formQuery()); }, 400);
        });
        // The page links (1 2 3 ...) under the table load the next page with Ajax too.
        results.addEventListener('click', function (event) {
            var link = event.target.closest('a.page-link');
            if (!link || link.getAttribute('href').charAt(0) !== '?') { return; }
            event.preventDefault();
            loadResults(link.getAttribute('href').substring(1));
            liveForm.scrollIntoView({ behavior: 'smooth' });
        });
    }

    /* ---- 3. Register: is this email free? --------------------------- */
    document.querySelectorAll('input[data-check-url]').forEach(function (input) {
        var hint = document.getElementById(input.getAttribute('aria-describedby'));
        var timer = null;
        var check = function () {
            var email = input.value.trim();
            if (email.indexOf('@') < 1) { hint.textContent = ''; return; }
            ajax(input.getAttribute('data-check-url') + '?email=' + encodeURIComponent(email)).then(function (data) {
                if (!data.ok || input.value.trim() !== email) { return; }
                hint.textContent = data.message;
                hint.className = 'form-text ' + (data.available ? 'text-success' : 'text-danger');
            });
        };
        input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(check, 500); });
        input.addEventListener('blur', check);
    });

    /* ---- 4. My loans: renew without reloading ----------------------- */
    document.querySelectorAll('form.js-ajax-renew').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var button = form.querySelector('button');
            button.disabled = true;
            ajax(form.getAttribute('data-ajax-url'), { method: 'POST', body: new FormData(form) }).then(function (data) {
                if (!data.ok) {
                    button.disabled = false;
                    notify('danger', data.message || 'The loan could not be renewed.');
                    return;
                }
                var card = form.closest('[data-loan-id]');
                card.querySelector('.js-due-date').textContent = data.due_date;
                var badge = card.querySelector('.js-due-badge');
                badge.textContent = data.badge;
                badge.className = 'badge badge-' + data.color + ' due-badge js-due-badge';
                card.className = card.className.replace(/\bloan-(on_time|close|late)\b/, 'loan-' + data.state);
                card.classList.add('just-updated');
                form.outerHTML = '<span class="small text-success font-weight-bold">Renewed &#10003;</span>';
                notify('success', data.message);
            }).catch(function () { form.submit(); });
        });
    });

    /* ---- 5 + 6. Panel: messages read / unread, live menu badges ----- */
    var menu = document.querySelector('[data-counts-url]');

    // Puts the numbers from the server into the side-menu badges.
    var updateBadges = function (counts) {
        if (!menu || !counts) { return; }
        var values = {
            loans: Number(counts.pending) + Number(counts.overdue),
            waiting: Number(counts.waiting),
            unpaid: Number(counts.unpaid),
            unread: Number(counts.unread)
        };
        Object.keys(values).forEach(function (name) {
            var badge = menu.querySelector('[data-badge="' + name + '"]');
            if (!badge) { return; }
            badge.textContent = values[name];
            badge.classList.toggle('d-none', values[name] === 0);
        });
    };

    document.querySelectorAll('form.js-ajax-read').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            ajax(form.getAttribute('data-ajax-url'), { method: 'POST', body: new FormData(form) }).then(function (data) {
                if (!data.ok) { notify('danger', data.message || 'Something went wrong.'); return; }
                var card = form.closest('.message-card');
                var title = card.querySelector('h2');
                var newBadge = title.querySelector('.badge');
                card.classList.toggle('is-unread', !data.is_read);
                if (data.is_read && newBadge) { newBadge.remove(); }
                if (!data.is_read && !newBadge) { title.insertAdjacentHTML('afterbegin', '<span class="badge badge-primary mr-1">New</span>'); }
                form.querySelector('input[name="action"]').value = data.is_read ? 'unread' : 'read';
                form.querySelector('button').textContent = 'Mark as ' + (data.is_read ? 'unread' : 'read');
                updateBadges(data.counts);
                notify('success', data.message);
            }).catch(function () { form.submit(); });
        });
    });

    if (menu) {
        setInterval(function () {
            if (document.hidden) { return; }       // do not ask while the tab is in the background
            ajax(menu.getAttribute('data-counts-url')).then(function (data) {
                if (data.ok) { updateBadges(data.counts); }
            }).catch(function () {});
        }, 30000);
    }
})();
