-- =====================================================================
--  Digital Library Reservation System  (SW302 - Web Engineering)
--  Database: library_db  -  MySQL 5.7+/8 or MariaDB 10.3+ (XAMPP)
--  Import this file in phpMyAdmin (Import tab) or run:
--      mysql -u root < sql/small/database-small.sql
--  SHORT version: 5-10 sample rows per table (9 books, 10 copies), as the
--  course guide asks. sql/database.sql is the same with the large catalogue.
--  Sample dates are relative to the day you import the file, so the
--  "on time / close / late" colours always show up in the demo.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS library_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;

DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS fines;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS book_copies;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1) users : readers (students), librarians and admins
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  password    VARCHAR(255) NOT NULL,              -- password_hash()
  phone       VARCHAR(20)  NULL,
  student_no  VARCHAR(20)  NULL,
  role        ENUM('reader','librarian','admin') NOT NULL DEFAULT 'reader',
  status      ENUM('active','blocked')            NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) categories
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(80)  NOT NULL,
  description VARCHAR(255) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) books : the catalogue (one row per title)
-- ---------------------------------------------------------------------
CREATE TABLE books (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id    INT UNSIGNED NOT NULL,
  title          VARCHAR(200) NOT NULL,
  author         VARCHAR(200) NOT NULL,
  isbn           VARCHAR(13)  NOT NULL,
  publisher      VARCHAR(120) NULL,
  publish_year   SMALLINT UNSIGNED NULL,
  pages          SMALLINT UNSIGNED NULL,
  language       VARCHAR(40)  NOT NULL DEFAULT 'English',
  shelf_location VARCHAR(30)  NULL,
  description    TEXT NULL,
  cover          VARCHAR(255) NULL,                 -- file name in assets/uploads/covers
  series         VARCHAR(100) NULL,                 -- e.g. 'Harry Potter' (NULL = a single book)
  series_no      TINYINT UNSIGNED NULL,             -- its number in the series (1, 2, 3 ...)
  featured_rank  SMALLINT UNSIGNED NULL,            -- place in the home page front row (NULL = not shown)
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_books_isbn (isbn),
  KEY idx_books_title (title),
  KEY idx_books_author (author),
  KEY idx_books_series (series),
  KEY idx_books_featured (featured_rank),
  CONSTRAINT fk_books_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4) book_copies : the physical copies of each book
