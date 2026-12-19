/* static.js - makes the static copy of the Digital Library (GitHub Pages) behave
   like the real site where it can: catalogue search, filters, sort, paging and
   suggestions run in the browser from static/books.json, and the test accounts
   open the saved reader / panel pages. Saving (booking, renewing, editing ...)
   needs PHP + MySQL, so those forms show a short note instead. */
(function () {
  'use strict';
  var BASE = '/Digital-library-reservation-system';
  var PER_PAGE = 12;
  var booksPromise = null;

  function books() {
    if (!booksPromise) {
      booksPromise = fetch(BASE + '/static/books.json').then(function (r) { return r.json(); });
    }
    return booksPromise;
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c];
    });
  }

  /* ---- A short note at the top of the page ------------------------------ */
  function box() { return document.querySelector('main#content > .container') || document.querySelector('main#content') || document.body; }

  function alertBox(type, html, autohide) {
    var el = document.createElement('div');
    el.className = 'alert alert-' + type + ' alert-dismissible fade show';
    el.setAttribute('role', 'alert');
    el.innerHTML = html + '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>';
    var b = box();
    b.insertBefore(el, b.firstChild);
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (autohide) { setTimeout(function () { if (window.jQuery) { jQuery(el).alert('close'); } else { el.remove(); } }, 6000); }
    return el;
  }

  function previewNote() {
    alertBox('info', '<strong>Online preview.</strong> This copy on GitHub Pages shows the real pages and data, but it cannot save anything: ' +
      'GitHub Pages has no PHP or MySQL. Booking, renewing, registering and the panel actions work when the project runs on XAMPP (see the README).', true);
  }

  /* ---- Forms ----------------------------------------------------------- */
  var ACCOUNTS = {
    'admin@library.test': ['Admin@123', 'admin/index.html'],
    'librarian@library.test': ['Librarian@123', 'admin/index.html'],
    'student@library.test': ['Student@123', 'my-loans.html'],
    'sara@library.test': ['Student@123', 'my-loans.html'],
    'omar@library.test': ['Student@123', 'my-loans.html'],
    'mona@library.test': ['Student@123', 'my-loans.html'],
    'youssef@library.test': ['Student@123', 'my-loans.html']
  };

  function handlePost(form) {
    var action = form.getAttribute('action') || '';
    if (/\/login\.html$/.test(action) && form.querySelector('input[name=password]')) {
      var email = (form.querySelector('input[name=email]').value || '').trim().toLowerCase();
      var pass = form.querySelector('input[name=password]').value || '';
      var acc = ACCOUNTS[email];
      if (acc && acc[0] === pass) {
        window.location.href = BASE + '/' + acc[1];
      } else {
        alertBox('danger', 'The email or the password is wrong.');
      }
      return;
    }
    if (/\/index\.html$/.test(action) && !form.querySelector('input:not([type=hidden])')) {   // log out
      window.location.href = BASE + '/index.html';
      return;
    }
    previewNote();
  }

  // Bubble phase: the site's own checks (validation, confirm window) run first.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
    if (event.defaultPrevented) { return; }
    event.preventDefault();
    handlePost(form);
  });
  // The confirm window of main.js calls form.submit(), which skips the submit event.
  var nativeSubmit = HTMLFormElement.prototype.submit;
  HTMLFormElement.prototype.submit = function () {
    if ((this.getAttribute('method') || 'get').toLowerCase() === 'post') { handlePost(this); return; }
    nativeSubmit.call(this);
  };

  /* ---- Suggestions while typing ------------------------------------------ */
  document.querySelectorAll('.js-suggest').forEach(function (input) {
    var list = document.getElementById(input.getAttribute('list'));
    if (!list) { return; }
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      if (q.length < 2) { list.innerHTML = ''; return; }
      books().then(function (all) {
        list.innerHTML = '';
        all.filter(function (b) { return b.title.toLowerCase().indexOf(q) !== -1 || b.author.toLowerCase().indexOf(q) !== -1; })
          .slice(0, 8).forEach(function (b) {
            var o = document.createElement('option');
            o.value = b.title; o.label = b.author;
            list.appendChild(o);
          });
      });
    });
  });

  /* ---- Catalogue: search, filters, sort and paging in the browser -------- */
  var form = document.querySelector('form.js-live-search');
  var results = document.getElementById('catalogue-results');
  if (!form || !results) { return; }

  function cover(b) {
    if (b.cover) {
      return '<img class="book-cover book-cover-xs" src="' + esc(b.cover) + '" alt="Cover of ' + esc(b.title) + '" loading="lazy">';
    }
    var t = b.title.length > 60 ? b.title.slice(0, 57) + '...' : b.title;
    return '<div class="book-cover book-cover-xs book-cover-placeholder" style="--hue:' + ((b.id * 47) % 360) + '" role="img" aria-label="Cover of ' + esc(b.title) + '"><span>' + esc(t) + '</span></div>';
  }

  function row(b) {
    var link = BASE + '/book/' + b.id + '.html';
    var copies = b.avail > 0
      ? '<span class="badge badge-success">' + b.avail + ' of ' + b.total + ' available</span>'
      : '<span class="badge badge-secondary">On loan (' + b.total + ')</span>';
    return '<tr>' +
      '<td><a href="' + link + '" tabindex="-1" aria-hidden="true">' + cover(b) + '</a></td>' +
      '<td><a href="' + link + '" class="font-weight-bold text-reset">' + esc(b.title) + '</a>' +
      '<div class="small text-muted">' + esc(b.author) + (b.year ? ' &middot; ' + b.year : '') + '</div>' +
      (b.series ? '<span class="badge badge-series mt-1">' + esc(b.series) + (b.sno ? ' &middot; Book ' + b.sno : '') + '</span>' : '') + '</td>' +
      '<td class="d-none d-md-table-cell"><span class="badge badge-light border">' + esc(b.catName) + '</span></td>' +
      '<td class="d-none d-lg-table-cell small text-monospace">' + esc(b.isbn) + '</td>' +
      '<td class="d-none d-lg-table-cell small text-nowrap">' + esc(b.shelf || '-') + '</td>' +
      '<td>' + copies + '</td>' +
      '<td class="text-right"><a href="' + link + '" class="btn btn-sm ' + (b.avail > 0 ? 'btn-primary' : 'btn-outline-primary') + '">' + (b.avail > 0 ? 'Borrow' : 'Reserve') + '</a></td>' +
      '</tr>';
  }

  function pageLink(params, page, label, disabled, active, aria) {
    var p = new URLSearchParams(params); p.set('page', page);
    return '<li class="page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '') + '"><a class="page-link" href="?' + esc(p.toString()) + '"' + (aria ? ' aria-label="' + aria + '"' : '') + '>' + label + '</a></li>';
  }

  function paginator(params, page, pages) {
    if (pages <= 1) { return ''; }
    var h = '<nav aria-label="Pages"><ul class="pagination justify-content-center mb-0">';
    h += pageLink(params, page - 1, '&laquo;', page <= 1, false, 'Previous page');
    for (var i = 1; i <= pages; i++) {
      if (i === 1 || i === pages || Math.abs(i - page) <= 2) { h += pageLink(params, i, String(i), false, i === page); }
      else if (Math.abs(i - page) === 3) { h += '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>'; }
    }
    h += pageLink(params, page + 1, '&raquo;', page >= pages, false, 'Next page');
    return h + '</ul></nav>';
  }

  function cleanIsbn(s) { return s.replace(/[-\s]/g, '').toUpperCase(); }

  function render(params) {
    var q = (params.get('q') || '').trim().slice(0, 100);
    var cat = parseInt(params.get('category') || '0', 10) || 0;
    var av = params.get('availability') || '';
    var sort = params.get('sort') || 'title';
    var page = parseInt(params.get('page') || '1', 10) || 1;
    books().then(function (all) {
      var ql = q.toLowerCase(), qi = cleanIsbn(q);
      var list = all.filter(function (b) {
        if (ql && !(b.title.toLowerCase().indexOf(ql) !== -1 || b.author.toLowerCase().indexOf(ql) !== -1 ||
            (b.series || '').toLowerCase().indexOf(ql) !== -1 || b.isbn.indexOf(qi) !== -1)) { return false; }
        if (cat && b.cat !== cat) { return false; }
        if (av === 'available' && b.avail <= 0) { return false; }
        if (av === 'on_loan' && b.avail > 0) { return false; }
        return true;
      });
      var sorters = {
        title: function (a, b) { return a.trank - b.trank; },
        author: function (a, b) { return a.arank - b.arank; },
        newest: function (a, b) { return a.newest - b.newest; },
        popular: function (a, b) { return (b.borrowed - a.borrowed) || (a.trank - b.trank); }
      };
      list.sort(sorters[sort] || sorters.title);
      var total = list.length, pages = Math.max(1, Math.ceil(total / PER_PAGE));
      page = Math.min(Math.max(1, page), pages);
      var from = (page - 1) * PER_PAGE, slice = list.slice(from, from + PER_PAGE);
      var hasFilters = q !== '' || cat || av !== '';
      var keep = new URLSearchParams();
      ['q', 'category', 'availability', 'sort'].forEach(function (k) { if ((params.get(k) || '') !== '') { keep.set(k, params.get(k)); } });
      var h = '<div class="d-flex justify-content-between align-items-center mb-2"><div class="small text-muted">' +
        (total ? 'Showing ' + (from + 1) + '-' + Math.min(total, from + PER_PAGE) + ' of ' + total : 'No results') +
        (q ? ' for "<strong>' + esc(q) + '</strong>"' : '') + '</div>' +
        (hasFilters ? '<a href="' + BASE + '/list.html" class="small">Clear the filters</a>' : '') + '</div>';
      if (!total) {
        h += '<div class="empty-state card"><div class="card-body text-center py-5"><h2 class="h5">No books match your search</h2>' +
          '<p class="text-muted">Try another word, or remove the category and status filters.</p>' +
          '<a href="' + BASE + '/list.html" class="btn btn-outline-primary">Show all books</a></div></div>';
      } else {
        h += '<div class="card table-card mb-3"><div class="table-responsive"><table class="table table-hover align-middle mb-0 results-table">' +
          '<thead class="thead-light"><tr><th scope="col" style="width:70px"><span class="sr-only">Cover</span></th><th scope="col">Title &amp; author</th>' +
          '<th scope="col" class="d-none d-md-table-cell">Category</th><th scope="col" class="d-none d-lg-table-cell">ISBN</th>' +
          '<th scope="col" class="d-none d-lg-table-cell">Shelf</th><th scope="col">Copies</th><th scope="col"><span class="sr-only">Action</span></th></tr></thead><tbody>' +
          slice.map(row).join('') + '</tbody></table></div></div>' + paginator(keep, page, pages);
      }
      results.innerHTML = h;
      var url = BASE + '/list.html';
      var qs = new URLSearchParams(keep); if (page > 1) { qs.set('page', page); }
      history.replaceState(null, '', url + (qs.toString() ? '?' + qs.toString() : ''));
    });
  }

  function fromForm() {
    var p = new URLSearchParams();
    new FormData(form).forEach(function (v, k) { if (k !== '_token' && String(v).trim() !== '') { p.set(k, v); } });
    return p;
  }

  // Fill the form from the address, then show the results for it.
  var start = new URLSearchParams(window.location.search);
  ['q', 'category', 'availability', 'sort'].forEach(function (k) {
    var el = form.elements[k]; if (el && start.get(k) !== null) { el.value = start.get(k); }
  });
  if (window.location.search) { render(start); }

  form.addEventListener('submit', function (e) { e.preventDefault(); render(fromForm()); });
  form.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', function () { render(fromForm()); }); });
  var typing = null;
  form.elements.q.addEventListener('input', function () { clearTimeout(typing); typing = setTimeout(function () { render(fromForm()); }, 250); });
  results.addEventListener('click', function (e) {
    var a = e.target.closest('a.page-link');
    if (!a || a.getAttribute('href').charAt(0) !== '?') { return; }
    e.preventDefault();
    render(new URLSearchParams(a.getAttribute('href').substring(1)));
    form.scrollIntoView({ behavior: 'smooth' });
  });
})();
