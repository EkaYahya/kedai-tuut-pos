<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Models\ProductModel;
use app\Models\CategoryModel;
use app\Models\TableModel;
use app\Core\Database;

class PosController extends Controller {

    public function __construct() {
        AuthMiddleware::checkRole(['admin', 'kasir']);
    }

    public function index() {
        $productModel = new ProductModel();
        $categoryModel = new CategoryModel();
        $tableModel = new TableModel();

        $data = [
            'title' => 'POS Kasir',
            'content' => 'pos/index',
            'categories' => $categoryModel->allActive(),
            'products' => $productModel->allWithCategory(),
            'tables' => $tableModel->all()
        ];
        $this->view('layouts/pos', $data);
    }

    public function orders() {
        $db = new Database();
        // Fetch new/active orders from QR and Kasir
        $db->query("SELECT o.*, t.name as table_name 
                    FROM orders o 
                    LEFT JOIN tables_master t ON o.table_id = t.id 
                    WHERE o.status IN ('Baru', 'Diterima', 'Sedang Dibuat', 'Siap Disajikan')
                    ORDER BY o.created_at DESC");
        $orders = $db->resultSet();

        $data = [
            'title' => 'Pesanan Masuk & Aktif',
            'content' => 'pos/orders',
            'orders' => $orders
        ];
        $this->view('layouts/pos', $data);
    }

    public function history() {
        $db = new Database();
        // Fetch today's completed/cancelled orders
        $db->query("SELECT o.*, t.name as table_name 
                    FROM orders o 
                    LEFT JOIN tables_master t ON o.table_id = t.id 
                    WHERE DATE(o.created_at) = CURDATE() AND o.status IN ('Selesai', 'Dibatalkan')
                    ORDER BY o.created_at DESC");
        $orders = $db->resultSet();

        $data = [
            'title' => 'Riwayat Transaksi Hari Ini',
            'content' => 'pos/history',
            'orders' => $orders
        ];
        $this->view('layouts/pos', $data);
    }

    public function detail($id = null) {
        if (!$id) {
            die("ID Pesanan tidak valid.");
        }

        $db = new Database();
        
        $db->query("SELECT o.*, t.name as table_name 
                    FROM orders o 
                    LEFT JOIN tables_master t ON o.table_id = t.id 
                    WHERE o.id = :id");
        $db->bind(':id', $id);
        $order = $db->single();

        if (!$order) {
            die("Pesanan tidak ditemukan.");
        }

        $db->query("SELECT * FROM order_items WHERE order_id = :oid");
        $db->bind(':oid', $order['id']);
        $items = $db->resultSet();

        $db->query("SELECT * FROM order_item_options WHERE order_item_id IN (SELECT id FROM order_items WHERE order_id = :oid)");
        $db->bind(':oid', $order['id']);
        $optionsRaw = $db->resultSet();
        
        $optionsByItem = [];
        foreach ($optionsRaw as $opt) {
            $optionsByItem[$opt['order_item_id']][] = $opt;
        }

        foreach ($items as &$item) {
            $item['options'] = $optionsByItem[$item['id']] ?? [];
        }

        $data = [
            'title' => 'Detail Pesanan ' . $order['order_number'],
            'content' => 'pos/detail',
            'order' => $order,
            'items' => $items
        ];
        
        $this->view('layouts/pos', $data);
    }

    public function print_receipt($orderNumber = null) {
        if (!$orderNumber) {
            die("Nomor Pesanan tidak valid.");
        }

        $db = new Database();
        
        $db->query("SELECT o.*, t.name as table_name, u.full_name as cashier_name
                    FROM orders o 
                    LEFT JOIN tables_master t ON o.table_id = t.id 
                    LEFT JOIN users u ON o.accepted_by = u.id
                    WHERE o.order_number = :on");
        $db->bind(':on', $orderNumber);
        $order = $db->single();

        if (!$order) {
            die("Pesanan tidak ditemukan.");
        }

        $db->query("SELECT * FROM order_items WHERE order_id = :oid");
        $db->bind(':oid', $order['id']);
        $items = $db->resultSet();

        $db->query("SELECT * FROM order_item_options WHERE order_item_id IN (SELECT id FROM order_items WHERE order_id = :oid)");
        $db->bind(':oid', $order['id']);
        $optionsRaw = $db->resultSet();
        
        $optionsByItem = [];
        foreach ($optionsRaw as $opt) {
            $optionsByItem[$opt['order_item_id']][] = $opt;
        }

        foreach ($items as &$item) {
            $item['options'] = $optionsByItem[$item['id']] ?? [];
        }

        $db->query("SELECT * FROM payments WHERE order_id = :oid");
        $db->bind(':oid', $order['id']);
        $payment = $db->single();

        $data = [
            'order' => $order,
            'items' => $items,
            'payment' => $payment
        ];
        
        // Use a dedicated print view
        $this->view('pos/receipt', $data);
    }
}
