<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Dashboard Admin') ?> - <?= esc(business_app_name()) ?></title>
    <link rel="icon" href="<?= asset('img/logo.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=10">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>?v=11">
</head>
<body>

<?php
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $isActive = static fn(string $path): string => str_contains($requestPath, $path) ? 'active' : '';
    $userName = $_SESSION['full_name'] ?? 'Admin';
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand-lockup">
                <img src="<?= asset('img/logo.png') ?>" alt="Logo <?= esc(business_name()) ?>">
                <div class="brand-copy">
                    <strong><?= esc(business_name()) ?></strong>
                    <span>Admin Panel</span>
                </div>
            </div>
            <button type="button" class="btn-close-sidebar d-md-none" onclick="toggleSidebar()" aria-label="Tutup menu">&times;</button>
        </div>
        <nav class="sidebar-nav">
            <span class="nav-section-label">Ringkasan</span>
            <a href="<?= base_url('admin/dashboard') ?>" class="nav-item <?= $isActive('admin/dashboard') ?>">Dashboard</a>
            <span class="nav-section-label">Operasional</span>
            <a href="<?= base_url('admin/categories') ?>" class="nav-item <?= $isActive('admin/categories') ?>">Kategori</a>
            <a href="<?= base_url('admin/menus') ?>" class="nav-item <?= $isActive('admin/menus') ?>">Menu</a>
            <a href="<?= base_url('admin/stocks') ?>" class="nav-item <?= $isActive('admin/stocks') ?>">Stok</a>
            <a href="<?= base_url('admin/tables') ?>" class="nav-item <?= $isActive('admin/tables') ?>">Meja & QR</a>
            <span class="nav-section-label">Analitik</span>
            <a href="<?= base_url('pos/history') ?>" class="nav-item <?= $isActive('pos/history') ?>">Transaksi</a>
            <a href="<?= base_url('admin/reports') ?>" class="nav-item <?= $isActive('admin/reports') ?>">Laporan</a>
            <a href="<?= base_url('admin/users') ?>" class="nav-item <?= $isActive('admin/users') ?>">Pengguna</a>
            <a href="<?= base_url('admin/settings') ?>" class="nav-item <?= $isActive('admin/settings') ?>">Pengaturan Bisnis</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-avatar"><?= esc(substr($userName, 0, 1)) ?></span>
                <div>
                    <strong><?= esc($userName) ?></strong>
                    <small><?= esc(ucfirst($_SESSION['role'] ?? '')) ?></small>
                </div>
            </div>
            <a href="<?= base_url('auth/logout') ?>" class="btn btn-danger w-100 mt-2">Keluar</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header Mobile -->
        <header class="top-header">
            <button type="button" class="btn-menu" onclick="toggleSidebar()" aria-label="Buka menu">&#9776;</button>
            <div class="header-title">
                <h3><?= esc($title ?? 'Dashboard') ?></h3>
                <small><?= date('d M Y') ?> &middot; Operasional <?= esc(business_name()) ?></small>
            </div>
            <div class="header-actions">
                <a href="<?= base_url('pos') ?>" class="btn btn-primary" target="_blank" rel="noopener">Mode Kasir</a>
            </div>
        </header>

        <!-- Page Content -->
        <div class="page-container">
            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?= esc($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= esc($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php require_once APP_PATH . '/Views/' . $content . '.php'; ?>
        </div>
    </main>
    
    <!-- Overlay for mobile sidebar -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
        document.getElementById('sidebarOverlay').classList.toggle('active');
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && document.getElementById('sidebar').classList.contains('active')) {
            toggleSidebar();
        }
    });
</script>
</body>
</html>
