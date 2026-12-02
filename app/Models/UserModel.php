<?php

namespace app\Models;

use app\Core\Model;

class UserModel extends Model {
    protected $table = 'users';

    public function findByUsernameOrEmail($username) {
        $this->db->query("SELECT u.*, r.name as role_name 
                          FROM {$this->table} u 
                          JOIN roles r ON u.role_id = r.id 
                          WHERE (u.username = :username OR u.email = :username) AND u.is_active = 1");
        $this->db->bind(':username', $username);
        return $this->db->single();
    }

    public function updateLastLogin($id) {
        $this->db->query("UPDATE {$this->table} SET last_login = NOW() WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function allWithRole() {
        $this->db->query("SELECT u.id, u.username, u.email, u.full_name, u.role_id,
                                 u.is_active, u.last_login, u.created_at, u.updated_at,
                                 r.name AS role_name
                          FROM {$this->table} u
                          LEFT JOIN roles r ON u.role_id = r.id");
        return $this->db->resultSet();
    }

    public function save($id, $data) {
        // Resolve role_id from role name
        $this->db->query("SELECT id FROM roles WHERE name = :role");
        $this->db->bind(':role', $data['role']);
        $roleInfo = $this->db->single();
        if (!$roleInfo) return false;
        $roleId = $roleInfo['id'];

        try {
            if ($id) {
                $query = "UPDATE {$this->table} SET username = :username, full_name = :full_name, role_id = :role_id, is_active = :is_active";
                if (isset($data['password'])) {
                    $query .= ", password_hash = :password";
                }
                $query .= " WHERE id = :id";
                
                $this->db->query($query);
                $this->db->bind(':id', $id);
            } else {
                if (!isset($data['password'])) return false; // Must have password for new user
                $query = "INSERT INTO {$this->table} (username, full_name, password_hash, role_id, is_active) VALUES (:username, :full_name, :password, :role_id, :is_active)";
                $this->db->query($query);
            }

            $this->db->bind(':username', $data['username']);
            $this->db->bind(':full_name', $data['full_name']);
            $this->db->bind(':role_id', $roleId);
            $this->db->bind(':is_active', $data['is_active']);
            
            if (isset($data['password'])) {
                $this->db->bind(':password', $data['password']);
            }

            return $this->db->execute();
        } catch (\Exception $e) {
            return false;
        }
    }
}
