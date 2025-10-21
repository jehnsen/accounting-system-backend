<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '');
    echo "MySQL is running\n";

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS accounting_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database 'accounting_system' created/verified\n";
    exit(0);
} catch (PDOException $e) {
    echo "MySQL Error: " . $e->getMessage() . "\n";
    exit(1);
}
