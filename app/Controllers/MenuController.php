<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\TableModel;
use app\Models\CategoryModel;
use app\Models\ProductModel;

class MenuController extends Controller {
    public function meja($tableCode = null) {
        if (!$tableCode) {
            die("Kode meja tidak valid.");
        }

        $token = $_GET['token'] ?? '';
        if (empty($token)) {
            die("Token keamanan tidak ditemukan. Silakan scan ulang QR Code di meja Anda.");
        }

        $tableModel = new TableModel();
        // Since TableModel->find uses ID, I need to find by code. I'll just run custom query for now.
        $db = new \app\Core\Database();
        $db->query("SELECT * FROM tables_master WHERE table_code = :code AND is_active = 1");
        $db->bind(':code', $tableCode);
        $table = $db->single();

        if (!$table) {
            die("Meja tidak ditemukan atau sedang tidak aktif.");
        }

        if ($table['qr_token'] !== $token) {
            die("Token QR sudah kadaluarsa. Silakan minta pelayan untuk mencetak QR yang baru.");
        }

        $categoryModel = new CategoryModel();
        $productModel = new ProductModel();

        $categories = $categoryModel->allActive();
        $products = $productModel->allWithCategory(); // In production, we might want to group them here or in frontend

        // Only send active & available products, or let frontend handle it. Let's filter here for active only.
        $activeProducts = array_filter($products, function($p) {
            return $p['is_active'] == 1;
        });

        // Group products by category ID for easier rendering
        $menuData = [];
        foreach ($activeProducts as $p) {
            $menuData[$p['category_id']][] = $p;
        }

        $data = [
            'title' => 'Menu - ' . $table['name'],
            'content' => 'customer/menu',
            'table' => $table,
            'table_token' => $token,
            'categories' => $categories,
            'menuData' => $menuData
        ];

        $this->view('layouts/customer', $data);
    }
}
