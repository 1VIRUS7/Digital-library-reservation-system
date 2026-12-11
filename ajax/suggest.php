<?php
/**
 * ajax/suggest.php?q= - returns matching titles as JSON for the
 * live search box (assets/js/main.js fills a <datalist> with them).
 */
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$q = mb_substr(query('q'), 0, 60);
if (mb_strlen($q) < 2) {
    echo json_encode([]);
    exit;
}
$rows = (new Book())->suggestions($q, 8);
echo json_encode(array_map(function ($row) {
    return ['id' => (int) $row['id'], 'title' => $row['title'], 'author' => $row['author']];
}, $rows));
