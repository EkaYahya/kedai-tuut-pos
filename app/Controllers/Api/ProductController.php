<?php

namespace app\Controllers\Api;

use app\Core\Controller;
use app\Core\Database;

class ProductController extends Controller {

    public function options($id) {
        if (!$id) {
            $this->json(['status' => 'error', 'message' => 'ID Produk diperlukan'], 400);
        }

        $db = new Database();
        
        $db->query("SELECT * FROM products WHERE id = :id AND is_active = 1");
        $db->bind(':id', $id);
        $product = $db->single();

        if (!$product) {
            $this->json(['status' => 'error', 'message' => 'Produk tidak ditemukan atau tidak aktif'], 404);
        }

        $db->query("SELECT * FROM product_options WHERE product_id = :pid ORDER BY id ASC");
        $db->bind(':pid', $id);
        $options = $db->resultSet();

        $resultOptions = [];
        foreach ($options as $opt) {
            $db->query("SELECT * FROM product_option_values WHERE option_id = :oid ORDER BY id ASC");
            $db->bind(':oid', $opt['id']);
            $values = $db->resultSet();
            
            // Cast is_available to integer for JS ease of use
            foreach($values as &$val) {
                $val['is_available'] = (int)$val['is_available'];
            }
            
            $opt['values'] = $values;
            $resultOptions[] = $opt;
        }

        $this->json([
            'status' => 'success',
            'product' => [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price']
            ],
            'options' => $resultOptions
        ]);
    }
}
