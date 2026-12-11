<?php
/**
 * tests/unit_tests.php - small unit tests for the rules that do not need
 * the database: the delay / fine calculation (LoanPolicy), the Validator and
 * the shape of the Database Singleton.
 *
 * Run from the project folder:   php tests/unit_tests.php
 * (On XAMPP Windows:  C:\xampp\php\php.exe tests\unit_tests.php)
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/models/LoanPolicy.php';
require_once __DIR__ . '/../includes/core/Validator.php';
require_once __DIR__ . '/../includes/core/Database.php';
date_default_timezone_set(APP_TIMEZONE);

$passed = 0;
$failed = 0;
function check(string $name, $expected, $actual): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
        echo "  PASS  $name\n";
    } else {
        $failed++;
        echo "  FAIL  $name - expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
    }
}
$day = function (int $offset): string {
    return (new DateTimeImmutable('today'))->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('Y-m-d');
};

echo "LoanPolicy (delay and fine)\n";
check('days between two dates', 10, LoanPolicy::daysBetween('2026-01-01', '2026-01-11'));
check('days between is signed', -3, LoanPolicy::daysBetween('2026-01-11', '2026-01-08'));
check('not late before the due date', 0, LoanPolicy::daysLate($day(5)));
check('not late on the due date', 0, LoanPolicy::daysLate($day(0)));
check('6 days late', 6, LoanPolicy::daysLate($day(-6)));
check('late counted to the return date', 4, LoanPolicy::daysLate('2026-03-01', '2026-03-05 14:30:00'));
check('returned early = 0 days late', 0, LoanPolicy::daysLate('2026-03-10', '2026-03-05'));
check('fine = days x ' . FINE_PER_DAY, round(6 * FINE_PER_DAY, 2), LoanPolicy::fineFor(6));
check('no fine for 0 days', 0.0, LoanPolicy::fineFor(0));
check('state on time (> ' . DUE_SOON_DAYS . ' days left)', LoanPolicy::ON_TIME, LoanPolicy::dueState($day(DUE_SOON_DAYS + 1)));
check('state close (' . DUE_SOON_DAYS . ' days left)', LoanPolicy::CLOSE, LoanPolicy::dueState($day(DUE_SOON_DAYS)));
check('state close (due today)', LoanPolicy::CLOSE, LoanPolicy::dueState($day(0)));
check('state late (yesterday)', LoanPolicy::LATE, LoanPolicy::dueState($day(-1)));
check('describe() gives the fine so far', LoanPolicy::fineFor(3), LoanPolicy::describe($day(-3))['fine']);
check('due date for 14 days', $day(14), LoanPolicy::dueDateFor(14));
check('renewal adds days to the old due date', '2026-02-08', LoanPolicy::dueDateFor(7, '2026-02-01'));
check('valid loan period', true, LoanPolicy::isValidPeriod(14));
check('invalid loan period', false, LoanPolicy::isValidPeriod(30));

echo "\nValidator\n";
$v = new Validator(['email' => 'not-an-email', 'name' => '', 'isbn' => '9780132350884', 'bad_isbn' => '9780132350885']);
$v->required('name', 'Name')->email('email')->isbn('isbn')->isbn('bad_isbn');
check('required field is reported', true, isset($v->errors()['name']));
check('invalid email is reported', true, isset($v->errors()['email']));
check('valid ISBN-13 passes', false, isset($v->errors()['isbn']));
check('wrong ISBN check digit fails', true, isset($v->errors()['bad_isbn']));
check('ISBN-10 with X', true, Validator::isValidIsbn('080442957X'));
$v = new Validator(['p' => 'abcdefgh', 'q' => 'abc12345', 'c' => 'abc12346']);
$v->password('p')->password('q')->matches('c', 'q', 'Confirmation');
check('password without a number fails', true, isset($v->errors()['p']));
check('good password passes', false, isset($v->errors()['q']));
check('confirmation must match', true, isset($v->errors()['c']));
$v = new Validator(['n' => '25', 'm' => 'x']);
$v->integer('n', 'N', 1, 20)->integer('m', 'M');
check('number above the maximum fails', true, isset($v->errors()['n']));
check('text is not a number', true, isset($v->errors()['m']));

echo "\nDatabase (Singleton pattern)\n";
$class = new ReflectionClass('Database');
check('the constructor is private (no "new Database()")', true, $class->getConstructor()->isPrivate());
check('__clone is private (no copies)', true, $class->getMethod('__clone')->isPrivate());
check('getInstance() is public and static', true, $class->getMethod('getInstance')->isStatic() && $class->getMethod('getInstance')->isPublic());
check('the one object is kept in a private static property', true, $class->getProperty('instance')->isStatic() && $class->getProperty('instance')->isPrivate());
try {
    $made = new Database();
} catch (Error $e) {
    $made = null;
}
check('"new Database()" from outside is refused', null, $made);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
