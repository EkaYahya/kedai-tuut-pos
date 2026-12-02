<?php

namespace app\Models;

use app\Core\Model;

class StockModel extends Model {
    protected $table = 'stock_movements';

    public function allMovements() {
        $this->db->query("SELECT sm.*, p.name as product_name, p.sku, u.full_name as user_name 
                          FROM {$this->table} sm 
                          JOIN products p ON sm.product_id = p.id 
                          LEFT JOIN users u ON sm.created_by = u.id 
                          ORDER BY sm.created_at DESC");
        return $this->db->resultSet();
    }

    public function getLimitedStockProducts() {
        $this->db->query("SELECT id, sku, name, current_stock, minimum_stock, stock_unit 
                          FROM products 
                          WHERE has_unlimited_stock = 0 
                          ORDER BY name ASC");
        return $this->db->resultSet();
    }

    public function adjustStock($productId, $movementType, $quantityChange, $note, $userId) {
        try {
            $this->db->beginTransaction();

            // Lock row for update
            $this->db->query("SELECT current_stock, has_unlimited_stock FROM products WHERE id = :id FOR UPDATE");
            $this->db->bind(':id', $productId);
            $product = $this->db->single();

            if (!$product) {
                $this->db->rollBack();
                return false;
            }

            // Don't manage stock for unlimited items
            if ($product['has_unlimited_stock']) {
                $this->db->rollBack();
                return true;
            }

            $quantityBefore = (int)$product['current_stock'];
            $quantityAfter = $quantityBefore;

            if ($movementType == 'In' || $movementType == 'Refund') {
                $quantityAfter += abs($quantityChange);
            } else if ($movementType == 'Out' || $movementType == 'Sale') {
                if (abs($quantityChange) > $quantityBefore) {
                    $this->db->rollBack();
                    return false;
                }
                $quantityAfter -= abs($quantityChange);
            } else if ($movementType == 'Adjustment') {
                if ($quantityChange < 0) {
                    $this->db->rollBack();
                    return false;
                }
                // If it's absolute adjustment
                $quantityAfter = $quantityChange;
                // Calculate actual change for record
                $actualChange = $quantityAfter - $quantityBefore;
                $quantityChange = $actualChange;
            }

            // Update product stock
            $this->db->query("UPDATE products SET current_stock = :stock WHERE id = :id");
            $this->db->bind(':stock', $quantityAfter);
            $this->db->bind(':id', $productId);
            $this->db->execute();

            // Auto-update availability based on stock
            if ($quantityAfter <= 0) {
                $this->db->query("UPDATE products SET is_available = 0 WHERE id = :id");
                $this->db->bind(':id', $productId);
                $this->db->execute();
            } else if ($quantityBefore <= 0 && $quantityAfter > 0) {
                $this->db->query("UPDATE products SET is_available = 1 WHERE id = :id");
                $this->db->bind(':id', $productId);
                $this->db->execute();
            }

            // Record movement
            $this->db->query("INSERT INTO {$this->table} 
                (product_id, movement_type, quantity_before, quantity_change, quantity_after, note, created_by) 
                VALUES (:pid, :mtype, :qbefore, :qchange, :qafter, :note, :uid)");
            $this->db->bind(':pid', $productId);
            $this->db->bind(':mtype', $movementType);
            $this->db->bind(':qbefore', $quantityBefore);
            $this->db->bind(':qchange', $quantityChange);
            $this->db->bind(':qafter', $quantityAfter);
            $this->db->bind(':note', $note);
            $this->db->bind(':uid', $userId);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Stock adjust error: " . $e->getMessage());
            return false;
        }
    }
}
