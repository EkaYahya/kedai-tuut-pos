<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= esc($title ?? 'Menu') ?> - <?= esc(business_name()) ?></title>
    <link rel="icon" href="<?= asset('img/logo.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=10">
    <link rel="stylesheet" href="<?= asset('css/customer.css') ?>?v=10">
    <link rel="manifest" href="<?= base_url('manifest.php') ?>">
    <meta name="theme-color" content="#ffffff">
</head>
<?php $isMenuPage = ($content ?? '') === 'customer/menu'; ?>
<body class="<?= $isMenuPage ? 'customer-menu-page' : 'customer-status-page' ?>">

    <header class="customer-header">
        <div class="customer-header-inner">
            <div class="customer-brand-row">
                <div class="customer-brand">
                    <img class="customer-logo" src="<?= asset('img/logo.png') ?>" alt="Logo <?= esc(business_name()) ?>">
                    <div>
                        <h1><?= esc(business_name()) ?></h1>
                        <span class="customer-table"><?= esc($table['name'] ?? 'Takeaway') ?></span>
                    </div>
                </div>
                <span class="open-pill">BUKA</span>
            </div>

            <?php if ($isMenuPage): ?>
                <div class="search-bar">
                    <input type="search" id="searchMenu" class="form-control" placeholder="Cari makanan atau minuman..." autocomplete="off" aria-label="Cari menu">
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="customer-main">
        <?php require_once APP_PATH . '/Views/' . $content . '.php'; ?>
    </main>

    <!-- Floating Cart Button -->
    <?php if ($isMenuPage): ?>
        <button type="button" class="floating-cart-btn" onclick="openCart()" id="cartToggleBtn" style="display: none;" aria-label="Buka keranjang">
            <span class="d-flex justify-content-between align-items-center w-100">
                <span><span id="cartItemCount">0</span> item</span>
                <span id="cartTotalDisplay">Rp 0</span>
            </span>
        </button>
    <?php endif; ?>

    <script>
        const baseUrl = '<?= base_url() ?>';
        const tableId = <?= json_encode($table['id'] ?? null) ?>;
        const tableCode = <?= json_encode($table['table_code'] ?? '') ?>;
        const tableToken = <?= json_encode($table_token ?? '') ?>;
        const csrfToken = <?= json_encode(csrf_token()) ?>;

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register(baseUrl + '/sw.js').then(registration => {
                    console.log('SW registered: ', registration);
                }).catch(registrationError => {
                    console.log('SW registration failed: ', registrationError);
                });
            });
        }
    </script>
    <?php if ($isMenuPage): ?>
        <script src="<?= asset('js/cart.js') ?>?v=9"></script>
    <?php endif; ?>

</body>
</html>
