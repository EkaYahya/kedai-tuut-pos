<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'POS Kasir') ?> - <?= esc(business_name()) ?></title>
    <link rel="icon" href="<?= asset('img/logo.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=10">
    <link rel="stylesheet" href="<?= asset('css/pos.css') ?>?v=10">
</head>
<body class="pos-body">

<?php
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $isPosHome = preg_match('#/pos/?$#', $requestPath) === 1;
    $userName = $_SESSION['full_name'] ?? 'Kasir';
    $pageHeading = $isPosHome ? 'Pilih menu' : ($title ?? 'Kasir');
?>

<div class="pos-layout">
    <aside class="pos-sidebar">
        <a href="<?= base_url('pos') ?>" class="pos-brand" aria-label="<?= esc(business_app_name()) ?>">
            <img src="<?= asset('img/logo.png') ?>" alt="">
            <div>
                <strong><?= esc(business_name()) ?></strong>
                <span>Point of Sale</span>
            </div>
        </a>

        <nav class="pos-primary-nav" aria-label="Navigasi kasir">
            <span class="pos-nav-label">Menu utama</span>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a href="<?= base_url('admin/dashboard') ?>" class="pos-nav-item pos-admin-link">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v5h-8V3zm2 2v1h4V5h-4zm-2 5h8v11h-8V10zm2 2v7h4v-7h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5z"/></svg>
                    <span>Dashboard</span>
                </a>
            <?php endif; ?>
            <a href="<?= base_url('pos') ?>" class="pos-nav-item <?= $isPosHome ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg>
                <span>Transaksi</span>
            </a>
            <a href="<?= base_url('pos/orders') ?>" class="pos-nav-item <?= str_contains($requestPath, '/pos/orders') || str_contains($requestPath, '/pos/detail') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10v3h3v15H4V6h3V3zm2 3h6V5H9v1zm-2 4v9h10v-9H7zm2 2h6v2H9v-2zm0 4h4v2H9v-2z"/></svg>
                <span>Pesanan</span>
                <span class="badge badge-danger" id="newOrderBadge" style="display:none;">0</span>
            </a>
            <a href="<?= base_url('pos/history') ?>" class="pos-nav-item <?= str_contains($requestPath, '/pos/history') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 1-8.5 6H1l3.5-4L8 9H5.6A7 7 0 1 0 12 5v3l4 3-1.2 1.6L10 9V3h2z"/></svg>
                <span>Riwayat</span>
            </a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <span class="pos-nav-label">Pengelolaan</span>
                <a href="<?= base_url('admin/menus') ?>" class="pos-nav-item pos-admin-link">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm0 2v14h14V5H5zm2 2h5v5H7V7zm7 0h3v2h-3V7zm0 4h3v2h-3v-2zM7 15h10v2H7v-2z"/></svg>
                    <span>Menu</span>
                </a>
                <a href="<?= base_url('admin/tables') ?>" class="pos-nav-item pos-admin-link">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v5H4V4zm2 2v1h12V6H6zm-1 5h2v9H5v-9zm12 0h2v9h-2v-9zM8 13h8v2H8v-2z"/></svg>
                    <span>Meja &amp; QR</span>
                </a>
                <a href="<?= base_url('admin/reports') ?>" class="pos-nav-item pos-admin-link">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16v18H4V3zm2 2v14h12V5H6zm2 9h2v3H8v-3zm3-4h2v7h-2v-7zm3-3h2v10h-2V7z"/></svg>
                    <span>Laporan</span>
                </a>
                <a href="<?= base_url('admin/settings') ?>" class="pos-nav-item pos-admin-link">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.4 13a7.8 7.8 0 0 0 0-2l2-1.5-2-3.4-2.4 1a7.6 7.6 0 0 0-1.7-1L15 3.5h-4L10.7 6A7.6 7.6 0 0 0 9 7L6.6 6l-2 3.4 2 1.5a7.8 7.8 0 0 0 0 2l-2 1.5 2 3.4 2.4-1a7.6 7.6 0 0 0 1.7 1l.3 2.6h4l.3-2.6a7.6 7.6 0 0 0 1.7-1l2.4 1 2-3.4-2-1.5zM13 18.5h-2l-.2-2.1-.7-.3a5.7 5.7 0 0 1-1.8-1l-.6-.5-2 .8-1-1.7 1.7-1.3-.1-.7a5.8 5.8 0 0 1 0-2.1l.1-.7-1.7-1.3 1-1.7 2 .8.6-.5a5.7 5.7 0 0 1 1.8-1l.7-.3.2-2.1h2l.2 2.1.7.3a5.7 5.7 0 0 1 1.8 1l.6.5 2-.8 1 1.7-1.7 1.3.1.7a5.8 5.8 0 0 1 0 2.1l-.1.7 1.7 1.3-1 1.7-2-.8-.6.5a5.7 5.7 0 0 1-1.8 1l-.7.3-.2 2.1zM12 9a3 3 0 1 1 0 6 3 3 0 0 1 0-6zm0 2a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/></svg>
                    <span>Pengaturan</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="pos-sidebar-footer">
            <div class="pos-user">
                <span class="pos-user-avatar"><?= esc(substr($userName, 0, 1)) ?></span>
                <div>
                    <strong><?= esc($userName) ?></strong>
                    <span><?= esc(ucfirst($_SESSION['role'] ?? 'kasir')) ?></span>
                </div>
            </div>
            <a href="<?= base_url('auth/logout') ?>" class="pos-logout">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h9v2H6v14h7v2H4V3zm11.6 4.4L20.2 12l-4.6 4.6-1.4-1.4 2.2-2.2H9v-2h7.4l-2.2-2.2 1.4-1.4z"/></svg>
                Keluar
            </a>
        </div>
    </aside>

    <section class="pos-workspace">
        <header class="pos-workspace-header">
            <div>
                <h1><?= esc($pageHeading) ?></h1>
                <span class="pos-online"><i></i> Sistem online</span>
            </div>
            <time datetime="<?= date('Y-m-d') ?>"><?= date('d M Y') ?></time>
        </header>

        <main class="pos-main">
            <?php require_once APP_PATH . '/Views/' . $content . '.php'; ?>
        </main>
    </section>
</div>

<script>
    const baseUrl = '<?= base_url() ?>';
    const csrfToken = <?= json_encode(csrf_token()) ?>;

    setInterval(() => {
        fetch(baseUrl + '/api/pos/check_new_orders')
            .then(res => res.json())
            .then(data => {
                const badge = document.getElementById('newOrderBadge');
                if (!badge) return;
                if (data.count > 0) {
                    badge.innerText = data.count;
                    badge.style.display = 'inline-flex';
                } else {
                    badge.style.display = 'none';
                }
            })
            .catch(() => {});
    }, 5000);
</script>

</body>
</html>
