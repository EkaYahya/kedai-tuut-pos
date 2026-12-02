<?php

namespace app\Models;

use app\Core\Model;

class SettingModel extends Model {
    protected $table = 'settings';

    public function allKeyed(): array {
        $settings = [];
        foreach ($this->all() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }

    public function upsertMany(array $settings): bool {
        try {
            $this->db->beginTransaction();
            foreach ($settings as $key => $value) {
                $this->db->query("INSERT INTO {$this->table} (setting_key, setting_value, description)
                                  VALUES (:setting_key, :setting_value, :description)
                                  ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $this->db->bind(':setting_key', $key);
                $this->db->bind(':setting_value', $value['value']);
                $this->db->bind(':description', $value['description']);
                $this->db->execute();
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            error_log('Update business settings failed: ' . $e->getMessage());
            return false;
        }
    }
}
