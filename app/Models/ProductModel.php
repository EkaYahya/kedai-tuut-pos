<?php

namespace app\Models;

use app\Core\Model;

class ProductModel extends Model {
    protected $table = 'products';

    public function allWithCategory() {
        $this->db->query("SELECT p.*, c.name as category_name 
                          FROM {$this->table} p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          ORDER BY c.sort_order ASC, p.sort_order ASC, p.name ASC");
        return $this->db->resultSet();
    }

    public function save($data) {
        if (isset($data['id']) && $data['id'] > 0) {
            $query = "UPDATE {$this->table} SET 
                        sku = :sku, 
                        name = :name, 
                        category_id = :category_id, 
                        description = :description, 
                        price = :price, 
                        cost_price = :cost_price, 
                        is_active = :is_active, 
                        is_available = :is_available, 
                        has_unlimited_stock = :has_unlimited_stock, 
                        minimum_stock = :minimum_stock, 
                        stock_unit = :stock_unit, 
                        sort_order = :sort_order";
            
            if (isset($data['image_url'])) {
                $query .= ", image_url = :image_url";
            }
            
            $query .= " WHERE id = :id";
            $this->db->query($query);
            $this->db->bind(':id', $data['id']);
        } else {
            $query = "INSERT INTO {$this->table} 
                        (sku, name, category_id, description, price, cost_price, is_active, is_available, has_unlimited_stock, current_stock, minimum_stock, stock_unit, sort_order, image_url) 
                      VALUES 
                        (:sku, :name, :category_id, :description, :price, :cost_price, :is_active, :is_available, :has_unlimited_stock, :current_stock, :minimum_stock, :stock_unit, :sort_order, :image_url)";
            $this->db->query($query);
            $this->db->bind(':current_stock', 0); // New products start with 0 stock unless updated via stock module
            if (!isset($data['image_url'])) {
                $this->db->bind(':image_url', null);
            }
        }

        $sku = trim((string)($data['sku'] ?? ''));
        $this->db->bind(':sku', $sku === '' ? null : $sku);
        $this->db->bind(':name', $data['name']);
        $this->db->bind(':category_id', $data['category_id']);
        $this->db->bind(':description', $data['description'] ?? '');
        $this->db->bind(':price', $data['price'] ?? 0);
        $this->db->bind(':cost_price', $data['cost_price'] ?? null);
        $this->db->bind(':is_active', $data['is_active'] ?? 1);
        $this->db->bind(':is_available', $data['is_available'] ?? 1);
        $this->db->bind(':has_unlimited_stock', $data['has_unlimited_stock'] ?? 1);
        $this->db->bind(':minimum_stock', $data['minimum_stock'] ?? 0);
        $this->db->bind(':stock_unit', $data['stock_unit'] ?? 'pcs');
        $this->db->bind(':sort_order', $data['sort_order'] ?? 0);
        
        if (isset($data['image_url'])) {
            $this->db->bind(':image_url', $data['image_url']);
        }

        return $this->db->execute();
    }
}
