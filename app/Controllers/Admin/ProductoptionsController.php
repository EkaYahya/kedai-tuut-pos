<?php

namespace app\Controllers\Admin;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Core\Database;

class ProductoptionsController extends Controller {

    public function __construct() {
        AuthMiddleware::checkRole(['admin']);
    }

    public function manage($productId) {
        if (!$productId) {
            $this->redirect('admin/menus');
        }

        $db = new Database();
        
        $db->query("SELECT * FROM products WHERE id = :id");
        $db->bind(':id', $productId);
        $product = $db->single();

        if (!$product) {
            $_SESSION['error'] = 'Produk tidak ditemukan.';
            $this->redirect('admin/menus');
        }

        $db->query("SELECT * FROM product_options WHERE product_id = :pid ORDER BY id ASC");
        $db->bind(':pid', $productId);
        $options = $db->resultSet();

        $resultOptions = [];
        foreach ($options as $opt) {
            $db->query("SELECT * FROM product_option_values WHERE option_id = :oid ORDER BY id ASC");
            $db->bind(':oid', $opt['id']);
            $opt['values'] = $db->resultSet();
            $resultOptions[] = $opt;
        }

        $data = [
            'title' => 'Atur Pilihan Menu: ' . $product['name'],
            'content' => 'admin/menus/options',
            'product' => $product,
            'options' => $resultOptions
        ];

        $this->view('layouts/admin', $data);
    }

    public function save_option() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $productId = $_POST['product_id'];
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token tidak valid.';
                $this->redirect('admin/productoptions/manage/' . $productId);
            }
            $name = trim($_POST['name']);
            $isRequired = isset($_POST['is_required']) ? 1 : 0;
            $optionId = $_POST['option_id'] ?? null;

            if (empty($name)) {
                $_SESSION['error'] = 'Nama pilihan wajib diisi.';
                $this->redirect('admin/productoptions/manage/' . $productId);
            }

            $db = new Database();
            if ($optionId) {
                $db->query("UPDATE product_options SET name = :name, is_required = :ir WHERE id = :id AND product_id = :pid");
                $db->bind(':name', $name);
                $db->bind(':ir', $isRequired);
                $db->bind(':id', $optionId);
                $db->bind(':pid', $productId);
                $db->execute();
                $_SESSION['success'] = 'Kategori pilihan berhasil diubah.';
            } else {
                $db->query("INSERT INTO product_options (product_id, name, is_required) VALUES (:pid, :name, :ir)");
                $db->bind(':pid', $productId);
                $db->bind(':name', $name);
                $db->bind(':ir', $isRequired);
                $db->execute();
                $_SESSION['success'] = 'Kategori pilihan berhasil ditambahkan.';
            }
            $this->redirect('admin/productoptions/manage/' . $productId);
        }
    }

    public function delete_option($optionId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Permintaan hapus tidak valid.';
            $this->redirect('admin/menus');
        }

        $db = new Database();
        
        $db->query("SELECT product_id FROM product_options WHERE id = :id");
        $db->bind(':id', $optionId);
        $opt = $db->single();

        if ($opt) {
            $db->query("DELETE FROM product_options WHERE id = :id");
            $db->bind(':id', $optionId);
            $db->execute();
            $_SESSION['success'] = 'Kategori pilihan berhasil dihapus.';
            $this->redirect('admin/productoptions/manage/' . $opt['product_id']);
        }
        $this->redirect('admin/menus');
    }

    public function save_value() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $productId = $_POST['product_id'];
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token tidak valid.';
                $this->redirect('admin/productoptions/manage/' . $productId);
            }
            $optionId = $_POST['option_id'];
            $valueId = $_POST['value_id'] ?? null;
            $valueName = trim($_POST['value_name']);
            $additionalPrice = floatval($_POST['additional_price'] ?? 0);
            $isAvailable = isset($_POST['is_available']) ? 1 : 0;

            if (empty($valueName)) {
                $_SESSION['error'] = 'Isi pilihan wajib diisi.';
                $this->redirect('admin/productoptions/manage/' . $productId);
            }

            $db = new Database();
            if ($valueId) {
                $db->query("UPDATE product_option_values SET value_name = :vn, additional_price = :ap, is_available = :ia WHERE id = :id AND option_id = :oid");
                $db->bind(':vn', $valueName);
                $db->bind(':ap', $additionalPrice);
                $db->bind(':ia', $isAvailable);
                $db->bind(':id', $valueId);
                $db->bind(':oid', $optionId);
                $db->execute();
                $_SESSION['success'] = 'Isi pilihan berhasil diubah.';
            } else {
                $db->query("INSERT INTO product_option_values (option_id, value_name, additional_price, is_available) VALUES (:oid, :vn, :ap, :ia)");
                $db->bind(':oid', $optionId);
                $db->bind(':vn', $valueName);
                $db->bind(':ap', $additionalPrice);
                $db->bind(':ia', $isAvailable);
                $db->execute();
                $_SESSION['success'] = 'Isi pilihan berhasil ditambahkan.';
            }
            $this->redirect('admin/productoptions/manage/' . $productId);
        }
    }

    public function delete_value($valueId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Permintaan hapus tidak valid.';
            $this->redirect('admin/menus');
        }

        $db = new Database();
        
        $db->query("SELECT o.product_id FROM product_option_values v JOIN product_options o ON v.option_id = o.id WHERE v.id = :id");
        $db->bind(':id', $valueId);
        $res = $db->single();

        if ($res) {
            $db->query("DELETE FROM product_option_values WHERE id = :id");
            $db->bind(':id', $valueId);
            $db->execute();
            $_SESSION['success'] = 'Isi pilihan berhasil dihapus.';
            $this->redirect('admin/productoptions/manage/' . $res['product_id']);
        }
        $this->redirect('admin/menus');
    }

    public function toggle_availability($valueId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Permintaan perubahan status tidak valid.';
            $this->redirect('admin/menus');
        }

        $db = new Database();
        
        $db->query("SELECT v.is_available, o.product_id FROM product_option_values v JOIN product_options o ON v.option_id = o.id WHERE v.id = :id");
        $db->bind(':id', $valueId);
        $res = $db->single();

        if ($res) {
            $newStatus = $res['is_available'] == 1 ? 0 : 1;
            $db->query("UPDATE product_option_values SET is_available = :ia WHERE id = :id");
            $db->bind(':ia', $newStatus);
            $db->bind(':id', $valueId);
            $db->execute();
            
            // Return JSON if requested via AJAX, but for simple implementation, redirect
            if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                $this->json(['status' => 'success', 'is_available' => $newStatus]);
            } else {
                $_SESSION['success'] = 'Status ketersediaan berhasil diubah.';
                $this->redirect('admin/productoptions/manage/' . $res['product_id']);
            }
        } else {
             if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                $this->json(['status' => 'error'], 404);
            } else {
                $this->redirect('admin/menus');
            }
        }
    }
}
