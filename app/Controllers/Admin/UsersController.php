<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Models\UserModel;

class UsersController extends Controller {
    private $userModel;

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
        $this->userModel = new UserModel();
    }

    public function index() {
        $data = [
            'title' => 'Manajemen Pengguna',
            'content' => 'admin/users/index',
            'users' => $this->userModel->allWithRole()
        ];
        $this->view('layouts/admin', $data);
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!verify_csrf_token($token)) {
                $_SESSION['error'] = 'Token tidak valid.';
                $this->redirect('admin/users');
            }

            $id = $_POST['id'] ?? null;
            $data = [
                'username' => trim($_POST['username']),
                'full_name' => trim($_POST['full_name']),
                'role' => trim($_POST['role']),
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ];

            if (!empty($_POST['password'])) {
                $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }

            if (empty($data['username']) || empty($data['full_name']) || empty($data['role'])) {
                $_SESSION['error'] = 'Semua field wajib diisi.';
            } else {
                if ($this->userModel->save($id, $data)) {
                    $_SESSION['success'] = 'Pengguna berhasil disimpan.';
                } else {
                    $_SESSION['error'] = 'Gagal menyimpan pengguna (Mungkin username sudah ada).';
                }
            }
        }
        $this->redirect('admin/users');
    }
}
