<?php
/**
 * db.local.example.php - database settings for a web host (for example
 * InfinityFree), where you cannot set environment variables.
 *
 * 1. Copy this file to includes/db.local.php (same folder).
 * 2. Fill in the values your host shows on its "MySQL Databases" page.
 * 3. Upload db.local.php with the other files.
 *
 * includes/db.php reads db.local.php first when it exists. db.local.php is
 * listed in .gitignore, so your password is never pushed to GitHub.
 * On XAMPP, Codespaces and Render you do not need this file.
 */
define('DB_HOST', 'sql000.infinityfree.com');   // "MySQL Hostname"
define('DB_PORT', '3306');
define('DB_NAME', 'if0_00000000_library');      // "MySQL DB Name"
define('DB_USER', 'if0_00000000');              // "MySQL Username"
define('DB_PASS', 'your-vpanel-password');      // "MySQL Password"
