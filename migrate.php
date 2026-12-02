<?php

require __DIR__ . '/config/config.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Migrasi hanya boleh dijalankan melalui CLI.\n");
}

function columnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*)
                           FROM information_schema.COLUMNS
                           WHERE TABLE_SCHEMA = :database_name
                             AND TABLE_NAME = :table_name
                             AND COLUMN_NAME = :column_name");
    $stmt->execute([
        ':database_name' => DB_NAME,
        ':table_name' => $table,
        ':column_name' => $column,
    ]);
    return (int)$stmt->fetchColumn() > 0;
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if (!columnExists($pdo, 'product_option_values', 'is_available')) {
        $pdo->exec("ALTER TABLE product_option_values ADD COLUMN is_available BOOLEAN DEFAULT TRUE AFTER additional_price");
        echo "Added product_option_values.is_available\n";
    }

    if (!columnExists($pdo, 'orders', 'customer_token')) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN customer_token VARCHAR(64) NULL UNIQUE AFTER idempotency_key");
        echo "Added orders.customer_token\n";
    }

    $placeholderHash = '$2y$10$Y1wH/R1/n1m2J9A/D8G3Xev8Uv5/3O1P4cQ3b/H6x8P9M7/K5O6.T';
    $defaultPasswords = [
        'admin' => 'admin12345',
        'kasir' => 'kasir12345',
        'dapur' => 'dapur12345',
    ];
    $stmt = $pdo->prepare("UPDATE users
                           SET password_hash = :new_hash
                           WHERE username = :username AND password_hash = :placeholder_hash");
    foreach ($defaultPasswords as $username => $password) {
        $stmt->execute([
            ':new_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':username' => $username,
            ':placeholder_hash' => $placeholderHash,
        ]);
    }

    echo "Migration completed successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed: {$e->getMessage()}\n");
    exit(1);
}
