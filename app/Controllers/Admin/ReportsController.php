<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Core\Database;

class ReportsController extends Controller {

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
    }

    public function index() {
        $db = new Database();
        
        // Month / Year filter
        $month = $_GET['month'] ?? date('m');
        $year = $_GET['year'] ?? date('Y');

        // Total Pendapatan Bulan Ini
        $db->query("SELECT SUM(total_amount) as total FROM orders WHERE MONTH(created_at) = :m AND YEAR(created_at) = :y AND status = 'Selesai' AND payment_status = 'Lunas'");
        $db->bind(':m', $month);
        $db->bind(':y', $year);
        $monthlyRevenue = $db->single()['total'] ?? 0;

        // Total Transaksi Bulan Ini
        $db->query("SELECT COUNT(id) as total FROM orders WHERE MONTH(created_at) = :m AND YEAR(created_at) = :y AND status = 'Selesai' AND payment_status = 'Lunas'");
        $db->bind(':m', $month);
        $db->bind(':y', $year);
        $monthlyTransactions = $db->single()['total'] ?? 0;

        // Pendapatan Harian (untuk grafik/tabel)
        $db->query("SELECT DATE(created_at) as date, SUM(total_amount) as total, COUNT(id) as count 
                    FROM orders 
                    WHERE MONTH(created_at) = :m AND YEAR(created_at) = :y AND status = 'Selesai' AND payment_status = 'Lunas'
                    GROUP BY DATE(created_at) ORDER BY date ASC");
        $db->bind(':m', $month);
        $db->bind(':y', $year);
        $dailyData = $db->resultSet();

        // Menu Terlaris Bulan Ini
        $db->query("SELECT oi.product_name_snapshot, SUM(oi.quantity) as qty, SUM(oi.subtotal) as total_sales 
                    FROM order_items oi
                    JOIN orders o ON oi.order_id = o.id
                    WHERE MONTH(o.created_at) = :m AND YEAR(o.created_at) = :y AND o.status = 'Selesai' AND o.payment_status = 'Lunas'
                    GROUP BY product_name_snapshot
                    ORDER BY qty DESC LIMIT 10");
        $db->bind(':m', $month);
        $db->bind(':y', $year);
        $bestSellers = $db->resultSet();

        $data = [
            'title' => 'Laporan Penjualan',
            'content' => 'admin/reports/index',
            'month' => $month,
            'year' => $year,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyTransactions' => $monthlyTransactions,
            'dailyData' => $dailyData,
            'bestSellers' => $bestSellers
        ];

        $this->view('layouts/admin', $data);
    }
}
