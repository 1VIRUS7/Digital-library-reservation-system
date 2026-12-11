# Digital Library Reservation System

SW302 Web Engineering & Development, project card 43, Group 46 (Egyptian Russian University, Faculty of Artificial Intelligence).

Readers search the catalogue, book a free copy online, pick it up at the desk, renew it and follow their return dates. The system counts the days late and the fine (2.00 EGP a day) and colours every loan green (on time), yellow (3 days or less left) or red (late). Librarians manage loans, books, copies, waiting lists, fines and reports; the admin also manages users.

Built with HTML5, CSS3, Bootstrap 4.6.1, jQuery 3.6.0 (local files, no CDN), JavaScript, PHP 8 (object-oriented, no framework) and MySQL / MariaDB on XAMPP.

The full course README (team members, what to try, troubleshooting) is in [README.txt](README.txt). The reports, screenshots and UML / ERD diagrams are in [docs/](docs/).

---

## Run it on Windows with XAMPP (XAMPP on the D: drive)

The repository folder **is** the website folder, so it must be cloned straight into `htdocs` with the name `library-system`.
You should end up with:

```
D:\xampp\htdocs\library-system\index.php
```

and **not** `D:\xampp\htdocs\library-system\library-system\index.php` (one folder inside another is what gives a 404).

1. **Start XAMPP.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.

2. **Move any old copy out of the way.** If `D:\xampp\htdocs\library-system` already exists (for example from the ZIP), rename it to `library-system-old`. Git can only clone into a folder that does not exist yet or is empty.

3. **Clone the repository into htdocs.** Use either option:

   - **GitHub Desktop** (easiest):
     1. *File > Clone repository...*, open the **GitHub.com** tab and pick `1VIRUS7/Digital-library-reservation-system`.
     2. In **Local path**, type `D:\xampp\htdocs\library-system`. The box must end in `\library-system`; if you used *Choose...*, GitHub Desktop adds `\Digital-library-reservation-system` to the end, so delete that part.
     3. Press **Clone**.
   - **Command line** (Git for Windows):

     ```bat
     git clone https://github.com/1VIRUS7/Digital-library-reservation-system.git D:\xampp\htdocs\library-system
     ```

     The repository is private, so Git opens a GitHub sign-in window the first time.

4. **Create the database.** Open <http://localhost/phpmyadmin>, go to the **Import** tab, choose `D:\xampp\htdocs\library-system\sql\database.sql` and press **Import** (or **Go**). It creates the database `library_db` with 9 tables and sample data. Importing it again resets the demo data.

5. **Open the site:** <http://localhost/library-system>

### Test accounts

| Role      | Email                    | Password        |
|-----------|--------------------------|-----------------|
| Admin     | admin@library.test       | `Admin@123`     |
| Librarian | librarian@library.test   | `Librarian@123` |
| Reader    | student@library.test     | `Student@123`   |

More readers (all `Student@123`): sara@library.test (late book + unpaid fine), omar@library.test, mona@library.test, youssef@library.test.

---

## Editing the project

There is no build step: edit a file in `D:\xampp\htdocs\library-system` (VS Code works well: *File > Open Folder*), save, and refresh the browser.

| What you want to change                     | File |
|---------------------------------------------|------|
| Database host / user / password / port      | `includes/db.php` |
| Library rules (loan days, fine per day, ...) | `includes/config.php` |
| Show PHP errors while developing            | `APP_DEBUG` in `includes/config.php` |
| Styles                                      | `assets/css/main.css` |
| JavaScript                                  | `assets/js/main.js` |
| Tables and sample data                      | `sql/database.sql` |
| Public / reader pages                       | `index.php`, `list.php`, `details.php`, `borrow.php`, `my.php`, ... |
| Librarian / admin panel                     | `admin/` |
| Classes (Book, Loan, Fine, Circulation, ...) | `includes/classes/` |

The data you add in the browser lives in MySQL, not in Git. If you change the tables or the sample data and want to keep that, put the change in `sql/database.sql` and commit it.

### Saving your changes to GitHub

- **GitHub Desktop:** it lists the changed files. Type a short summary, press **Commit to main**, then **Push origin**. (*Repository > Open in Visual Studio Code* opens the project for editing.)
- **Command line**, from `D:\xampp\htdocs\library-system`:

  ```bat
  git add -A
  git commit -m "Describe what you changed"
  git push
  ```

To get changes made on another computer (or by a teammate): **Fetch / Pull origin** in GitHub Desktop, or `git pull`.

### Making the submission ZIP

Zip the `library-system` folder without its hidden `.git` folder, or use **Code > Download ZIP** on GitHub and rename the extracted folder from `Digital-library-reservation-system-main` to `library-system`.

---

## Tests (optional)

From `D:\xampp\htdocs\library-system` in a command window:

```bat
D:\xampp\php\php.exe tests\unit_tests.php
D:\xampp\php\php.exe tests\http_tests.php http://localhost/library-system
```

`unit_tests.php` runs 28 tests of the delay / fine rules and the form validation. `http_tests.php` runs 46 tests on the real pages and **changes the data**, so import `sql/database.sql` again before and after.
