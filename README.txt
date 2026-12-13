======================================================================
  DIGITAL LIBRARY RESERVATION SYSTEM
  SW302 - Web Engineering & Development - Project card 43 - Group 46
  Egyptian Russian University - Faculty of Artificial Intelligence
======================================================================

Readers search the library catalogue, book a free copy online, pick it
up at the desk, renew it, and follow their return dates. The system counts
the days late and the fine (2.00 EGP a day) and shows every loan as
on time (green), close (yellow, 3 days or less) or late (red).
Librarians hand over and take back books, manage the catalogue, copies,
waiting lists and fines, and see reports. The admin also manages users.

Built with: HTML5, CSS3, Bootstrap 4.6.1 and jQuery 3.6.0 (local files,
no CDN), JavaScript, PHP 8 (object-oriented, no framework) and MySQL
(MariaDB in XAMPP).


TEAM MEMBERS
----------------------------------------------------------------------
  #  Name                          Student number
  1  Abdelrahman Mohamed           235012          (team leader)
  2  Moataz Fekry                  235062
  3  Islam Essam                   235247
  4  Abdelrahman Elsayed           235260
  5  Mo'men Mohamed                235370
  6  Mohamed Essam                 235420


HOW TO RUN IT (XAMPP on Windows)
----------------------------------------------------------------------
1. Install XAMPP (PHP 8.0 or newer) and open the XAMPP Control Panel.
   Start "Apache" and "MySQL".

2. Copy the folder "library-system" into   C:\xampp\htdocs\
   so you have   C:\xampp\htdocs\library-system\index.php
   (Keep a folder name with no spaces. If XAMPP is on another drive,
   use that drive, for example  D:\xampp\htdocs\library-system.
   From GitHub:  git clone <repository URL> D:\xampp\htdocs\library-system
   - see README.md.)

3. Open  http://localhost/phpmyadmin  ->  "Import" tab  ->  choose the
   file  library-system\sql\database.sql  ->  press "Import" (or "Go").
   It creates the database "library_db" with 9 tables and the big sample
   catalogue (16 categories, 1,023 books). For the short 5-10 rows version
   import sql\small\database-small.sql instead.

4. Open  http://localhost/library-system  in the browser.

5. Log in with one of the test accounts below.

Database settings: includes\db.php (the file with the connection).
The XAMPP defaults already work:
    DB_HOST = localhost    DB_PORT = 3306    DB_NAME = library_db
    DB_USER = root         DB_PASS = (empty)
If your MySQL has a password or another port, change them there.

The library rules (loan periods 7/14/21 days, 3 books at a time, fine
per day, days to pick up a booking, ...) are in includes\config.php.


TEST ACCOUNTS
----------------------------------------------------------------------
  Role        Email                      Password
  Admin       admin@library.test         Admin@123
  Librarian   librarian@library.test     Librarian@123
  Reader      student@library.test       Student@123

  More readers (password Student@123 for all):
  sara@library.test    - has a LATE book (red) and an unpaid fine
  omar@library.test    - one book on time
  mona@library.test    - on the waiting list, unpaid fine
  youssef@library.test - on the waiting list

All accounts and data are made up for testing. The sample dates are
counted from the day you import database.sql, so the green / yellow /
red colours always show. Import the file again to reset the demo.

