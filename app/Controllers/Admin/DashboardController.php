<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Core\Database;

class DashboardController extends Controller {
    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
    }

    public function index() {
        $db = new Database();
        
        // Penjualan Hari Ini
        $db->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'Dibatalkan' AND payment_status = 'Lunas'");
        $today_sales = $db->single()['total'] ?? 0;

        // Transaksi Hari Ini
        $db->query("SELECT COUNT(id) as count FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'Dibatalkan'");
        $today_transactions = $db->single()['count'] ?? 0;

        // Pesanan Aktif
        $db->query("SELECT COUNT(id) as count FROM orders WHERE status IN ('Baru', 'Diterima', 'Sedang Dibuat', 'Siap Disajikan')");
        $active_orders = $db->single()['count'] ?? 0;

        // Menunggu Pembayaran
        $db->query("SELECT COUNT(id) as count FROM orders WHERE payment_status = 'Menunggu Konfirmasi'");
        $pending_payments = $db->single()['count'] ?? 0;

        // Menu Hampir Habis
        $db->query("SELECT name, current_stock FROM products WHERE is_active = 1 AND has_unlimited_stock = 0 AND current_stock <= minimum_stock LIMIT 5");
        $low_stocks = $db->resultSet();

        // Menu Terlaris (Bulan Ini)
        $db->query("SELECT product_name_snapshot, SUM(quantity) as total_qty 
                    FROM order_items oi 
                    JOIN orders o ON oi.order_id = o.id 
                    WHERE MONTH(o.created_at) = MONTH(CURDATE())
                      AND YEAR(o.created_at) = YEAR(CURDATE())
                      AND o.status = 'Selesai'
                      AND o.payment_status = 'Lunas'
                    GROUP BY product_name_snapshot 
                    ORDER BY total_qty DESC LIMIT 5");
        $best_sellers = $db->resultSet();

        // Transaksi Terbaru
        $db->query("SELECT order_number, order_type, total_amount, status, created_at FROM orders ORDER BY created_at DESC LIMIT 5");
        $recent_orders = $db->resultSet();

        $data = [
            'title' => 'Dashboard Utama',
            'content' => 'admin/dashboard',
            'today_sales' => $today_sales,
            'today_transactions' => $today_transactions,
            'active_orders' => $active_orders,
            'pending_payments' => $pending_payments,
            'low_stocks' => $low_stocks,
            'best_sellers' => $best_sellers,
            'recent_orders' => $recent_orders
        ];

        $this->view('layouts/admin', $data);
    }
}
