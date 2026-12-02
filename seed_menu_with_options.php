<?php
require_once __DIR__ . '/config/config.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Disable foreign key checks for truncation
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Truncate relevant tables for a clean slate
    $pdo->exec("TRUNCATE TABLE order_item_options");
    $pdo->exec("TRUNCATE TABLE order_items");
    $pdo->exec("TRUNCATE TABLE order_status_histories");
    $pdo->exec("TRUNCATE TABLE payments");
    $pdo->exec("TRUNCATE TABLE stock_movements");
    $pdo->exec("TRUNCATE TABLE orders");
    $pdo->exec("TRUNCATE TABLE product_option_values");
    $pdo->exec("TRUNCATE TABLE product_options");
    $pdo->exec("TRUNCATE TABLE products");
    $pdo->exec("TRUNCATE TABLE categories");

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo "Tables truncated successfully.\n";

    // Categories
    $categories = [
        1 => 'Kopi',
        2 => 'Teh',
        3 => 'Susu & Cokelat',
        4 => 'Minuman Segar',
        5 => 'Minuman Energi',
        6 => 'Minuman Lainnya',
        7 => 'Mie & Indomie',
        8 => 'Nasi',
        9 => 'Roti Bakar',
        10 => 'Camilan'
    ];

    $stmtCat = $pdo->prepare("INSERT INTO categories (id, name, is_active, sort_order) VALUES (?, ?, 1, ?)");
    foreach ($categories as $id => $name) {
        $stmtCat->execute([$id, $name, $id]);
    }

    $stmtProd = $pdo->prepare("INSERT INTO products (name, category_id, description, price, has_unlimited_stock, current_stock, is_active, is_available) VALUES (?, ?, ?, ?, ?, ?, 1, 1)");
    $stmtOpt = $pdo->prepare("INSERT INTO product_options (product_id, name, is_required) VALUES (?, ?, ?)");
    $stmtOptVal = $pdo->prepare("INSERT INTO product_option_values (option_id, value_name, additional_price) VALUES (?, ?, ?)");

    // Define items array
    // [ category_id, name, base_price, is_unlimited, description, options ]
    // options: [ name => [ is_required, [ [value_name, additional_price], ... ] ] ]
    
    $items = [
        // A. Kopi
        [1, 'Kapal Api', 5000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [1, 'Kapal Api Susu', 5000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [1, 'Aneka Good Day', 6000, 1, '', [ 
            'Sajian' => [1, [['Panas', 0], ['Es', 1000]]],
            'Rasa' => [1, [['Mocaccino', 0], ['Freeze', 0], ['Cappuccino', 0], ['Vanilla Latte', 0], ['Caribbean Nut', 0]]]
        ]],
        [1, 'ABC Kopi Klepon', 6000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [1, 'ABC Kopi Susu', 6000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [1, 'ABC Mocca', 6000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [1, 'Indocafé Coffeemix', 5000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],

        // B. Teh
        [2, 'Teh Manis', 4000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [2, 'Teh Tawar', 2000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [2, 'Teh Tarik', 6000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [2, 'Teh Susu', 6000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],

        // C. Susu dan Cokelat
        [3, 'Dancow Putih', 7000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [3, 'Dancow Cokelat', 7000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [3, 'Susu Putih', 5000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [3, 'Susu Cokelat', 5000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [3, 'Milo', 7000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [3, 'Ovaltine', 7000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [3, 'Beng-Beng Drink', 6000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],
        [3, 'Chocolatos Drink', 6000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],

        // D. Minuman Segar
        [4, 'Aneka Nutrisari', 6000, 1, '', [ 
            'Rasa' => [1, [['Anggur', 0], ['Jeruk Peras', 0], ['Sweet Mango', 0], ['Leci', 0], ['Cincau', 0]]] 
        ]],
        [4, 'Susu Jahe', 4000, 1, '', [ 'Sajian' => [1, [['Panas', 0], ['Es', 1000]]] ]],

        // E. Minuman Energi
        [5, 'Extra Joss', 7000, 1, '', []],
        [5, 'Extra Joss Susu', 8000, 1, '', []],
        [5, 'Kuku Bima', 7000, 1, '', []],
        [5, 'Kuku Bima Susu', 8000, 1, '', []],

        // F. Lainnya
        [6, 'Air Mineral', 1000, 1, '', [ 'Ukuran' => [1, [['Gelas', 0], ['Botol', 1000]]] ]],
        [6, 'Es Batu', 1000, 1, '', []],

        // Makanan
        // A. Mie atau Indomie
        [7, 'Indomie Goreng', 10000, 0, '', [ 'Topping Tambahan' => [0, [['Telur', 3000], ['Keju', 3000], ['Kornet', 3000]]] ]],
        [7, 'Indomie Rebus', 10000, 0, '', [ 'Topping Tambahan' => [0, [['Telur', 3000], ['Keju', 3000], ['Kornet', 3000]]] ]],
        [7, 'Indomie Double', 15000, 0, '', [ 
            'Pilihan' => [1, [['Goreng', 0], ['Rebus', 0]]],
            'Topping Tambahan' => [0, [['Telur', 3000], ['Keju', 3000], ['Kornet', 3000]]]
        ]],

        // B. Nasi
        [8, 'Nasi Telur', 10000, 0, '', [ 'Pilihan Telur' => [1, [['Dadar', 0], ['Ceplok', 0]]] ]],
        [8, 'Nasi Telur + Topping', 13000, 0, '', [ 
            'Pilihan Telur' => [1, [['Dadar', 0], ['Ceplok', 0]]],
            'Pilihan Topping' => [1, [['Kornet', 0], ['Sosis', 0], ['Bakso', 0], ['Nugget', 0], ['Usus', 0]]]
        ]],
        [8, 'Nasi Goreng', 13000, 0, '', []],
        [8, 'Nasi + Indomie', 15000, 0, '', []],

        // C. Roti Bakar
        [9, 'Roti Bakar Susu', 10000, 0, '', []],
        [9, 'Aneka Roti Bakar', 13000, 0, '', [ 
            'Pilihan Rasa' => [1, [['Cokelat', 0], ['Keju', 0], ['Strawberry', 0], ['Blueberry', 0], ['Srikaya', 0], ['Kacang', 0], ['Kornet', 0]]]
        ]],
        [9, 'Roti Bakar Cokelat Keju', 15000, 0, '', []],

        // D. Camilan
        [10, 'Kentang Goreng', 10000, 0, '', []],
        [10, 'Sosis Goreng', 10000, 0, '', []],
        [10, 'Nugget', 10000, 0, '', []],
        [10, 'Cireng', 10000, 0, '', []],
        [10, 'Otak-Otak', 10000, 0, '', []]
    ];

    foreach ($items as $item) {
        $catId = $item[0];
        $name = $item[1];
        $price = $item[2];
        $unlimited = $item[3];
        $desc = $item[4];
        $options = $item[5];
        $stock = $unlimited ? 0 : 50;
        
        $stmtProd->execute([$name, $catId, $desc, $price, $unlimited, $stock]);
        $productId = $pdo->lastInsertId();

        foreach ($options as $optName => $optData) {
            $isRequired = $optData[0];
            $optValues = $optData[1];

            $stmtOpt->execute([$productId, $optName, $isRequired]);
            $optionId = $pdo->lastInsertId();

            foreach ($optValues as $val) {
                $stmtOptVal->execute([$optionId, $val[0], $val[1]]);
            }
        }
    }

    echo "Products and Options seeded successfully.\n";

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage() . "\n");
}
