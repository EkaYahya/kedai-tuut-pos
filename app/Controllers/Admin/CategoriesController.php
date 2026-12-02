<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Models\CategoryModel;

class CategoriesController extends Controller {
    private $categoryModel;

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
        $this->categoryModel = new CategoryModel();
    }

    public function index() {
        $data = [
            'title' => 'Manajemen Kategori',
            'content' => 'admin/categories/index',
            'categories' => $this->categoryModel->all()
        ];
        $this->view('layouts/admin', $data);
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!verify_csrf_token($token)) {
                $_SESSION['error'] = 'Token tidak valid.';
                $this->redirect('admin/categories');
            }

            $data = [
                'id' => $_POST['id'] ?? null,
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description']),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'sort_order' => (int)($_POST['sort_order'] ?? 0)
            ];

            if (empty($data['name'])) {
                $_SESSION['error'] = 'Nama kategori wajib diisi.';
            } else {
                if ($this->categoryModel->save($data)) {
                    $_SESSION['success'] = 'Kategori berhasil disimpan.';
                } else {
                    $_SESSION['error'] = 'Gagal menyimpan kategori.';
                }
            }
        }
        $this->redirect('admin/categories');
    }

    public function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Permintaan hapus tidak valid.';
            $this->redirect('admin/categories');
        }

        if ($this->categoryModel->delete($id)) {
            $_SESSION['success'] = 'Kategori berhasil dihapus.';
        } else {
            $_SESSION['error'] = 'Gagal menghapus kategori.';
        }
        $this->redirect('admin/categories');
    }
}