THE BOOK CATALOGUE (sql/database.sql)
  Books 1-9      the course textbooks of the short sample data; the
                 loans, fines and tests use them.
  Books 10-1009  1,000 of the greatest books of all time: the "1001 Books
                 You Must Read Before You Die" list (ed. Peter Boxall) as
                 published on Open Library, plus about 330 classics of
                 poetry, drama, philosophy, history and science. Ordered
                 by Open Library readers. Data and covers from Open
                 Library (openlibrary.org); covers saved locally in
                 assets/uploads/covers (no CDN).
  Books 1010-1023  the rest of the FEATURED SERIES shown first on the
                 home page ("front row"): A Song of Ice and Fire 1-5,
                 Harry Potter 2-7 (book 1 is book 10) and Silo 1-3
                 (Wool, Shift, Dust). The Hobbit (16) and Dune (19) are
                 in the front row too. The librarian chooses the front
                 row in Books -> Edit ("Series", "Book no.", "Home page
                 front row").


WHAT TO TRY
----------------------------------------------------------------------
Reader (student@library.test):
  - Catalogue -> search "design" -> open a book -> "Borrow this book"
    -> choose 7, 14 or 21 days -> confirmation with booking code.
  - "My loans": the colours, days left / days late, renew (+7 days, once),
    cancel a booking, waiting lists, fines, profile and password.
Librarian (librarian@library.test):
  - Dashboard -> "Hand over" a booking -> the return date is counted
    from today.
  - Loans -> "Return" Sara's late book -> the days late and the fine are
    recorded. Return Ahmed's "Deep Learning" -> the copy is booked for
    Mona, the first reader on its waiting list.
  - Books / Copies / Categories: add, edit, delete (with cover upload).
  - Reports: most borrowed books, late books, late returns, CSV export.
Admin (admin@library.test): everything above + Users (add, edit, block,
  delete, change role).
Everyone: the site opens in the DARK theme (the main theme); the sun /
  moon button in the top bar switches to the light theme and back (the
  browser remembers it). On the home page, the "Featured series" buttons
  show one series; the catalogue search also finds a series ("silo").

ONLINE VERSION: see DEPLOY.md (Render: free, sign in with GitHub; or
  InfinityFree; or a public GitHub Codespaces port).

AJAX (the page changes without reloading - all in assets/js/ajax.js)
  1. Catalogue: suggestions while typing a title   ajax/suggest.php
  2. Catalogue: the results change while typing
     or choosing a filter (no Search click needed)  ajax/catalogue.php
  3. Create account: "this email is free / used"    ajax/check_email.php
  4. My loans: "Renew +7 days"                      ajax/renew.php
  5. Panel > Messages: "Mark as read / unread"      ajax/message_read.php
  6. Panel side menu: the badges update every 30 s  ajax/panel_counts.php


FOLDERS
----------------------------------------------------------------------
  The code follows the MVC pattern (Model - View - Controller):

  index.php, list.php, details.php, borrow.php, confirmation.php, my.php,
  login.php, register.php, logout.php, about.php, contact.php
                    the addresses (URLs) of the public and reader pages.
                    Each one only calls its controller, for example
                    list.php -> CatalogueController::index()
  ajax/             the Ajax addresses (they answer with JSON)
  admin/            the addresses of the librarian / admin panel
  includes/models/       M: one class per table + the library rules
                         (User, Book, BookCopy, Loan, Reservation, Fine,
                         Category, Message, ActivityLog, Report,
                         Circulation, LoanPolicy, Model = the parent)
  includes/views/        V: the HTML templates (layout/, partials/,
                         home/, catalogue/, borrow/, account/, auth/,
                         pages/, admin/, errors/) - no queries in them
  includes/controllers/  C: HomeController, CatalogueController,
                         BorrowController, AccountController,
                         AuthController, PageController and admin/
                         (AdminController + one controller per panel page)
  includes/core/         the base code: Database (Singleton), Controller,
                         View, Auth, Csrf, Flash, Validator, Paginator,
                         ImageUploader, LibraryException
  includes/              config.php, db.php, auth.php, functions.php,
                         init.php (loads everything, every page needs it)
  assets/           css/main.css (dark + light theme), fonts/ (Inter and
                    Fraunces, SIL Open Font License), js/main.js,
                    js/ajax.js (every Ajax request), img/, uploads/covers/,
                    vendor/ (Bootstrap 4.6.1 and jQuery 3.6.0)
  sql/database.sql  the tables + the BIG sample catalogue: 16 categories,
                    1,023 real books, 1,983 copies (the site uses this one)
  sql/small/database-small.sql
                    the same tables with the SHORT sample data, 5-10 rows
                    in each table, as the course guide asks. Import it
                    instead if a short data set is wanted.
  tests/            unit_tests.php, http_tests.php, singleton_demo.php
  docs/             screenshots/ (10 pictures), diagrams/ (UML + ERD + MVC),
                    reports/ (phase 1 and phase 2, PDF + Word),
                    Grading-Proof-Group46.pdf (proof of each grading item).


TESTS (optional, from the project folder in a command window)
----------------------------------------------------------------------
  C:\xampp\php\php.exe tests\unit_tests.php
      33 tests of the delay / fine rules, the form validation and the
      Database Singleton.

  C:\xampp\php\php.exe tests\http_tests.php http://localhost/library-system
      58 tests on the real pages, the Ajax answers, the featured
      series and the dark theme (reader, librarian, admin).
      It CHANGES the data: import sql\database.sql again before and after.

  C:\xampp\php\php.exe tests\singleton_demo.php
      shows that every part of the site gets the SAME database object.


IF SOMETHING GOES WRONG
----------------------------------------------------------------------
- "Cannot connect to the database": start MySQL in XAMPP, import
  sql\database.sql, and check the settings in includes\db.php.
- MySQL does not start (port 3306 busy): stop the other MySQL, or change
  the port in XAMPP and DB_PORT in includes\db.php.
- Pages open without styles or links are broken: the folder was renamed
  or put inside another folder. Set BASE_URL in includes\config.php,
  for example:  define('BASE_URL', '/my-folder-name');
- To see PHP errors while developing: set APP_DEBUG to true in
  includes\config.php.
