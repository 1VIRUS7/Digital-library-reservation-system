<p align="center">
  <img src="docs/banner.png" alt="Digital Library Reservation System: shelves of books in the site's dark midnight-library theme" width="100%">
</p>

<p align="center">
  <img alt="PHP 8" src="https://img.shields.io/badge/PHP-8-8ea6ff?style=flat-square&logo=php&logoColor=white&labelColor=111729">
  <img alt="MySQL / MariaDB" src="https://img.shields.io/badge/MySQL-MariaDB-f0bd5a?style=flat-square&logo=mysql&logoColor=white&labelColor=111729">
  <img alt="Bootstrap 4.6.1" src="https://img.shields.io/badge/Bootstrap-4.6.1-8ea6ff?style=flat-square&logo=bootstrap&logoColor=white&labelColor=111729">
  <img alt="jQuery 3.6.0" src="https://img.shields.io/badge/jQuery-3.6.0-f0bd5a?style=flat-square&logo=jquery&logoColor=white&labelColor=111729">
  <img alt="Pattern: MVC" src="https://img.shields.io/badge/pattern-MVC-8ea6ff?style=flat-square&labelColor=111729">
  <img alt="Tests: 33 unit + 58 HTTP" src="https://img.shields.io/badge/tests-33%20unit%20%2B%2058%20HTTP-f0bd5a?style=flat-square&labelColor=111729">
</p>

<p align="center">
  <b>SW302 Web Engineering &amp; Development</b> · project card 43 · Group 46<br>
  Egyptian Russian University, Faculty of Artificial Intelligence
</p>

<p align="center">
  <a href="#run-it-on-github-codespaces">Codespaces</a> ·
  <a href="#run-it-on-windows-with-xampp">XAMPP</a> ·
  <a href="#test-accounts">Test accounts</a> ·
  <a href="#screenshots">Screenshots</a> ·
  <a href="#documents">Reports</a> ·
  <a href="docs/DEPLOY.md">Put it online</a>
</p>

---

## About

Readers search the catalogue, book a free copy online, pick it up at the desk, renew it and follow their return dates. The system counts the days late and the fine (2.00 EGP a day) and colours every loan green (on time), yellow (3 days or less left) or red (late). Librarians manage loans, books, copies, waiting lists, fines and reports; the admin also manages users.

| Who / what     | What it does                                                                                      |
|----------------|---------------------------------------------------------------------------------------------------|
| **Catalogue**  | 1,023 real books in 16 categories, 1,983 copies, real covers, a *Featured series* front row        |
| **Readers**    | search with live suggestions, book a copy, renew (+7 days), *My loans* in green / yellow / red     |
| **Librarians** | hand over and take back books, copies, waiting lists, fines, messages, reports with CSV export     |
| **Admin**      | everything above, plus user accounts and roles                                                     |
| **Ajax**       | 6 features (suggestions, live results, email check, renew, messages, panel badges)                 |
| **Look**       | dark *midnight library* theme by default; the sun / moon button switches to light and is remembered |

Built with HTML5, CSS3, Bootstrap 4.6.1, jQuery 3.6.0 (local files, no CDN), JavaScript, PHP 8 (object-oriented, MVC, no framework) and MySQL / MariaDB on XAMPP. The full course README (team, what to try, troubleshooting) is [README.txt](README.txt).

## Screenshots

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/04-borrow-form.png" alt="Borrow form"><br><sub>Borrow form</sub></td>
    <td width="50%"><img src="docs/screenshots/07-my-loans-colours.png" alt="My loans in green, yellow and red"><br><sub>My loans: on time, close, late</sub></td>
  </tr>
</table>

<details>
<summary><b>All 10 screenshots</b></summary>

| # | Page | # | Page |
|---|------|---|------|
| 01 | [Home page](docs/screenshots/01-home-page.png) | 06 | [Form error message](docs/screenshots/06-form-error-message.png) |
| 02 | [Catalogue list](docs/screenshots/02-catalogue-list.png) | 07 | [My loans colours](docs/screenshots/07-my-loans-colours.png) |
| 03 | [Book details](docs/screenshots/03-book-details.png) | 08 | [My loans, late book](docs/screenshots/08-my-loans-late.png) |
| 04 | [Borrow form](docs/screenshots/04-borrow-form.png) | 09 | [Admin dashboard](docs/screenshots/09-admin-dashboard.png) |
| 05 | [Booking confirmation](docs/screenshots/05-booking-confirmation.png) | 10 | [Admin reports](docs/screenshots/10-admin-reports.png) |

</details>

---

## Run it on GitHub Codespaces

