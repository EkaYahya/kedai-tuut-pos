<?php

namespace app\Core;

class Controller {
    public function view($view, $data = []) {
        extract($data);
        $viewFile = APP_PATH . '/Views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            die("View {$view} not found!");
        }
    }

    public function json($data, $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function redirect($url) {
        header("Location: " . base_url($url));
        exit;
    }

    protected function getPostData() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // For application/json
            $contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
            if (str_starts_with(strtolower($contentType), 'application/json')) {
                $content = trim(file_get_contents("php://input"));
                $decoded = json_decode($content, true);
                return is_array($decoded) ? $decoded : [];
            }
            return $_POST;
        }
        return [];
    }

    protected function requirePost(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->json(['status' => 'error', 'message' => 'Method not allowed'], 405);
        }
    }

    protected function requireApiRole(array $allowedRoles): void {
        if (empty($_SESSION['user_id'])) {
            $this->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $role = strtolower((string)($_SESSION['role'] ?? ''));
        if (!in_array($role, $allowedRoles, true)) {
            $this->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }
    }

    protected function requireApiCsrf(): void {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!verify_csrf_token($token)) {
            $this->json(['status' => 'error', 'message' => 'Token CSRF tidak valid.'], 403);
        }
    }
}
