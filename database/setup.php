<?php

require_once __DIR__ . '/../config/config.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Setup database hanya boleh dijalankan melalui CLI.\n");
}

if (!in_array('--force', $argv ?? [], true)) {
    exit("Perintah ini akan menghapus dan membuat ulang database. Jalankan: php database/setup.php --force\n");
}

try {
    // 1. Connect without database to create it if not exists
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Recreating database " . DB_NAME . "...\n";
    $pdo->exec("DROP DATABASE IF EXISTS `" . DB_NAME . "`");
    $pdo->exec("CREATE DATABASE `" . DB_NAME . "`");
    $pdo->exec("USE `" . DB_NAME . "`");

    // 2. Load and execute schema.sql
    echo "Importing schema.sql...\n";
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    
    // Split schema into individual queries for better error reporting
    $queries = explode(';', $schema);
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            try {
                $pdo->exec($query);
            } catch (PDOException $e) {
                echo "Error executing query: " . $query . "\n";
                throw $e;
            }
        }
    }

    // 3. Load and execute seed.sql
    echo "Importing seed.sql...\n";
    $seed = file_get_contents(__DIR__ . '/seed.sql');
    $queries = explode(';', $seed);
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
             $pdo->exec($query);
        }
    }

    echo "Database setup completed successfully!\n";

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage() . "\n");
} catch (Exception $e) {
    die("Error: " . $e->getMessage() . "\n");
}
