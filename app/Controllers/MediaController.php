<?php

namespace app\Controllers;

use app\Core\Controller;

class MediaController extends Controller {
    public function menu($filename = null): void {
        if (!$filename || basename($filename) !== $filename) {
            $this->notFound();
        }

        $this->serveImage(STORAGE_PATH . '/uploads/menus/' . $filename);
    }

    public function qris(): void {
        $this->serveImage(STORAGE_PATH . '/qris/qris-statis-tuut.png');
    }

    private function serveImage(string $path): void {
        if (!is_file($path) || !is_readable($path)) {
            $this->notFound();
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $this->notFound();
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    private function notFound(): void {
        http_response_code(404);
        exit('Media tidak ditemukan.');
    }
}
