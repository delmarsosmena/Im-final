<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'cherith_express';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die("<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><title>Database Connection Error</title><script src='https://cdn.tailwindcss.com'></script></head><body class='bg-slate-950 text-white flex items-center justify-center min-h-screen p-6'><div class='max-w-md w-full bg-slate-900 border border-rose-500/30 rounded-2xl p-6 shadow-2xl'><h2 class='text-lg font-bold text-rose-400 mb-2'>Database Connection Unavailable</h2><p class='text-xs text-slate-300 leading-relaxed'>Unable to reach MySQL (<code class='text-sky-300'>" . htmlspecialchars($db) . "</code> on <code class='text-sky-300'>" . htmlspecialchars($host) . "</code>). Please check your database service and credentials in <code class='text-sky-300'>config/db.php</code>.</p></div></body></html>");
}
