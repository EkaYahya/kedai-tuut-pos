<?php

namespace app\Models;

use app\Core\Model;

class TableModel extends Model {
    protected $table = 'tables_master';

    public function save($data) {
        if (isset($data['id']) && $data['id'] > 0) {
            $this->db->query("UPDATE {$this->table} SET table_code = :code, name = :name, area = :area, capacity = :capacity, is_active = :active WHERE id = :id");
            $this->db->bind(':id', $data['id']);
        } else {
            $this->db->query("INSERT INTO {$this->table} (table_code, name, area, capacity, qr_token, is_active) VALUES (:code, :name, :area, :capacity, :token, :active)");
            $this->db->bind(':token', $data['qr_token']);
        }
        $this->db->bind(':code', $data['table_code']);
        $this->db->bind(':name', $data['name']);
        $this->db->bind(':area', $data['area']);
        $this->db->bind(':capacity', $data['capacity']);
        $this->db->bind(':active', $data['is_active']);
        return $this->db->execute();
    }

    public function rotateToken($id, $newToken) {
        $this->db->query("UPDATE {$this->table} SET qr_token = :token WHERE id = :id");
        $this->db->bind(':id', $id);
        $this->db->bind(':token', $newToken);
        return $this->db->execute();
    }
}
