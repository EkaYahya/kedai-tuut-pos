<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Login') ?> - <?= esc(business_app_name()) ?></title>
    <link rel="icon" href="<?= asset('img/logo.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=10">
    <style>
        body { background: #f1f3f2; }
        .auth-wrapper {
            display: grid;
            min-height: 100vh;
            padding: 24px;
            place-items: center;
        }
        .auth-shell { width: 100%; max-width: 410px; }
        .auth-brand {
            display: flex;
            margin-bottom: 18px;
            align-items: center;
            gap: 12px;
        }
        .auth-brand img {
            width: 56px;
            height: 56px;
            object-fit: contain;
            background: #fff;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
        }
        .auth-brand strong { display: block; color: var(--navy-900); font-size: 18px; }
        .auth-brand span { color: var(--text-secondary); font-size: 12px; }
        .auth-card {
            padding: 28px;
            background: #fff;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
        }
        .auth-heading { margin-bottom: 24px; }
        .auth-heading h1 { margin-bottom: 6px; font-size: 22px; }
        .auth-heading p { margin-bottom: 0; color: var(--text-secondary); }
        .auth-footer { margin-top: 16px; color: var(--text-secondary); font-size: 12px; text-align: center; }
        @media (max-width: 480px) {
            .auth-wrapper { padding: 16px; align-items: start; }
            .auth-shell { margin-top: 7vh; }
            .auth-card { padding: 22px 18px; }
        }
    </style>
</head>
<body>

<main class="auth-wrapper">
    <div class="auth-shell">
        <div class="auth-brand">
            <img src="<?= asset('img/logo.png') ?>" alt="Logo <?= esc(business_name()) ?>">
            <div>
                <strong><?= esc(business_name()) ?></strong>
                <span>Sistem kasir dan operasional</span>
            </div>
        </div>

        <section class="auth-card">
            <div class="auth-heading">
                <h1>Masuk</h1>
                <p>Silakan masuk menggunakan akun Anda.</p>
            </div>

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
        </section>

        <div class="auth-footer"><?= esc(business_app_name()) ?></div>
    </div>
</main>

</body>
</html>
