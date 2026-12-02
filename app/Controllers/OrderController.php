<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Core\Database;

class OrderController extends Controller {

    public function status($orderNumber = null) {
        if (!$orderNumber) {
            die("Nomor Pesanan tidak ditemukan.");
        }

        $db = new Database();
        
        // Fetch order details
        $db->query("SELECT o.*, t.name as table_name 
                    FROM orders o 
                    LEFT JOIN tables_master t ON o.table_id = t.id 
                    WHERE o.order_number = :on");
        $db->bind(':on', $orderNumber);
        $order = $db->single();

        if (!$order) {
            http_response_code(404);
            die("Pesanan tidak ditemukan.");
        }

        $customerToken = trim((string)($_GET['token'] ?? ''));
        if (!empty($order['customer_token']) && !hash_equals((string)$order['customer_token'], $customerToken)) {
            http_response_code(403);
            die("Akses pesanan tidak valid.");
        }

        // Fetch items
        $db->query("SELECT * FROM order_items WHERE order_id = :oid");
        $db->bind(':oid', $order['id']);
        $items = $db->resultSet();

        // Fetch options for these items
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
            'title' => 'Status Pesanan ' . $order['order_number'],
            'content' => 'customer/status',
            'order' => $order,
            'items' => $items,
            'status_token' => $customerToken,
        ];

        // For customer views, they don't need the header with 'table' object anymore if it's just status
        // So I'll modify the layout check or pass dummy table
        $data['table'] = ['name' => $order['table_name'] ?? 'Takeaway'];
        
        $this->view('layouts/customer', $data);
    }
}
