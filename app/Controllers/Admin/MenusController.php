<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Models\ProductModel;
use app\Models\CategoryModel;

class MenusController extends Controller {
    private $productModel;
    private $categoryModel;

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
        $this->productModel = new ProductModel();
        $this->categoryModel = new CategoryModel();
    }

    public function index() {
        $data = [
            'title' => 'Manajemen Menu',
            'content' => 'admin/menus/index',
            'products' => $this->productModel->allWithCategory(),
            'categories' => $this->categoryModel->allActive()
        ];
        $this->view('layouts/admin', $data);
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!verify_csrf_token($token)) {
                $_SESSION['error'] = 'Token tidak valid.';
                $this->redirect('admin/menus');
            }

            $data = [
                'id' => $_POST['id'] ?? null,
                'sku' => trim($_POST['sku'] ?? ''),
                'name' => trim($_POST['name']),
                'category_id' => $_POST['category_id'],
                'description' => trim($_POST['description'] ?? ''),
                'price' => floatval($_POST['price'] ?? 0),
                'cost_price' => floatval($_POST['cost_price'] ?? 0),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'is_available' => isset($_POST['is_available']) ? 1 : 0,
                'has_unlimited_stock' => isset($_POST['has_unlimited_stock']) ? 1 : 0,
                'minimum_stock' => (int)($_POST['minimum_stock'] ?? 0),
                'stock_unit' => trim($_POST['stock_unit'] ?? 'pcs'),
                'sort_order' => (int)($_POST['sort_order'] ?? 0)
            ];

            // Handle Image Upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $uploadDir = STORAGE_PATH . '/uploads/menus/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
                $imageInfo = @getimagesize($_FILES['image']['tmp_name']);

                if ($_FILES['image']['size'] <= 5 * 1024 * 1024 && $imageInfo && isset($allowedTypes[$mimeType])) {
                    $newName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newName)) {
                        $data['image_url'] = 'menus/' . $newName;
                    } else {
                        $_SESSION['error'] = 'Gagal menyimpan gambar menu.';
                        $this->redirect('admin/menus');
                    }
                } else {
                    $_SESSION['error'] = 'Gambar harus JPG, PNG, atau WebP dengan ukuran maksimal 5 MB.';
                    $this->redirect('admin/menus');
                }
            }

            if (empty($data['name']) || empty($data['category_id'])) {
                $_SESSION['error'] = 'Nama menu dan kategori wajib diisi.';
            } else {
                if ($this->productModel->save($data)) {
                    $_SESSION['success'] = 'Menu berhasil disimpan.';
                } else {
                    $_SESSION['error'] = 'Gagal menyimpan menu.';
                }
            }
        }
        $this->redirect('admin/menus');
    }

    public function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Permintaan hapus tidak valid.';
            $this->redirect('admin/menus');
        }

        if ($this->productModel->delete($id)) {
            $_SESSION['success'] = 'Menu berhasil dihapus.';
        } else {
            $_SESSION['error'] = 'Gagal menghapus menu.';
        }
        $this->redirect('admin/menus');
    }
}
