<?php

namespace app\Controllers;

use app\Core\Controller;

class HomeController extends Controller {
    public function index() {
        if (isset($_SESSION['role'])) {
            if ($_SESSION['role'] == 'admin') $this->redirect('admin/dashboard');
            if ($_SESSION['role'] == 'kasir') $this->redirect('pos');
            if ($_SESSION['role'] == 'dapur') $this->redirect('kitchen');
        }
        $this->redirect('auth/login');
    }
}
