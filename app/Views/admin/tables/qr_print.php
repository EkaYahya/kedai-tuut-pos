<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak QR Meja <?= esc($table['name']) ?></title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=10">
    <style>
        body {
            background-color: #fff;
            color: #000;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            font-family: 'Arial', sans-serif;
        }
        .qr-card {
            text-align: center;
            border: 2px solid #000;
            padding: 3rem;
            border-radius: 16px;
            max-width: 400px;
            width: 100%;
        }
        .qr-card h1 {
            margin: 0 0 1rem 0;
            font-size: 32px;
            color: #000;
        }
        .qr-card h2 {
            margin: 0 0 2rem 0;
            font-size: 24px;
            color: #333;
        }
        .qr-image {
            width: 100%;
            max-width: 300px;
            height: auto;
            margin-bottom: 2rem;
        }
        .qr-footer {
            font-size: 18px;
            font-weight: bold;
        }
        
        @media print {
            body { background: #fff; }
            .qr-card { border: none; padding: 0; max-width: 100%; }
            @page { margin: 0; }
        }
        .btn-print {
            position: fixed;
            top: 20px;
            right: 20px;
        }
        @media print {
            .btn-print { display: none; }
        }
    </style>
</head>
<body>

<button class="btn btn-primary btn-print" onclick="window.print()">Cetak</button>

<div class="qr-card">
    <h1><?= esc(business_name()) ?></h1>
    <h2><?= esc($table['name']) ?></h2>
    
    <img src="<?= $qrcode ?>" alt="QR Code <?= esc($table['name']) ?>" class="qr-image">
    
    <div class="qr-footer">
        Scan untuk Pesan<br>
        <span style="font-size: 14px; font-weight: normal;">Pesan langsung dari meja Anda</span>
    </div>
</div>

</body>
</html>
