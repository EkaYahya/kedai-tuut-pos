<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Models\StockModel;

class StocksController extends Controller {
    private $stockModel;

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
        $this->stockModel = new StockModel();
    }

    public function index() {
        $data = [
            'title' => 'Manajemen Stok',
            'content' => 'admin/stocks/index',
            'movements' => $this->stockModel->allMovements(),
            'products' => $this->stockModel->getLimitedStockProducts()
        ];
        $this->view('layouts/admin', $data);
    }

    public function adjust() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!verify_csrf_token($token)) {
                $_SESSION['error'] = 'Token tidak valid.';
                $this->redirect('admin/stocks');
            }

            $productId = $_POST['product_id'] ?? null;
            $movementType = $_POST['movement_type'] ?? 'In';
            $quantityChange = (int)($_POST['quantity_change'] ?? 0);
            $note = trim($_POST['note'] ?? '');
            $userId = $_SESSION['user_id'];

            if (!in_array($movementType, ['In', 'Out', 'Adjustment'], true)) {
                $_SESSION['error'] = 'Jenis mutasi stok tidak valid.';
            } elseif (!$productId || $quantityChange < 0 || ($quantityChange === 0 && $movementType !== 'Adjustment')) {
                $_SESSION['error'] = 'Data tidak lengkap.';
            } else {
                if ($this->stockModel->adjustStock($productId, $movementType, $quantityChange, $note, $userId)) {
                    $_SESSION['success'] = 'Stok berhasil diperbarui.';
                } else {
                    $_SESSION['error'] = 'Gagal memperbarui stok.';
                }
            }
        }
        $this->redirect('admin/stocks');
    }
}
