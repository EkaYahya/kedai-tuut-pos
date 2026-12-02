<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Models\TableModel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class TablesController extends Controller {
    private $tableModel;

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
        $this->tableModel = new TableModel();
    }

    public function index() {
        $data = [
            'title' => 'Manajemen Meja & QR',
            'content' => 'admin/tables/index',
            'tables' => $this->tableModel->all()
        ];
        $this->view('layouts/admin', $data);
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!verify_csrf_token($token)) {
                $_SESSION['error'] = 'Token tidak valid.';
                $this->redirect('admin/tables');
            }

            $data = [
                'id' => $_POST['id'] ?? null,
                'table_code' => trim($_POST['table_code']),
                'name' => trim($_POST['name']),
                'area' => trim($_POST['area'] ?? ''),
                'capacity' => (int)($_POST['capacity'] ?? 2),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ];

            if (empty($data['id'])) {
                // Generate random token for new table
                $data['qr_token'] = bin2hex(random_bytes(16));
            }

            if (empty($data['table_code']) || empty($data['name'])) {
                $_SESSION['error'] = 'Kode Meja dan Nama wajib diisi.';
            } else {
                if ($this->tableModel->save($data)) {
                    $_SESSION['success'] = 'Meja berhasil disimpan.';
                } else {
                    $_SESSION['error'] = 'Gagal menyimpan meja.';
                }
            }
        }
        $this->redirect('admin/tables');
    }

    public function rotate_token($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Permintaan reset QR tidak valid.';
            $this->redirect('admin/tables');
        }

        $newToken = bin2hex(random_bytes(16));
        if ($this->tableModel->rotateToken($id, $newToken)) {
            $_SESSION['success'] = 'Token QR berhasil di-reset.';
        } else {
            $_SESSION['error'] = 'Gagal mereset token QR.';
        }
        $this->redirect('admin/tables');
    }

    public function qr($id) {
        $table = $this->tableModel->find($id);
        if (!$table) {
            die("Meja tidak ditemukan");
        }

        // Generate QR code link
        // Example: https://domain.com/menu/meja/T01?token=TOKEN_UNIK
        $link = base_url("menu/meja/{$table['table_code']}?token={$table['qr_token']}");

        $options = new QROptions([
            'version'         => 5,
            'outputInterface' => \chillerlan\QRCode\Output\QRMarkupSVG::class,
            'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::L,
            'scale'           => 10,
        ]);

        $qrcode = (new QRCode($options))->render($link);

        $data = [
            'table' => $table,
            'qrcode' => $qrcode,
            'link' => $link
        ];

        // We use a separate layout for print
        $this->view('admin/tables/qr_print', $data);
    }
}
