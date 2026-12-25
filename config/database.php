git remote -v<?php

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$mongoUri = $_ENV['MONGODB_URI'] ?? 'mongodb://127.0.0.1:27017';
$dbName = $_ENV['MONGODB_DB'] ?? 'mbg_db';

try {
    $mongoClient = new MongoDB\Client($mongoUri);
    $db = $mongoClient->selectDatabase($dbName);
} catch (Exception $e) {
    die("Koneksi MongoDB gagal: " . $e->getMessage());
}
