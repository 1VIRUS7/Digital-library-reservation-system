<?php
/**
 * tests/singleton_demo.php - shows that the Database class is a Singleton:
 * every part of the site that asks for the database gets the SAME object,
 * so one request opens only one connection to MySQL.
 *
 * Run from the project folder (MySQL must be running):
 *     php tests/singleton_demo.php
 * (On XAMPP Windows:  C:\\xampp\\php\\php.exe tests\\singleton_demo.php)
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this file from the command line.');
}
require_once __DIR__ . '/../includes/init.php';

$first  = Database::getInstance();
$second = Database::getInstance();
$book   = new Book();          // every model gets the connection in Model::__construct()
$user   = new User();

$fromModel = (new ReflectionProperty('Model', 'db'));
$fromModel->setAccessible(true);

echo "Database::getInstance() called twice\n";
echo '  object id of the 1st call: #' . spl_object_id($first) . "\n";
echo '  object id of the 2nd call: #' . spl_object_id($second) . "\n";
echo '  same object?               ' . ($first === $second ? 'YES' : 'NO') . "\n\n";
echo "Models (Book, User) use the same object too\n";
echo '  Book  -> #' . spl_object_id($fromModel->getValue($book)) . "\n";
echo '  User  -> #' . spl_object_id($fromModel->getValue($user)) . "\n\n";
echo 'MySQL connection id seen by both calls: '
    . $first->value('SELECT CONNECTION_ID()') . ' and ' . $second->value('SELECT CONNECTION_ID()') . "\n\n";

try {
    $copy = clone $first;
    echo "clone worked (this should not happen)\n";
} catch (Error $e) {
    echo 'clone $db  ->  refused: ' . $e->getMessage() . "\n";
}
try {
    $other = new Database();
    echo "new Database() worked (this should not happen)\n";
} catch (Error $e) {
    echo 'new Database()  ->  refused: ' . $e->getMessage() . "\n";
}
