<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Middleware\AuthMiddleware;
use app\Core\Database;

class KitchenController extends Controller {

    public function __construct() {
        AuthMiddleware::checkRole(['admin', 'dapur']);
    }

    public function index() {
        $data = [
            'title' => 'Kitchen Display System',
            'content' => 'kitchen/index'
        ];
        $this->view('layouts/kitchen', $data);
    }
}