-- ---------------------------------------------------------------------
CREATE TABLE book_copies (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  book_id        INT UNSIGNED NOT NULL,
  barcode        VARCHAR(20)  NOT NULL,
  status         ENUM('available','reserved','on_loan','maintenance','lost') NOT NULL DEFAULT 'available',
  condition_note VARCHAR(150) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_copies_barcode (barcode),
  KEY idx_copies_status (book_id, status),
  CONSTRAINT fk_copies_book FOREIGN KEY (book_id)
    REFERENCES books (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5) loans : borrowing of one copy by one reader
--    pending   = booked online, waiting for pickup at the desk
--    active    = the reader has the book (late = active + due_date < today)
--    returned  = back in the library
--    cancelled = cancelled by the reader/librarian or pickup time expired
-- ---------------------------------------------------------------------
CREATE TABLE loans (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code            VARCHAR(20)  NULL,
  user_id         INT UNSIGNED NOT NULL,
  copy_id         INT UNSIGNED NOT NULL,
  loan_days       TINYINT UNSIGNED NOT NULL DEFAULT 14,
  status          ENUM('pending','active','returned','cancelled') NOT NULL DEFAULT 'pending',
  pickup_deadline DATE NULL,
  borrowed_at     DATETIME NULL,
  due_date        DATE NOT NULL,
  returned_at     DATETIME NULL,
  renew_count     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  issued_by       INT UNSIGNED NULL,
  notes           VARCHAR(255) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_loans_code (code),
  KEY idx_loans_status (status, due_date),
  CONSTRAINT fk_loans_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_loans_copy FOREIGN KEY (copy_id)
    REFERENCES book_copies (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_loans_staff FOREIGN KEY (issued_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6) reservations : waiting list for books with no free copy
--    waiting -> fulfilled (turned into a pending loan) or cancelled
-- ---------------------------------------------------------------------
CREATE TABLE reservations (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(20)  NULL,
  user_id     INT UNSIGNED NOT NULL,
  book_id     INT UNSIGNED NOT NULL,
  status      ENUM('waiting','fulfilled','cancelled') NOT NULL DEFAULT 'waiting',
  loan_id     INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reservations_code (code),
  KEY idx_res_queue (book_id, status, created_at),
  CONSTRAINT fk_res_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_res_book FOREIGN KEY (book_id)
    REFERENCES books (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_res_loan FOREIGN KEY (loan_id)
    REFERENCES loans (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7) fines : created when a book is returned late
-- ---------------------------------------------------------------------
CREATE TABLE fines (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  loan_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  days_late  INT UNSIGNED NOT NULL,
  amount     DECIMAL(8,2) NOT NULL,
  status     ENUM('unpaid','paid','waived') NOT NULL DEFAULT 'unpaid',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at    DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fines_loan (loan_id),
  CONSTRAINT fk_fines_loan FOREIGN KEY (loan_id)
    REFERENCES loans (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_fines_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8) messages : the contact form
-- ---------------------------------------------------------------------
CREATE TABLE messages (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  subject    VARCHAR(150) NOT NULL,
  body       TEXT NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_messages_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9) activity_log : who did what, and when (the library "movement")
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(50)  NOT NULL,
  details    VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_created (created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SAMPLE DATA
--  Test accounts (see README.txt):
--    admin@library.test      / Admin@123      (admin)
--    librarian@library.test  / Librarian@123  (librarian)
--    student@library.test    / Student@123    (reader)  - all readers use Student@123
-- =====================================================================

INSERT INTO users (id, name, email, password, phone, student_no, role, status, created_at) VALUES
(1, 'System Admin',     'admin@library.test',     '$2y$10$AbPoL.6nqB5HT6Paeo/3He7GcEtoLKYfdZbb51pk9LXhhS4UL.qxu', '01000000001', NULL,       'admin',     'active', NOW() - INTERVAL 120 DAY),
(2, 'Laila Librarian',  'librarian@library.test', '$2y$10$94zZVMqvElRn2yDx5o0NDuKN1KjACKb6OM/teGjstV5wjb7QKT/qe', '01000000002', NULL,       'librarian', 'active', NOW() - INTERVAL 110 DAY),
(3, 'Ahmed Hassan',     'student@library.test',   '$2y$10$W70FKvA6jJWZRXV33rYuY.OeKdZvsyvWvSUCFtrXkDoXQabA3uqWe', '01011111111', '221000101', 'reader',    'active', NOW() - INTERVAL 100 DAY),
(4, 'Sara Mahmoud',     'sara@library.test',      '$2y$10$W70FKvA6jJWZRXV33rYuY.OeKdZvsyvWvSUCFtrXkDoXQabA3uqWe', '01022222222', '221000102', 'reader',    'active', NOW() - INTERVAL 95 DAY),
(5, 'Omar Khaled',      'omar@library.test',      '$2y$10$W70FKvA6jJWZRXV33rYuY.OeKdZvsyvWvSUCFtrXkDoXQabA3uqWe', '01033333333', '221000103', 'reader',    'active', NOW() - INTERVAL 90 DAY),
(6, 'Mona Adel',        'mona@library.test',      '$2y$10$W70FKvA6jJWZRXV33rYuY.OeKdZvsyvWvSUCFtrXkDoXQabA3uqWe', '01044444444', '221000104', 'reader',    'active', NOW() - INTERVAL 80 DAY),
(7, 'Youssef Ali',      'youssef@library.test',   '$2y$10$W70FKvA6jJWZRXV33rYuY.OeKdZvsyvWvSUCFtrXkDoXQabA3uqWe', '01055555555', '221000105', 'reader',    'active', NOW() - INTERVAL 70 DAY);

INSERT INTO categories (id, name, description) VALUES
(1, 'Software Engineering',          'Clean code, design patterns and building software as a team.'),
(2, 'Algorithms & Data Structures',  'The theory and practice of efficient computation.'),
(3, 'Artificial Intelligence',       'Search, reasoning, machine learning and deep learning.'),
(4, 'Databases & Web',               'Relational databases, SQL and web development with PHP.'),
(5, 'Computer Networks',             'How the internet works, layer by layer.'),
(6, 'Literature',                    'Novels and classics for reading outside the curriculum.');

INSERT INTO books (id, category_id, title, author, isbn, publisher, publish_year, pages, language, shelf_location, description, cover, created_at) VALUES
(1, 1, 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', '9780132350884', 'Prentice Hall', 2008, 464, 'English', 'SE-A1',
 'A practical guide to writing code that other people can read and change: naming, functions, comments, error handling and refactoring, with many before/after examples.', 'book-1.png', NOW() - INTERVAL 100 DAY),
(2, 1, 'Design Patterns: Elements of Reusable Object-Oriented Software', 'Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides', '9780201633610', 'Addison-Wesley', 1994, 395, 'English', 'SE-A2',
 'The classic catalogue of 23 object-oriented design patterns such as Singleton, Factory, Observer and Strategy, with the problem each one solves.', 'book-2.png', NOW() - INTERVAL 99 DAY),
(3, 2, 'Introduction to Algorithms', 'Thomas H. Cormen, Charles E. Leiserson, Ronald L. Rivest, Clifford Stein', '9780262033848', 'MIT Press', 2009, 1312, 'English', 'CS-B1',
 'A complete reference on algorithms: sorting, graphs, dynamic programming, greedy methods and complexity, used in most university courses.', 'book-3.png', NOW() - INTERVAL 98 DAY),
(4, 3, 'Artificial Intelligence: A Modern Approach', 'Stuart Russell, Peter Norvig', '9780136042594', 'Pearson', 2009, 1152, 'English', 'AI-C1',
 'The standard AI textbook: intelligent agents, search, logic, planning, probabilistic reasoning and learning.', 'book-4.png', NOW() - INTERVAL 97 DAY),
(5, 3, 'Deep Learning', 'Ian Goodfellow, Yoshua Bengio, Aaron Courville', '9780262035613', 'MIT Press', 2016, 800, 'English', 'AI-C2',
 'The mathematics and practice of deep neural networks: optimisation, regularisation, convolutional and recurrent networks.', 'book-5.png', NOW() - INTERVAL 60 DAY),
(6, 4, 'Database System Concepts', 'Abraham Silberschatz, Henry F. Korth, S. Sudarshan', '9780073523323', 'McGraw-Hill', 2010, 1376, 'English', 'DB-D1',
 'Relational model, SQL, E-R design, normalisation, transactions and indexing explained step by step.', 'book-6.png', NOW() - INTERVAL 96 DAY),
(7, 4, 'PHP and MySQL Web Development', 'Luke Welling, Laura Thomson', '9780321833891', 'Addison-Wesley', 2016, 688, 'English', 'DB-D2',
 'Building dynamic, database-driven web sites with PHP and MySQL, from forms and sessions to security.', 'book-7.png', NOW() - INTERVAL 40 DAY),
(8, 5, 'Computer Networking: A Top-Down Approach', 'James F. Kurose, Keith W. Ross', '9780133594140', 'Pearson', 2016, 864, 'English', 'NW-E1',
 'Networking from the application layer down: HTTP, DNS, TCP, routing, link layer and network security.', 'book-8.png', NOW() - INTERVAL 30 DAY),
(9, 6, 'Palace Walk', 'Naguib Mahfouz', '9780385264662', 'Anchor Books', 1991, 498, 'English', 'LT-F1',
 'The first part of the Cairo Trilogy: the life of the al-Sayyid family in Cairo around the 1919 revolution.', 'book-9.png', NOW() - INTERVAL 10 DAY);

INSERT INTO book_copies (id, book_id, barcode, status, condition_note) VALUES
(1,  1, 'B0001-01', 'on_loan',   'Good'),
(2,  1, 'B0001-02', 'available', 'Some notes in pencil'),
(3,  2, 'B0002-01', 'available', 'Good'),
(4,  3, 'B0003-01', 'on_loan',   'Good'),
(5,  4, 'B0004-01', 'reserved',  'Good'),
(6,  5, 'B0005-01', 'on_loan',   'New'),
(7,  6, 'B0006-01', 'available', 'Good'),
(8,  7, 'B0007-01', 'available', 'Good'),
(9,  8, 'B0008-01', 'available', 'Cover repaired'),
(10, 9, 'B0009-01', 'on_loan',   'Good');

-- Loans: dates are relative to today so every colour shows up.
INSERT INTO loans (id, code, user_id, copy_id, loan_days, status, pickup_deadline, borrowed_at, due_date, returned_at, renew_count, issued_by, created_at) VALUES
-- Ahmed: on time (green) + close to the date (yellow) + one late return in the past
(1,  'LN-000001', 3, 1,  14, 'active',   NULL, NOW() - INTERVAL 10 DAY, CURDATE() + INTERVAL 4 DAY,  NULL, 0, 2, NOW() - INTERVAL 11 DAY),
(2,  'LN-000002', 3, 6,  14, 'active',   NULL, NOW() - INTERVAL 12 DAY, CURDATE() + INTERVAL 2 DAY,  NULL, 0, 2, NOW() - INTERVAL 13 DAY),
(3,  'LN-000003', 3, 3,  14, 'returned', NULL, NOW() - INTERVAL 47 DAY, CURDATE() - INTERVAL 33 DAY, NOW() - INTERVAL 30 DAY, 0, 2, NOW() - INTERVAL 48 DAY),
-- Sara: late (red) + a booking waiting for pickup + a late return
(4,  'LN-000004', 4, 4,  14, 'active',   NULL, NOW() - INTERVAL 20 DAY, CURDATE() - INTERVAL 6 DAY,  NULL, 0, 2, NOW() - INTERVAL 21 DAY),
(5,  'LN-000005', 4, 5,  14, 'pending',  CURDATE() + INTERVAL 2 DAY, NULL, CURDATE() + INTERVAL 14 DAY, NULL, 0, NULL, NOW()),
(6,  'LN-000006', 4, 8,  14, 'returned', NULL, NOW() - INTERVAL 33 DAY, CURDATE() - INTERVAL 19 DAY, NOW() - INTERVAL 15 DAY, 0, 2, NOW() - INTERVAL 34 DAY),
-- Omar: on time (21-day loan) + a late return long ago
(7,  'LN-000007', 5, 10, 21, 'active',   NULL, NOW() - INTERVAL 12 DAY, CURDATE() + INTERVAL 9 DAY,  NULL, 0, 2, NOW() - INTERVAL 13 DAY),
(8,  'LN-000008', 5, 2,  7,  'returned', NULL, NOW() - INTERVAL 59 DAY, CURDATE() - INTERVAL 52 DAY, NOW() - INTERVAL 50 DAY, 0, 2, NOW() - INTERVAL 60 DAY),
-- Mona: a late return (fine not paid yet)
(9,  'LN-000009', 6, 9,  14, 'returned', NULL, NOW() - INTERVAL 31 DAY, CURDATE() - INTERVAL 17 DAY, NOW() - INTERVAL 12 DAY, 0, 2, NOW() - INTERVAL 32 DAY),
-- Youssef: a late return (fine waived by the librarian)
(10, 'LN-000010', 7, 7,  14, 'returned', NULL, NOW() - INTERVAL 40 DAY, CURDATE() - INTERVAL 26 DAY, NOW() - INTERVAL 25 DAY, 0, 2, NOW() - INTERVAL 41 DAY);

INSERT INTO reservations (id, code, user_id, book_id, status, loan_id, created_at) VALUES
(1, 'RS-000001', 3, 5, 'fulfilled', 2,    NOW() - INTERVAL 15 DAY),
(2, 'RS-000002', 6, 5, 'waiting',   NULL, NOW() - INTERVAL 6 DAY),
(3, 'RS-000003', 7, 5, 'waiting',   NULL, NOW() - INTERVAL 3 DAY),
(4, 'RS-000004', 6, 9, 'waiting',   NULL, NOW() - INTERVAL 2 DAY),
(5, 'RS-000005', 5, 3, 'cancelled', NULL, NOW() - INTERVAL 9 DAY);

INSERT INTO fines (id, loan_id, user_id, days_late, amount, status, created_at, paid_at) VALUES
(1, 3,  3, 3, 6.00,  'paid',   NOW() - INTERVAL 30 DAY, NOW() - INTERVAL 29 DAY),
(2, 6,  4, 4, 8.00,  'unpaid', NOW() - INTERVAL 15 DAY, NULL),
(3, 8,  5, 2, 4.00,  'paid',   NOW() - INTERVAL 50 DAY, NOW() - INTERVAL 50 DAY),
(4, 9,  6, 5, 10.00, 'unpaid', NOW() - INTERVAL 12 DAY, NULL),
(5, 10, 7, 1, 2.00,  'waived', NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 25 DAY);

INSERT INTO messages (id, user_id, name, email, subject, body, is_read, created_at) VALUES
(1, 3,    'Ahmed Hassan', 'student@library.test', 'Extra copies of Deep Learning', 'Many students in my year are waiting for Deep Learning. Can the library add another copy?', 0, NOW() - INTERVAL 4 DAY),
(2, NULL, 'Nour Samir',   'nour@example.com',     'Opening hours in exams',        'Will the library stay open later during the final exams period?', 0, NOW() - INTERVAL 3 DAY),
(3, 6,    'Mona Adel',    'mona@library.test',    'Paying my fine',                'Can I pay my fine at the desk on Sunday morning?', 1, NOW() - INTERVAL 10 DAY),
(4, NULL, 'Karim Fathy',  'karim@example.com',    'Donating books',                'I have about 20 programming books I would like to donate to the library.', 1, NOW() - INTERVAL 20 DAY),
(5, 5,    'Omar Khaled',  'omar@library.test',    'Thank you',                     'The online booking saved me a lot of time. Thank you!', 1, NOW() - INTERVAL 6 DAY);

INSERT INTO activity_log (user_id, action, details, created_at) VALUES
(2, 'return',      'LN-000010: "Database System Concepts" returned 1 day(s) late, fine 2.00 EGP', NOW() - INTERVAL 25 DAY),
(2, 'return',      'LN-000009: "Computer Networking: A Top-Down Approach" returned 5 day(s) late, fine 10.00 EGP', NOW() - INTERVAL 12 DAY),
(2, 'issue',       'LN-000002: "Deep Learning" handed to Ahmed Hassan',                      NOW() - INTERVAL 12 DAY),
(2, 'issue',       'LN-000007: "Palace Walk" handed to Omar Khaled',                         NOW() - INTERVAL 12 DAY),
(6, 'reservation', 'RS-000002: joined the waiting list for "Deep Learning"',                 NOW() - INTERVAL 6 DAY),
(7, 'reservation', 'RS-000003: joined the waiting list for "Deep Learning"',                 NOW() - INTERVAL 3 DAY),
(6, 'reservation', 'RS-000004: joined the waiting list for "Palace Walk"',                   NOW() - INTERVAL 2 DAY),
(4, 'borrow',      'LN-000005: booked "Artificial Intelligence: A Modern Approach" for pickup', NOW());

-- Keep the AUTO_INCREMENT counters after the sample rows
ALTER TABLE users        AUTO_INCREMENT = 8;
ALTER TABLE categories   AUTO_INCREMENT = 7;
ALTER TABLE books        AUTO_INCREMENT = 10;
ALTER TABLE book_copies  AUTO_INCREMENT = 11;
ALTER TABLE loans        AUTO_INCREMENT = 11;
ALTER TABLE reservations AUTO_INCREMENT = 6;
ALTER TABLE fines        AUTO_INCREMENT = 6;
ALTER TABLE messages     AUTO_INCREMENT = 6;