[![Open in GitHub Codespaces](https://github.com/codespaces/badge.svg)](https://codespaces.new/1VIRUS7/Digital-library-reservation-system)

Codespaces runs the whole site (PHP 8.3, Apache and MariaDB) on a GitHub machine and shows it in your browser. The setup is in the `.devcontainer` folder.

1. On this repository's page on GitHub, press the green **Code** button, open the **Codespaces** tab and press **Create codespace on main** (or use the button above).
2. Wait while it sets up. The first time takes about 3 to 5 minutes: it builds the web server and imports `sql/database.sql` by itself. It is ready when the terminal says **The library website is running on port 8080**.
3. The site opens in a new browser tab. If it does not (the browser may block the pop-up), open the **PORTS** tab at the bottom, find **8080 (Library website)** and click the globe icon (*Open in Browser*), or Ctrl+click the address printed in the terminal.
4. Log in with the [test accounts](#test-accounts) below.

<details>
<summary><b>Good to know</b> (updates, free hours, editing, resetting the data, sharing)</summary>

- **Updates.** Every time the codespace starts, `.devcontainer/start.sh` gets the newest code from GitHub `main` and, if `sql/database.sql` has changed since it was loaded, saves the old data in `/workspaces/library-db-backups` and loads the new file. So the codespace always has the same code and the same books as GitHub. It skips the update when you are on another branch or have changes that are not committed (set `LIBRARY_AUTO_PULL=0` to turn it off). To update a codespace that is already open, run `bash .devcontainer/start.sh` in its terminal. A codespace made before Dec 13 still has the old start script: run `git pull` once, then `bash .devcontainer/start.sh`.
- **Free hours.** Personal GitHub accounts get 120 core hours and 15 GB of storage free each month, which is about 60 hours on the default 2-core machine (GitHub Pro, for example from the Student Developer Pack, gets 180 core hours). A codespace stops by itself after 30 minutes without activity. When you finish, stop it at <https://github.com/codespaces> (*...* > *Stop codespace*), and delete the ones you no longer need. Opening it again later keeps the site and its data.
- **Editing.** The codespace is VS Code in the browser: edit a file, save, and refresh the site tab. Your changes stay in the codespace until you commit and push them from the **Source Control** panel.
- **Reset the sample data** (like importing the SQL again in phpMyAdmin): run `bash .devcontainer/reset-db.sh` in the terminal. It loads the big catalogue (`sql/database.sql`, 1,023 books with real covers). `bash .devcontainer/reset-db.sh small` loads the short version (`sql/small/database-small.sql`, 9 books). The codespace remembers which file you loaded, so after `reset-db.sh small` it keeps the short version when it restarts. Run it before and after `php tests/http_tests.php http://127.0.0.1:8080`.
- **Sharing the site.** The address is private: only you, signed in to GitHub, can open it. To show it to someone else, right-click port 8080 in the **PORTS** tab and choose *Port Visibility > Public*. For an address that works without a running codespace, see [docs/DEPLOY.md](docs/DEPLOY.md).
- **PHP errors** are written to `/var/log/apache2/error.log` (`tail -f /var/log/apache2/error.log`).
- **XAMPP is not affected.** `includes/db.php` still uses `localhost`, `root` and an empty password; only the codespace sets `DB_HOST` to `127.0.0.1`.

</details>

## Run it on Windows with XAMPP

The repository folder **is** the website folder, so it must be cloned straight into `htdocs` with the name `library-system` (XAMPP on the D: drive here). You should end up with `D:\xampp\htdocs\library-system\index.php`, and **not** `D:\xampp\htdocs\library-system\library-system\index.php` (one folder inside another is what gives a 404).

1. **Start XAMPP.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Move any old copy out of the way.** If `D:\xampp\htdocs\library-system` already exists (for example from the ZIP), rename it to `library-system-old`. Git can only clone into a folder that does not exist yet or is empty.
3. **Clone the repository into htdocs.** Use either option:
   - **GitHub Desktop** (easiest): *File > Clone repository...*, open the **GitHub.com** tab and pick `1VIRUS7/Digital-library-reservation-system`. In **Local path**, type `D:\xampp\htdocs\library-system` (the box must end in `\library-system`; if you used *Choose...*, GitHub Desktop adds `\Digital-library-reservation-system` to the end, so delete that part). Press **Clone**.
   - **Command line** (Git for Windows). The repository is private, so Git opens a GitHub sign-in window the first time:

     ```bat
     git clone https://github.com/1VIRUS7/Digital-library-reservation-system.git D:\xampp\htdocs\library-system
     ```

4. **Create the database.** Open <http://localhost/phpmyadmin>, go to the **Import** tab, choose `D:\xampp\htdocs\library-system\sql\database.sql` and press **Import** (or **Go**). It creates the database `library_db` with 9 tables and the big sample catalogue (16 categories, 1,023 books, 1,983 copies). Importing it again resets the demo data. `sql\small\database-small.sql` is the short version with 5 to 10 rows per table, as the course guide asks.
5. **Open the site:** <http://localhost/library-system>

## Test accounts

| Role      | Email                    | Password        |
|-----------|--------------------------|-----------------|
| Admin     | admin@library.test       | `Admin@123`     |
| Librarian | librarian@library.test   | `Librarian@123` |
| Reader    | student@library.test     | `Student@123`   |

More readers (all `Student@123`): sara@library.test (late book + unpaid fine), omar@library.test, mona@library.test, youssef@library.test.

---

## Project structure

The code follows the **MVC** pattern. A page file such as `list.php` is only the address: it calls `CatalogueController::index()`, which reads the request, asks the models for the data and gives it to the view `includes/views/catalogue/list.php`.

```text
library-system/
├── index.php, list.php, details.php, borrow.php, my.php, login.php, ...   page addresses
├── admin/                 librarian / admin panel addresses
├── ajax/                  Ajax addresses (JSON answers)
├── includes/
│   ├── core/              Database (Singleton), Controller, View, Auth, Csrf, Validator, ...
│   ├── models/            M: one class per table (Book, Loan, Fine, Circulation, ...)
│   ├── views/             V: the HTML of every page
│   ├── controllers/       C: the logic of every page (panel: controllers/admin/)
│   ├── config.php         library rules (loan days, fine per day, ...)
│   └── db.php             database connection settings
├── assets/                css (dark + light theme), js (main.js, ajax.js), fonts, img,
│                          uploads/covers, vendor (Bootstrap 4.6.1, jQuery 3.6.0)
├── sql/                   database.sql (1,023 books) and small/database-small.sql
├── tests/                 unit_tests.php, http_tests.php, singleton_demo.php
├── docs/                  reports, screenshots, UML / ERD diagrams, grading proof, DEPLOY.md
├── .devcontainer/         GitHub Codespaces setup
├── deploy/, render.yaml   online version (Render, Docker)
└── README.txt             course README
```

## Documents

| Document | File |
|----------|------|
| Phase 1 report | [docs/reports/Phase1-Report.pdf](docs/reports/Phase1-Report.pdf) |
| Phase 2 report | [docs/reports/Phase2-Report.pdf](docs/reports/Phase2-Report.pdf) |
| Proof of each grading item (what it does, where the code is, how to try it) | [docs/Grading-Proof-Group46.pdf](docs/Grading-Proof-Group46.pdf) |
| UML, ERD and MVC diagrams | [docs/diagrams/](docs/diagrams/) |
| Put the site online (Render, InfinityFree, public Codespaces port) | [docs/DEPLOY.md](docs/DEPLOY.md) |

<details>
<summary><b>The book catalogue</b></summary>

`sql/database.sql` holds 1,023 books in 16 categories, with 1,983 copies:

- **Books 1-9** are the course textbooks of the short sample data (Clean Code, Introduction to Algorithms, Deep Learning, Palace Walk, ...). The loans, waiting lists, fines and tests use them, so they never change.
- **Books 10-1009** are 1,000 of the greatest books of all time: the *1001 Books You Must Read Before You Die* list (ed. Peter Boxall), as published on Open Library, plus about 330 classics of poetry, drama, philosophy, history and science that a novels-only list leaves out (Homer, Shakespeare, Plato, Darwin, Rumi, Ibn Khaldun, ...). They are ordered by how many [Open Library](https://openlibrary.org) readers have them on their shelves; the order sets the number of copies (the top 100 have 3-4).
- **Books 1010-1023** complete the **featured series** of the home page front row: *A Song of Ice and Fire* 1-5 (George R. R. Martin, the books behind HBO's *Game of Thrones*), *Harry Potter* 2-7 (book 1 is book 10) and *Silo* 1-3 (Hugh Howey's *Wool*, *Shift* and *Dust*, the books behind Apple TV+'s *Silo*). *The Hobbit* (16) and *Dune* (19) are in the front row too. Each has 3 copies, a real cover and a short description written for the library.
- **Series and the front row** are columns of the `books` table: `series` (e.g. `Harry Potter`), `series_no` (1, 2, 3 ...) and `featured_rank` (the place in the front row, empty = not shown). The librarian sets them in *Library panel > Books > Edit*. The book page lists the whole series in reading order, and the catalogue search also finds a series name (try `silo`).
- Title, author, ISBN, publisher, year, pages and description come from one English edition on Open Library. The covers come from the Open Library Covers API and are saved in `assets/uploads/covers/book-N.jpg` (300 px wide), so the site works offline and uses no CDN.

</details>

<details>
<summary><b>Editing the project</b> (which file to change)</summary>

There is no build step: edit a file in `D:\xampp\htdocs\library-system` (VS Code works well: *File > Open Folder*), save, and refresh the browser.

| What you want to change                     | File |
|---------------------------------------------|------|
| Database host / user / password / port      | `includes/db.php` (or `includes/db.local.php` on a web host, see [docs/DEPLOY.md](docs/DEPLOY.md)) |
| Library rules (loan days, fine per day, ...) | `includes/config.php` |
| Show PHP errors while developing            | `APP_DEBUG` in `includes/config.php` |
| Styles (dark + light theme, colours are CSS variables) | `assets/css/main.css`; fonts in `assets/fonts` (Inter + Fraunces, SIL Open Font License) |
| JavaScript                                  | `assets/js/main.js` (forms, theme, featured row), `assets/js/ajax.js` (every Ajax request) |
| The online version (Render / Docker)        | `render.yaml`, `deploy/` (Dockerfile, start script, Apache / PHP / MariaDB settings) |
| Ajax answers (JSON)                         | `ajax/` (each file calls a controller method) |
| Tables and sample data (big catalogue, 1,023 books) | `sql/database.sql` |
| Short sample data (5-10 rows per table, for the course guide) | `sql/small/database-small.sql` |
| Public / reader pages                       | `index.php`, `list.php`, `details.php`, `borrow.php`, `my.php`, ... |
| Librarian / admin panel (addresses)         | `admin/` |
| **M**odels: one class per table             | `includes/models/` |
| **V**iews: the HTML of every page           | `includes/views/` |
| **C**ontrollers: the logic of every page    | `includes/controllers/` (panel: `includes/controllers/admin/`) |
| Base classes (Database, Controller, View, Auth, Validator, ...) | `includes/core/` |

The data you add in the browser lives in MySQL, not in Git. If you change the tables or the sample data and want to keep that, put the change in `sql/database.sql` and commit it.

</details>

<details>
<summary><b>Saving changes to GitHub and keeping every copy on the same data</b></summary>

**Saving your changes**

- **GitHub Desktop:** it lists the changed files. Type a short summary, press **Commit to main**, then **Push origin**. (*Repository > Open in Visual Studio Code* opens the project for editing.)
- **Command line**, from `D:\xampp\htdocs\library-system`:

  ```bat
  git add -A
  git commit -m "Describe what you changed"
  git push
  ```

To get changes made on another computer (or by a teammate): **Fetch / Pull origin** in GitHub Desktop, or `git pull`.

**Keeping every copy on the same data**

XAMPP, a codespace and the online site all load the same file, `sql/database.sql`. A codespace and the online site load it again by themselves when it changes. XAMPP does not: after a pull that changes `sql/database.sql` (GitHub Desktop lists it under the changed files), import it again in phpMyAdmin (step 4 above), or run this in a Command Prompt:

```bat
D:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < D:\xampp\htdocs\library-system\sql\database.sql
```

To check that two copies match, open the home page of each one. The boxes at the top should both show **1023 Titles** and **1983 Copies**, and the dark **Featured series** row should start with *A Game of Thrones*. The admin dashboard shows the same counts.

**Making the submission ZIP**

Zip the `library-system` folder without its hidden `.git` folder, or use **Code > Download ZIP** on GitHub and rename the extracted folder from `Digital-library-reservation-system-main` to `library-system`.

</details>

## Tests

From `D:\xampp\htdocs\library-system` in a command window:

```bat
D:\xampp\php\php.exe tests\unit_tests.php
D:\xampp\php\php.exe tests\http_tests.php http://localhost/library-system
```

`unit_tests.php` runs 33 tests of the delay / fine rules, the form validation and the Database Singleton. `http_tests.php` runs 58 tests on the real pages, the Ajax answers, the featured series and the dark theme, and **changes the data**, so import `sql/database.sql` again before and after. `singleton_demo.php` shows that every part of the site gets the same database object.

## Team (Group 46)

| # | Name                | Student number |
|---|---------------------|----------------|
| 1 | Abdelrahman Mohamed (team leader) | 235012 |
| 2 | Moataz Fekry        | 235062 |
| 3 | Islam Essam         | 235247 |
| 4 | Abdelrahman Elsayed | 235260 |
| 5 | Mo'men Mohamed      | 235370 |
| 6 | Mohamed Essam       | 235420 |
