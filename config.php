<?php
$DB_HOST = 'sql107.infinityfree.com';
$DB_USER = 'if0_42181744';
$DB_PASS = 'i5uopnTrzG';
$DB_NAME = 'if0_42181744_fp_pweb';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}
