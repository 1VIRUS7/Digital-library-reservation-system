<p align="center">
  <img src="docs/banner.png" alt="Digital Library Reservation System" width="100%">
</p>

<p align="center">
  <img alt="PHP 8" src="https://img.shields.io/badge/PHP_8-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img alt="Bootstrap 4.6" src="https://img.shields.io/badge/Bootstrap_4.6-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white">
  <img alt="jQuery" src="https://img.shields.io/badge/jQuery-0769AD?style=for-the-badge&logo=jquery&logoColor=white">
  <img alt="JavaScript" src="https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black">
  <img alt="HTML5" src="https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white">
  <img alt="CSS3" src="https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css&logoColor=white">
</p>

<p align="center">
  <b>Search the catalogue · reserve a copy online · track every loan and fine</b><br>
  <sub>SW302 Web Engineering &amp; Development · Card 43 · Group 46 · Egyptian Russian University</sub>
</p>

## ✨ Features

<table>
  <tr><td>📚 <b>1,023 real books</b></td><td>16 categories, 1,983 copies, real covers and a <i>Featured series</i> front row</td></tr>
  <tr><td>🔎 <b>Live search</b></td><td>suggestions and results change while you type (Ajax)</td></tr>
  <tr><td>📅 <b>Online booking</b></td><td>choose 7, 14 or 21 days, get a booking code, collect the book at the desk</td></tr>
  <tr><td>🚦 <b>Loan colours</b></td><td><img alt="on time" src="https://img.shields.io/badge/on_time-22c55e?style=flat-square"> <img alt="3 days or less" src="https://img.shields.io/badge/3_days_or_less-f59e0b?style=flat-square"> <img alt="late, 2 EGP a day" src="https://img.shields.io/badge/late_(2_EGP_a_day)-ef4444?style=flat-square"></td></tr>
  <tr><td>🧑‍💼 <b>Library panel</b></td><td>loans, copies, waiting lists, fines, messages and reports with CSV export</td></tr>
  <tr><td>🛡️ <b>Three roles</b></td><td>reader, librarian and admin, each with its own pages</td></tr>
  <tr><td>🌙 <b>Dark theme</b></td><td>dark by default, light one click away</td></tr>
  <tr><td>🏗️ <b>MVC + Singleton</b></td><td>object-oriented PHP 8, no framework, one shared database connection</td></tr>
</table>

## 📸 Screenshots

<table>
  <tr>
    <td width="50%" align="center"><img src="docs/preview/home.jpg" alt="Home page"><br><b>Home</b></td>
    <td width="50%" align="center"><img src="docs/preview/catalogue.jpg" alt="Catalogue"><br><b>Catalogue</b></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/preview/book-details.jpg" alt="Book page"><br><b>Book page</b></td>
    <td align="center"><img src="docs/preview/borrow-form.jpg" alt="Borrow form"><br><b>Borrow form</b></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/preview/my-loans.jpg" alt="My loans"><br><b>My loans</b></td>
    <td align="center"><img src="docs/preview/admin-dashboard.jpg" alt="Library panel dashboard"><br><b>Library panel</b></td>
  </tr>
</table>

<p align="center"><sub>Full-page screenshots: <a href="docs/screenshots/">docs/screenshots</a></sub></p>

## 🚀 Run it

### ☁️ GitHub Codespaces

[![Open in GitHub Codespaces](https://github.com/codespaces/badge.svg)](https://codespaces.new/1VIRUS7/Digital-library-reservation-system)

> [!TIP]
> Press **Code → Codespaces → Create codespace on main**. After 3 to 5 minutes the site opens on port **8080** with all the books loaded. To reset the data, run `bash .devcontainer/reset-db.sh`.

### 🖥️ XAMPP (Windows)

1. Clone the repo into `D:\xampp\htdocs\library-system` and start **Apache** and **MySQL**.
2. In <http://localhost/phpmyadmin>, import `sql/database.sql`.
3. Open <http://localhost/library-system>.

> [!NOTE]
> The folder must be `htdocs\library-system\index.php`, not one folder deeper. More help is in [README.txt](README.txt); to put the site online, see [docs/DEPLOY.md](docs/DEPLOY.md).

## 🔑 Test accounts

| Role | Email | Password |
|------|-------|----------|
| <img alt="Admin" src="https://img.shields.io/badge/Admin-dc2626?style=flat-square"> | admin@library.test | `Admin@123` |
| <img alt="Librarian" src="https://img.shields.io/badge/Librarian-d97706?style=flat-square"> | librarian@library.test | `Librarian@123` |
| <img alt="Reader" src="https://img.shields.io/badge/Reader-2563eb?style=flat-square"> | student@library.test | `Student@123` |

## 🗂️ Project structure

```text
index.php, list.php, ...   page addresses (each one calls a controller)
admin/  ajax/              library panel and Ajax addresses
includes/models/           M  one class per table
includes/views/            V  the HTML of every page
includes/controllers/      C  the logic of every page
includes/core/             Database (Singleton), Auth, Validator, ...
assets/                    CSS, JavaScript, fonts, book covers, Bootstrap + jQuery
sql/database.sql           tables + sample data
tests/                     unit and page tests
docs/                      reports, screenshots, diagrams
```

## 📄 Documents

<p>
  <a href="docs/reports/Phase1-Report.pdf"><img alt="Phase 1 report" src="https://img.shields.io/badge/Phase_1_report-PDF-e11d48?style=for-the-badge"></a>
  <a href="docs/reports/Phase2-Report.pdf"><img alt="Phase 2 report" src="https://img.shields.io/badge/Phase_2_report-PDF-e11d48?style=for-the-badge"></a>
  <a href="docs/Grading-Proof-Group46.pdf"><img alt="Grading proof" src="https://img.shields.io/badge/Grading_proof-PDF-f59e0b?style=for-the-badge"></a>
  <a href="docs/diagrams/"><img alt="UML and ERD diagrams" src="https://img.shields.io/badge/UML_and_ERD-diagrams-10b981?style=for-the-badge"></a>
</p>

## 🧪 Tests

```bat
D:\xampp\php\php.exe tests\unit_tests.php
D:\xampp\php\php.exe tests\http_tests.php http://localhost/library-system
```

33 unit tests and 58 page tests. The page tests change the data, so import `sql/database.sql` again afterwards.

## 👥 Team · Group 46

| # | Name | Student no. |
|---|------|-------------|
| 1 | Abdelrahman Mohamed (team leader) | 235012 |
| 2 | Moataz Fekry | 235062 |
| 3 | Islam Essam | 235247 |
| 4 | Abdelrahman Elsayed | 235260 |
| 5 | Mo'men Mohamed | 235370 |
| 6 | Mohamed Essam | 235420 |
