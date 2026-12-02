<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Models\SettingModel;

class SettingsController extends Controller {
    private SettingModel $settingModel;

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
        $this->settingModel = new SettingModel();
    }

    public function index() {
        $settings = $this->settingModel->allKeyed();
        $data = [
            'title' => 'Pengaturan Bisnis',
            'content' => 'admin/settings/index',
            'settings' => [
                'business_name' => $settings['business_name'] ?? business_name(),
                'store_address' => $settings['store_address'] ?? '',
                'store_phone' => $settings['store_phone'] ?? '',
                'receipt_footer' => $settings['receipt_footer'] ?? '',
            ],
        ];
        $this->view('layouts/admin', $data);
    }

    public function save() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
            || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Permintaan pengaturan tidak valid.';
            $this->redirect('admin/settings');
        }

        $businessName = mb_substr(trim((string)($_POST['business_name'] ?? '')), 0, 100);
        if ($businessName === '') {
            $_SESSION['error'] = 'Nama bisnis wajib diisi.';
            $this->redirect('admin/settings');
        }

        $saved = $this->settingModel->upsertMany([
            'business_name' => [
                'value' => $businessName,
                'description' => 'Nama bisnis yang tampil di seluruh aplikasi',
            ],
            'store_address' => [
                'value' => mb_substr(trim((string)($_POST['store_address'] ?? '')), 0, 255),
                'description' => 'Alamat bisnis untuk identitas dan struk',
            ],
            'store_phone' => [
                'value' => mb_substr(trim((string)($_POST['store_phone'] ?? '')), 0, 50),
                'description' => 'Nomor telepon atau WhatsApp bisnis',
            ],
            'receipt_footer' => [
                'value' => mb_substr(trim((string)($_POST['receipt_footer'] ?? '')), 0, 255),
                'description' => 'Pesan penutup pada struk',
            ],
        ]);

        $_SESSION[$saved ? 'success' : 'error'] = $saved
            ? 'Identitas bisnis berhasil diperbarui.'
            : 'Identitas bisnis gagal disimpan.';
        $this->redirect('admin/settings');
    }
}
