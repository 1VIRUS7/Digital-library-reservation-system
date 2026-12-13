<?php
/**
 * End-to-end HTTP tests: plays the guest, reader, librarian and admin against
 * a running copy of the site (58 cases, the source of the test table in the
 * phase 2 report). T47-T53 test the Ajax answers (JSON), T54-T58 the
 * featured series (home page front row) and the dark theme.
 *
 * WARNING: the tests change the data. Import sql/database.sql BEFORE running
 * them, and import it again AFTER, to get the clean sample data back.
 *
 * Usage (needs the PHP curl extension, enabled in XAMPP):
 *     php tests/http_tests.php http://localhost/library-system
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this file from the command line.');
}
require dirname(__DIR__) . '/includes/db.php';     // settings + connection check
$base = rtrim($argv[1] ?? 'http://localhost/library-system', '/');
$tmp = sys_get_temp_dir();
$results = [];

class Client
{
    public string $jar;
    public string $last = '';
    public int $code = 0;
    public string $location = '';
    public array $headers = [];          // e.g. ['X-Requested-With: XMLHttpRequest'] to act like ajax.js
    public function __construct(public string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'jar'); }
    public function req(string $method, string $path, array $data = [], bool $follow = true, array $files = []): string
    {
        $ch = curl_init($this->base . '/' . ltrim($path, '/'));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_FOLLOWLOCATION => $follow, CURLOPT_HEADER => false, CURLOPT_HTTPHEADER => $this->headers,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($files) {
                foreach ($files as $k => $f) { $data[$k] = $f; }
                curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            } else {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            }
        }
        $this->last = (string) curl_exec($ch);
        $this->code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $this->location = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        return $this->last;
    }
    public function get(string $path, bool $follow = true): string { return $this->req('GET', $path, [], $follow); }
    public function token(string $path): string
    {
        $html = $this->get($path);
        preg_match('/name="_token" value="([a-f0-9]+)"/', $html, $m);
        return $m[1] ?? '';
    }
    public function post(string $path, array $data, ?string $tokenFrom = null, array $files = []): string
    {
        $data['_token'] = $this->token($tokenFrom ?? $path);
        return $this->req('POST', $path, $data, true, $files);
    }
    public function login(string $email, string $password): string
    {
        return $this->post('login.php', ['email' => $email, 'password' => $password]);
    }
}

function tc(string $id, string $name, bool $ok, string $note = ''): void
{
    global $results;
    $results[] = [$id, $name, $ok, $note];
    echo ($ok ? 'PASS' : 'FAIL') . "  $id  $name" . ($note ? "  [$note]" : '') . "\n";
}
function has(string $html, string $needle): bool { return stripos($html, $needle) !== false; }
function db(string $sql): array
{
    static $pdo = null;
    $pdo ??= new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    return $pdo->query($sql)->fetchAll();
}
function flash(string $html): string
{
    if (preg_match_all('/<div class="alert alert-(\w+)[^"]*" role="alert">\s*(.*?)\s*(<button|<\/div>)/s', $html, $m)) {
        return trim(strip_tags(implode(' | ', $m[2])));
    }
    return '';
}

// ---------------------------------------------------------------- guest
$g = new Client($base);
$h = $g->get('my.php');
tc('T01', 'Guest opening My loans is sent to the login page', has($g->location, 'login.php') && has($h, 'Please log in first'));
$h = $g->get('list.php?q=' . urlencode('introduction to algorithms'));
tc('T02', 'Catalogue search by keyword finds the book', has($h, 'Introduction to Algorithms') && has($h, 'Showing 1-1 of 1'));
$h = $g->get('list.php?availability=on_loan');
$rowsOnly = substr($h, (int) strpos($h, '<tbody>'));
tc('T03', 'Filter "On loan" shows only books with no free copy', has($rowsOnly, 'Deep Learning') && has($rowsOnly, 'Palace Walk') && !has($rowsOnly, 'Clean Code') && has($h, 'Showing 1-4 of 4'));
$h = $g->get('list.php?category=6&sort=title');
$rowsOnly = substr($h, (int) strpos($h, '<tbody>'));
$lit = db('SELECT COUNT(*) c, MIN(title) first FROM books WHERE category_id = 6')[0];   // works with the small and the large SQL file
tc('T04', 'Category filter shows only that category', has($rowsOnly, htmlspecialchars($lit['first'], ENT_QUOTES)) && !has($rowsOnly, 'Clean Code')
    && preg_match('/Showing 1-\d+ of (\d+)/', $h, $m) && (int) $m[1] === (int) $lit['c'], $lit['c'] . ' literature books');
$h = $g->get('details.php?id=999999');
tc('T05', 'Unknown book id gives a 404 page', $g->code === 404 && has($h, 'Page not found'));
$j = json_decode($g->get('ajax/suggest.php?q=dee'), true);
tc('T06', 'AJAX suggestions return JSON titles', is_array($j) && ($j[0]['title'] ?? '') === 'Deep Learning');
$h = $g->req('POST', 'contact.php', ['name' => 'X', 'email' => 'x@y.z', 'subject' => 'Hi', 'body' => 'Hello there, test']);
tc('T07', 'POST without CSRF token is refused (403 "Session expired")', $g->code === 403 && has($h, 'Session expired'));

// ---------------------------------------------------------------- register
$n = new Client($base);
$h = $n->post('register.php', ['name' => 'Test Reader', 'email' => 'wrong-email', 'password' => 'abc12345', 'password_confirm' => 'abc99999', 'terms' => '1']);
tc('T08', 'Register with a bad email and different passwords shows errors', has($h, 'valid email address') && has($h, 'does not match'));
$h = $n->post('register.php', ['name' => 'Test Reader', 'email' => 'student@library.test', 'password' => 'abc12345', 'password_confirm' => 'abc12345', 'terms' => '1']);
tc('T09', 'Register with an email that exists is refused', has($h, 'already exists'));
$h = $n->post('register.php', ['name' => 'Test Reader', 'email' => 'test.reader@library.test', 'student_no' => '221000199', 'password' => 'abc12345', 'password_confirm' => 'abc12345', 'terms' => '1']);
$row = db("SELECT password FROM users WHERE email='test.reader@library.test'");
tc('T10', 'Register a new reader: account created, password hashed, logged in', $row && str_starts_with($row[0]['password'], '$2y$') && has($h, 'Your account is ready'));

// ---------------------------------------------------------------- login
$s = new Client($base);
$h = $s->login('student@library.test', 'wrong-pass1');
tc('T11', 'Login with a wrong password shows an error', has($h, 'The email or the password is wrong'));
$h = $s->login('student@library.test', 'Student@123');
tc('T12', 'Login as reader goes to My loans with colours', has($s->location, 'my.php') && has($h, 'loan-on_time') && has($h, 'loan-close'));

// reader: borrow
$h = $s->post('borrow.php?id=2', ['action' => 'borrow', 'loan_days' => '30']);
tc('T13', 'Borrow with a loan period that is not allowed is refused', has($h, 'valid loan period'));
$h = $s->post('borrow.php?id=2', ['action' => 'borrow', 'loan_days' => '14']);
$loan = db("SELECT l.*, bc.status AS copy_status FROM loans l JOIN book_copies bc ON bc.id=l.copy_id ORDER BY l.id DESC LIMIT 1")[0];
$expectedDue = (new DateTimeImmutable('today'))->modify('+14 days')->format('Y-m-d');
tc('T14', 'Borrow an available book: confirmation with code and return date, copy held', has($s->location, 'confirmation.php') && has($h, $loan['code']) && $loan['status'] === 'pending' && $loan['due_date'] === $expectedDue && $loan['copy_status'] === 'reserved', $loan['code'] . ' due ' . $loan['due_date']);
$h = $s->get('borrow.php?id=6');
tc('T15', 'Limit of 3 books at a time blocks a 4th booking', has($h, 'The limit is 3'));
$h = $s->post('my.php?tab=loans', ['action' => 'renew', 'loan_id' => '1']);
$due1 = db('SELECT due_date, renew_count FROM loans WHERE id=1')[0];
tc('T16', 'Renew an on-time loan adds 7 days (once)', $due1['renew_count'] == 1 && has($h, 'Renewed'), 'new due ' . $due1['due_date']);
$h = $s->post('my.php?tab=loans', ['action' => 'renew', 'loan_id' => '1']);
tc('T17', 'A second renewal is refused', has($h, 'already renewed'));
$h = $s->post('my.php?tab=loans', ['action' => 'renew', 'loan_id' => '2']);
tc('T18', 'Renewal is refused when readers are waiting for the book', has($h, 'Other readers are waiting'));
$h = $s->post('my.php?tab=loans', ['action' => 'cancel_loan', 'loan_id' => $loan['id']]);
$c = db('SELECT l.status, bc.status AS copy_status FROM loans l JOIN book_copies bc ON bc.id=l.copy_id WHERE l.id=' . (int) $loan['id'])[0];
tc('T19', 'Reader cancels a booking: copy goes back to the shelf', $c['status'] === 'cancelled' && $c['copy_status'] === 'available');
$h = $s->post('my.php?tab=loans', ['action' => 'cancel_loan', 'loan_id' => '5']);
tc('T20', 'A reader cannot cancel somebody else\'s booking', has($h, 'Booking not found') && db('SELECT status FROM loans WHERE id=5')[0]['status'] === 'pending');
$s->get('admin/index.php');
tc('T21', 'Reader opening the admin panel gets 403', $s->code === 403);

// overdue reader blocked
$sara = new Client($base);
$sara->login('sara@library.test', 'Student@123');
$h = $sara->get('borrow.php?id=7');
tc('T22', 'Reader with a late book cannot borrow', has($h, 'You have a late book'));

// reserve
$t = $n; // the newly registered reader
$h = $t->post('borrow.php?id=5', ['action' => 'reserve']);
$res = db("SELECT * FROM reservations ORDER BY id DESC LIMIT 1")[0];
tc('T23', 'Reserve a book with no free copy: joins the queue as #3', has($h, 'Waiting list') && has($h, '#3') && $res['status'] === 'waiting', $res['code']);
$h = $t->post('borrow.php?id=5', ['action' => 'reserve']);
tc('T24', 'Reserving the same book twice is refused', has($h, 'already on the waiting list'));

// double booking: two readers race for the only free copy of book 8
$o = new Client($base); $o->login('omar@library.test', 'Student@123');
$m = new Client($base); $m->login('mona@library.test', 'Student@123');
$tokO = $o->token('borrow.php?id=8'); $tokM = $m->token('borrow.php?id=8');
$mh = curl_multi_init(); $handles = [];
foreach ([[$o, $tokO], [$m, $tokM]] as [$cl, $tok]) {
    $ch = curl_init($base . '/borrow.php?id=8');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cl->jar, CURLOPT_COOKIEJAR => $cl->jar, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['_token' => $tok, 'action' => 'borrow', 'loan_days' => '7'])]);
    curl_multi_add_handle($mh, $ch); $handles[] = $ch;
}
do { curl_multi_exec($mh, $running); curl_multi_select($mh); } while ($running);
$cnt = db("SELECT COUNT(*) c FROM loans l JOIN book_copies bc ON bc.id=l.copy_id WHERE bc.book_id=8 AND l.status='pending'")[0]['c'];
tc('T25', 'Two readers booking the last copy at the same moment: only one gets it', (int) $cnt === 1, "pending loans for the book: $cnt");

// ---------------------------------------------------------------- librarian
$l = new Client($base);
$h = $l->login('librarian@library.test', 'Librarian@123');
tc('T26', 'Librarian login opens the dashboard', has($l->location, 'admin/index.php') && has($h, 'Late books'));
$h = $l->post('admin/manage_loans.php', ['action' => 'issue', 'loan_id' => '5']);
$l5 = db('SELECT l.*, bc.status cs FROM loans l JOIN book_copies bc ON bc.id=l.copy_id WHERE l.id=5')[0];
tc('T27', 'Hand over a booking: loan active, copy on loan, return date from today', $l5['status'] === 'active' && $l5['cs'] === 'on_loan' && $l5['due_date'] === $expectedDue);
$h = $l->post('admin/manage_loans.php', ['action' => 'return', 'loan_id' => '4']);
$f = db('SELECT * FROM fines WHERE loan_id=4');
tc('T28', 'Return a book 6 days late: fine of 12.00 EGP recorded', $f && (int) $f[0]['days_late'] === 6 && $f[0]['amount'] === '12.00' && has($h, '6 day(s) late'), flash($h));
$h = $l->post('admin/manage_loans.php', ['action' => 'return', 'loan_id' => '2']);
$r2 = db('SELECT r.status, l.status ls, l.user_id, bc.status cs FROM reservations r JOIN loans l ON l.id=r.loan_id JOIN book_copies bc ON bc.id=l.copy_id WHERE r.id=2');
tc('T29', 'Returned copy goes to the first reader on the waiting list', $r2 && $r2[0]['status'] === 'fulfilled' && $r2[0]['ls'] === 'pending' && (int) $r2[0]['user_id'] === 6 && $r2[0]['cs'] === 'reserved', flash($h));
$l->get('admin/manage_users.php');
tc('T30', 'Librarian cannot open user management (admin only)', $l->code === 403);
$h = $l->post('admin/manage_loans.php', ['action' => 'desk', 'user_id' => '5', 'book_id' => '6', 'loan_days' => '7']);
$d = db("SELECT l.status FROM loans l JOIN book_copies bc ON bc.id=l.copy_id WHERE l.user_id=5 AND bc.book_id=6 ORDER BY l.id DESC LIMIT 1");
tc('T31', 'New loan at the desk is created as active', $d && $d[0]['status'] === 'active', flash($h));
$h = $l->post('admin/manage_fines.php', ['action' => 'paid', 'fine_id' => '2']);
tc('T32', 'Mark a fine as paid', db('SELECT status FROM fines WHERE id=2')[0]['status'] === 'paid');

// expire pickups
db("UPDATE loans SET pickup_deadline = CURDATE() - INTERVAL 1 DAY WHERE id = (SELECT id FROM (SELECT id FROM loans WHERE status='pending' AND user_id=6 ORDER BY id DESC LIMIT 1) x)");
$l->get('index.php');
$exp = db("SELECT l.status, l.notes, bc.status cs FROM loans l JOIN book_copies bc ON bc.id=l.copy_id WHERE l.user_id=6 ORDER BY l.id DESC LIMIT 1")[0];
tc('T33', 'Booking not picked up in time is cancelled automatically and the copy goes to the next reader', $exp['status'] === 'cancelled' && $exp['cs'] === 'reserved', $exp['notes']);

// ---------------------------------------------------------------- admin
$a = new Client($base);
$a->login('admin@library.test', 'Admin@123');
$h = $a->post('admin/manage_books.php?action=add', ['action' => 'save', 'title' => 'Test Book', 'author' => 'Someone', 'isbn' => '1234567890123', 'category_id' => '1', 'copies' => '2'], 'admin/manage_books.php?action=add');
tc('T34', 'Add a book with a wrong ISBN shows the error', has($h, 'ISBN is not valid'));
file_put_contents($tmp . '/not-image.png', '<?php echo "hack"; ?>');
$h = $a->post('admin/manage_books.php?action=add', ['action' => 'save', 'title' => 'Test Book', 'author' => 'Someone', 'isbn' => '9780596007126', 'category_id' => '1', 'copies' => '2'], 'admin/manage_books.php?action=add', ['cover' => new CURLFile($tmp . '/not-image.png', 'image/png', 'evil.png')]);
tc('T35', 'Upload a fake image as a cover is refused', has($h, 'must be a JPG, PNG, WEBP or GIF'));
$img = COVER_DIR . 'book-3.png';
$h = $a->post('admin/manage_books.php?action=add', ['action' => 'save', 'title' => 'Head First Design Patterns', 'author' => 'Eric Freeman, Elisabeth Robson', 'isbn' => '9780596007126', 'category_id' => '1', 'copies' => '2', 'publish_year' => '2004', 'pages' => '694'], 'admin/manage_books.php?action=add', ['cover' => new CURLFile($img, 'image/png', 'cover.png')]);
$b = db("SELECT b.*, (SELECT COUNT(*) FROM book_copies WHERE book_id=b.id) copies FROM books b WHERE isbn='9780596007126'");
tc('T36', 'Add a book with a cover and 2 copies', $b && (int) $b[0]['copies'] === 2 && $b[0]['cover'] && is_file(COVER_DIR . $b[0]['cover']), flash($h));
$h = $a->post('admin/manage_books.php', ['action' => 'delete', 'id' => '1']);
tc('T37', 'A book with loan history cannot be deleted', has($h, 'has loan history') && db('SELECT COUNT(*) c FROM books WHERE id=1')[0]['c'] == 1);
$h = $a->post('admin/manage_books.php', ['action' => 'delete', 'id' => (string) $b[0]['id']]);
clearstatcache();
tc('T38', 'A new book with no loans can be deleted (with its copies and cover)', db('SELECT COUNT(*) c FROM books WHERE isbn="9780596007126"')[0]['c'] == 0 && !is_file(COVER_DIR . $b[0]['cover']));
$h = $a->post('admin/manage_categories.php', ['action' => 'delete', 'id' => '1']);
tc('T39', 'A category with books cannot be deleted', has($h, 'still has books'));
$h = $a->post('admin/manage_users.php?form=1', ['action' => 'save', 'id' => '0', 'name' => 'New Librarian', 'email' => 'lib2@library.test', 'password' => 'Lib2pass99', 'role' => 'librarian', 'status' => 'active'], 'admin/manage_users.php?form=1');
tc('T40', 'Admin creates a librarian account', db("SELECT role FROM users WHERE email='lib2@library.test'")[0]['role'] ?? '' === 'librarian');
$h = $a->post('admin/manage_users.php?edit=7', ['action' => 'save', 'id' => '7', 'name' => 'Youssef Ali', 'email' => 'youssef@library.test', 'role' => 'reader', 'status' => 'blocked'], 'admin/manage_users.php?edit=7');
$y = new Client($base);
$h = $y->login('youssef@library.test', 'Student@123');
tc('T41', 'A blocked user cannot log in', has($h, 'Your account is blocked'));
$h = $a->get('admin/reports.php');
tc('T42', 'Reports page shows most borrowed books and late returns', has($h, 'Most borrowed books') && has($h, 'Late returns in the period'));
$csv = $a->get('admin/reports.php?export=csv');
tc('T43', 'Reports CSV export', str_starts_with($csv, '"Library report"') && has($csv, 'Most borrowed books'));

// contact
$h = $g->post('contact.php', ['name' => 'Al', 'email' => 'bad', 'subject' => '', 'body' => 'short']);
tc('T44', 'Contact form with bad input shows 4 errors', has($h, 'fix the 4 errors'));
$h = $g->post('contact.php', ['name' => 'Visitor Test', 'email' => 'visitor@example.com', 'subject' => 'Question', 'body' => 'Is the library open on Friday?']);
tc('T45', 'Contact form saves the message for the librarian', has($h, 'Thank you') && db("SELECT COUNT(*) c FROM messages WHERE email='visitor@example.com'")[0]['c'] == 1);

// ---------------------------------------------------------------- Ajax (assets/js/ajax.js -> ajax/*.php)
$xhr = ['X-Requested-With: XMLHttpRequest'];
$j = json_decode($g->get('ajax/catalogue.php?q=' . urlencode('introduction to algorithms')), true);
tc('T47', 'AJAX live catalogue: JSON with only the results table (no layout)', ($j['ok'] ?? false) && $j['total'] === 1
    && has($j['html'], 'Introduction to Algorithms') && !has($j['html'], 'navbar'));
$taken = json_decode($g->get('ajax/check_email.php?email=student@library.test'), true);
$free  = json_decode($g->get('ajax/check_email.php?email=nobody.yet@library.test'), true);
tc('T48', 'AJAX email check: a used email is reported, a new one is free', ($taken['available'] ?? true) === false && ($free['available'] ?? false) === true);
$o = new Client($base);
$o->login('omar@library.test', 'Student@123');
$o->headers = $xhr;
$omarLoan = db("SELECT l.id FROM loans l JOIN users u ON u.id = l.user_id WHERE u.email = 'omar@library.test' AND l.status = 'active' AND l.renew_count = 0 ORDER BY l.id DESC LIMIT 1")[0]['id'] ?? 0;   // the desk loan from T31 (nobody waits for that book)
$j = json_decode($o->post('ajax/renew.php', ['loan_id' => (string) $omarLoan], 'my.php'), true);
tc('T49', 'AJAX renew: the loan is renewed and the new date comes back as JSON', ($j['ok'] ?? false) && isset($j['due_date'])
    && db("SELECT renew_count FROM loans WHERE id = " . (int) $omarLoan)[0]['renew_count'] == 1, $j['message'] ?? '');
$j = json_decode($s->post('ajax/renew.php', ['loan_id' => '1'], 'my.php'), true);
tc('T50', 'AJAX renew of a loan renewed before: refused with a JSON error (422)', $s->code === 422 && ($j['ok'] ?? true) === false && has($j['message'] ?? '', 'already renewed'));
$x = new Client($base);
$x->headers = $xhr;
$j = json_decode($x->req('POST', 'ajax/renew.php', ['loan_id' => '1']), true);
tc('T51', 'AJAX request without login: 401 with a JSON message, not a page', $x->code === 401 && ($j['ok'] ?? true) === false);
$msgId = db('SELECT id FROM messages WHERE is_read = 0 ORDER BY id LIMIT 1')[0]['id'] ?? 0;
$j = json_decode($l->post('ajax/message_read.php', ['id' => (string) $msgId, 'action' => 'read'], 'admin/messages.php'), true);
$unread = db('SELECT COUNT(*) c FROM messages WHERE is_read = 0')[0]['c'];
tc('T52', 'AJAX mark message as read: saved, and the new unread count is returned', ($j['is_read'] ?? false) === true
    && (int) ($j['counts']['unread'] ?? -1) === (int) $unread && db('SELECT is_read FROM messages WHERE id = ' . (int) $msgId)[0]['is_read'] == 1);
$j = json_decode($l->get('ajax/panel_counts.php'), true);
$s->get('ajax/panel_counts.php');
tc('T53', 'AJAX panel badges: the librarian gets the counts, a reader is refused (403)', ($j['ok'] ?? false) && isset($j['counts']['pending']) && $s->code === 403);

// ---------------------------------------------------------------- featured series + dark theme
// (needs the big sample data, sql/database.sql: books 1010-1023 + 10, 16, 19)
$h = $g->get('index.php');
$pos = [];
foreach (['a-song-of-ice-and-fire', 'harry-potter', 'the-hobbit', 'dune', 'silo'] as $series) {
    $pos[] = strpos($h, 'data-series="' . $series . '" aria-pressed');
}
$sorted = $pos;
sort($sorted);
tc('T54', 'Home page front row shows the 5 featured series in order (Ice and Fire, Harry Potter, The Hobbit, Dune, Silo)',
    has($h, 'Featured series') && !in_array(false, $pos, true) && $pos === $sorted && substr_count($h, 'class="shelf-item"') === 17);
tc('T55', 'Dark is the main theme: every page starts with data-theme="dark" and has the light / dark button',
    has($h, '<html lang="en" data-theme="dark">') && has($h, 'js-theme-toggle') && has($a->get('admin/index.php'), '<html lang="en" data-theme="dark">'));
$h = $g->get('list.php?q=silo');
tc('T56', 'Catalogue search by series name ("silo") finds Wool, Shift and Dust', has($h, 'Showing 1-3 of 3') && has($h, '>Wool<') && has($h, '>Shift<') && has($h, '>Dust<'));
$h = $g->get('details.php?id=1012');
tc('T57', 'Book page of a series book: "Book 3 of 5" and the whole series in reading order',
    has($h, 'Book 3 of 5') && has($h, 'In this series: A Song of Ice and Fire') && substr_count($h, 'class="shelf-item') === 5);
$book2 = db('SELECT * FROM books WHERE id = 2')[0];
$form = ['action' => 'save', 'title' => $book2['title'], 'author' => $book2['author'], 'isbn' => $book2['isbn'], 'category_id' => $book2['category_id'],
    'publisher' => (string) $book2['publisher'], 'publish_year' => (string) $book2['publish_year'], 'pages' => (string) $book2['pages'],
    'language' => $book2['language'], 'shelf_location' => (string) $book2['shelf_location'], 'description' => (string) $book2['description']];
$h = $a->post('admin/manage_books.php?action=edit&id=2', $form + ['series' => 'Test series', 'series_no' => '0', 'featured_rank' => '1'], 'admin/manage_books.php?action=edit&id=2');
$bad = has($h, 'Number in the series must be 1 or more');
$a->post('admin/manage_books.php?action=edit&id=2', $form + ['series' => 'Classic CS', 'series_no' => '1', 'featured_rank' => '18'], 'admin/manage_books.php?action=edit&id=2');
$row = db('SELECT series, series_no, featured_rank FROM books WHERE id = 2')[0];
$home = $g->get('index.php');
tc('T58', 'Librarian puts a book in the front row (series + position); a wrong number is refused',
    $bad && $row['series'] === 'Classic CS' && (int) $row['featured_rank'] === 18 && has($home, 'data-series="classic-cs"'));
$a->post('admin/manage_books.php?action=edit&id=2', $form + ['series' => '', 'series_no' => '', 'featured_rank' => ''], 'admin/manage_books.php?action=edit&id=2');

// logout
$h = $s->post('logout.php', [], 'index.php');
$s->get('my.php');
tc('T46', 'Logout ends the session', has($s->location, 'login.php'));

$ok = count(array_filter($results, fn($r) => $r[2]));
echo "\n$ok / " . count($results) . " passed\n";
file_put_contents($tmp . '/functional_results.json', json_encode($results, JSON_PRETTY_PRINT));
exit($ok === count($results) ? 0 : 1);
