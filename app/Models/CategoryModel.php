<?php

namespace app\Models;

use app\Core\Model;

class CategoryModel extends Model {
    protected $table = 'categories';

    public function allActive() {
        $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
        return $this->db->resultSet();
    }
    
    public function save($data) {
        if (isset($data['id']) && $data['id'] > 0) {
            $this->db->query("UPDATE {$this->table} SET name = :name, description = :desc, is_active = :active, sort_order = :sort WHERE id = :id");
            $this->db->bind(':id', $data['id']);
        } else {
            $this->db->query("INSERT INTO {$this->table} (name, description, is_active, sort_order) VALUES (:name, :desc, :active, :sort)");
        }
        $this->db->bind(':name', $data['name']);
        $this->db->bind(':desc', $data['description'] ?? '');
        $this->db->bind(':active', $data['is_active'] ?? 1);
        $this->db->bind(':sort', $data['sort_order'] ?? 0);
        return $this->db->execute();
    }
}
