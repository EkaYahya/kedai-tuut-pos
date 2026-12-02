<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\UserModel;
use app\Core\Database;

class AuthController extends Controller {
    
    public function login() {
        if (isset($_SESSION['user_id'])) {
            $this->redirectBasedOnRole($_SESSION['role']);
        }

        $data = [
            'title' => 'Login',
            'content' => 'auth/login'
        ];
        $this->view('layouts/auth', $data);
    }

    public function do_login() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!verify_csrf_token($token)) {
                $_SESSION['error'] = 'Token tidak valid. Silakan coba lagi.';
                $this->redirect('auth/login');
            }

            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($username) || empty($password)) {
                $_SESSION['error'] = 'Username dan Password wajib diisi.';
                $this->redirect('auth/login');
            }

            $userModel = new UserModel();
            $user = $userModel->findByUsernameOrEmail($username);

            if ($user && password_verify($password, $user['password_hash'])) {
                // Check if account is active
                if ($user['is_active'] == 0) {
                    $_SESSION['error'] = 'Akun Anda dinonaktifkan.';
                    $this->redirect('auth/login');
                }

                // Prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role'] = strtolower($user['role_name']);

                // Update last login
                $userModel->updateLastLogin($user['id']);

                // Activity log
                $db = new Database();
                $db->query("INSERT INTO activity_logs (user_id, action, ip_address, user_agent) VALUES (:uid, :act, :ip, :ua)");
                $db->bind(':uid', $user['id']);
                $db->bind(':act', 'Login ke sistem');
                $db->bind(':ip', $_SERVER['REMOTE_ADDR']);
                $db->bind(':ua', $_SERVER['HTTP_USER_AGENT']);
                $db->execute();

                $this->redirectBasedOnRole($_SESSION['role']);
            } else {
                $_SESSION['error'] = 'Username atau password salah.';
                $this->redirect('auth/login');
            }
        }
        $this->redirect('auth/login');
    }

    public function logout() {
        if(isset($_SESSION['user_id'])) {
            // Activity log
            $db = new Database();
            $db->query("INSERT INTO activity_logs (user_id, action, ip_address) VALUES (:uid, :act, :ip)");
            $db->bind(':uid', $_SESSION['user_id']);
            $db->bind(':act', 'Logout dari sistem');
            $db->bind(':ip', $_SERVER['REMOTE_ADDR']);
            $db->execute();
        }

        session_unset();
        session_destroy();
        session_start(); // start new session to store success message
        $_SESSION['success'] = 'Anda telah berhasil logout.';
        $this->redirect('auth/login');
    }

    private function redirectBasedOnRole($role) {
        if ($role === 'admin') {
            $this->redirect('admin/dashboard');
        } elseif ($role === 'kasir') {
            $this->redirect('pos');
        } elseif ($role === 'dapur') {
            $this->redirect('kitchen');
        } else {
            $this->redirect('');
        }
    }
}
