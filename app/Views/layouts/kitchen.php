<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Kitchen Display') ?> - <?= esc(business_name()) ?></title>
    <link rel="icon" href="<?= asset('img/logo.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=10">
    <link rel="stylesheet" href="<?= asset('css/kitchen.css') ?>?v=10">
</head>
<body>

    <header class="kds-header">
        <div class="kds-brand">
            <img src="<?= asset('img/logo.png') ?>" alt="Logo <?= esc(business_name()) ?>">
            <div>
                <h1>Antrean Dapur</h1>
                <span>Terhubung &middot; diperbarui otomatis</span>
            </div>
        </div>
        <div class="kds-header-actions">
            <time id="timeDisplay" class="kds-clock">00:00</time>
            <a href="<?= base_url('auth/logout') ?>" class="btn btn-secondary btn-sm">Keluar</a>
        </div>
    </header>

    <script>
        const baseUrl = '<?= base_url() ?>';
        const csrfToken = <?= json_encode(csrf_token()) ?>;
    </script>

    <main class="kds-main">
        <?php require_once APP_PATH . '/Views/' . $content . '.php'; ?>
    </main>

    <script>
        function updateTime() {
            const now = new Date();
            const h = String(now.getHours()).padStart(2, '0');
            const m = String(now.getMinutes()).padStart(2, '0');
            document.getElementById('timeDisplay').innerText = `${h}:${m}`;
        }

        setInterval(updateTime, 1000);
        updateTime();
    </script>
</body>
</html>
