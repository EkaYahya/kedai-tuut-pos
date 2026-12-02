<?php

namespace app\Services;

use app\Core\Database;

class StockService {
    public function deductForOrder(Database $db, int $orderId, string $orderNumber, int $userId): void {
        $db->query("SELECT product_id, SUM(quantity) AS quantity
                    FROM order_items
                    WHERE order_id = :order_id
                    GROUP BY product_id");
        $db->bind(':order_id', $orderId);
        $items = $db->resultSet();

        foreach ($items as $item) {
            $db->query("SELECT name, current_stock, has_unlimited_stock
                        FROM products WHERE id = :id FOR UPDATE");
            $db->bind(':id', $item['product_id']);
            $product = $db->single();

            if (!$product) {
                throw new \RuntimeException('Produk pada pesanan tidak ditemukan.');
            }

            if ((int)$product['has_unlimited_stock']) {
                continue;
            }

            $before = (int)$product['current_stock'];
            $quantity = (int)$item['quantity'];
            if ($before < $quantity) {
                throw new \RuntimeException("Stok {$product['name']} tidak mencukupi. Tersisa: {$before}");
            }

            $after = $before - $quantity;
            $db->query("UPDATE products SET current_stock = :stock, is_available = :available WHERE id = :id");
            $db->bind(':stock', $after);
            $db->bind(':available', $after > 0 ? 1 : 0);
            $db->bind(':id', $item['product_id']);
            $db->execute();

            $db->query("INSERT INTO stock_movements
                        (product_id, movement_type, quantity_before, quantity_change, quantity_after,
                         reference_type, reference_id, note, created_by)
                        VALUES (:product_id, 'Sale', :before, :change, :after,
                                'Order', :order_id, :note, :user_id)");
            $db->bind(':product_id', $item['product_id']);
            $db->bind(':before', $before);
            $db->bind(':change', -$quantity);
            $db->bind(':after', $after);
            $db->bind(':order_id', $orderId);
            $db->bind(':note', "Penjualan #{$orderNumber}");
            $db->bind(':user_id', $userId);
            $db->execute();
        }
    }

    public function refundForOrder(Database $db, int $orderId, string $orderNumber, int $userId): void {
        $db->query("SELECT product_id, SUM(quantity) AS quantity
                    FROM order_items
                    WHERE order_id = :order_id
                    GROUP BY product_id");
        $db->bind(':order_id', $orderId);
        $items = $db->resultSet();

        foreach ($items as $item) {
            $db->query("SELECT
                            SUM(CASE WHEN movement_type = 'Sale' THEN 1 ELSE 0 END) AS sale_count,
                            SUM(CASE WHEN movement_type = 'Refund' THEN 1 ELSE 0 END) AS refund_count
                        FROM stock_movements
                        WHERE product_id = :product_id
                          AND reference_type = 'Order'
                          AND reference_id = :order_id");
            $db->bind(':product_id', $item['product_id']);
            $db->bind(':order_id', $orderId);
            $movement = $db->single();
            if ((int)($movement['sale_count'] ?? 0) === 0 || (int)($movement['refund_count'] ?? 0) > 0) {
                continue;
            }

            $db->query("SELECT current_stock, has_unlimited_stock
                        FROM products WHERE id = :id FOR UPDATE");
            $db->bind(':id', $item['product_id']);
            $product = $db->single();

            if (!$product || (int)$product['has_unlimited_stock']) {
                continue;
            }

            $before = (int)$product['current_stock'];
            $quantity = (int)$item['quantity'];
            $after = $before + $quantity;

            $db->query("UPDATE products SET current_stock = :stock, is_available = 1 WHERE id = :id");
            $db->bind(':stock', $after);
            $db->bind(':id', $item['product_id']);
            $db->execute();

            $db->query("INSERT INTO stock_movements
                        (product_id, movement_type, quantity_before, quantity_change, quantity_after,
                         reference_type, reference_id, note, created_by)
                        VALUES (:product_id, 'Refund', :before, :change, :after,
                                'Order', :order_id, :note, :user_id)");
            $db->bind(':product_id', $item['product_id']);
            $db->bind(':before', $before);
            $db->bind(':change', $quantity);
            $db->bind(':after', $after);
            $db->bind(':order_id', $orderId);
            $db->bind(':note', "Pembatalan #{$orderNumber}");
            $db->bind(':user_id', $userId);
            $db->execute();
        }
    }
}
