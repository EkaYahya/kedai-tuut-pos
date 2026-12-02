<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - <?= esc($order['order_number']) ?></title>
    <style>
        @page {
            margin: 0;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            margin: 0;
            padding: 10px;
            width: 58mm; /* standard 58mm thermal printer width */
        }
        h2, h3, h4, p {
            margin: 0;
            padding: 0;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .divider {
            border-bottom: 1px dashed #000;
            margin: 5px 0;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        .item-name {
            width: 100%;
        }
        .item-details {
            display: flex;
            justify-content: space-between;
            padding-left: 10px;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="no-print" style="margin-bottom: 15px;">
    <button onclick="window.print()">Cetak</button>
    <button onclick="window.close()">Tutup</button>
</div>

<div class="text-center">
    <h2><?= esc(business_name()) ?></h2>
    <?php if (business_setting('store_address') !== ''): ?>
        <p><?= esc(business_setting('store_address')) ?></p>
    <?php endif; ?>
    <?php if (business_setting('store_phone') !== ''): ?>
        <p>Telp: <?= esc(business_setting('store_phone')) ?></p>
    <?php endif; ?>
</div>

<div class="divider"></div>

<p>No: <?= esc($order['order_number']) ?></p>
<p>Wkt: <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
<p>Ksr: <?= esc($order['cashier_name'] ?? 'System') ?></p>
<p>Tipe: <?= esc($order['order_type']) ?> <?= $order['table_name'] ? '('.esc($order['table_name']).')' : '' ?></p>
<p>Plg: <?= esc($order['customer_name'] ?: '-') ?></p>

<div class="divider"></div>

<?php foreach($items as $item): ?>
    <div class="item-name"><?= esc($item['product_name_snapshot']) ?></div>
    
    <?php if(!empty($item['options'])): ?>
        <div style="font-size: 10px; padding-left: 10px;">
            <?php foreach($item['options'] as $opt): ?>
                - <?= esc($opt['option_name_snapshot']) ?>: <?= esc($opt['value_name_snapshot']) ?><br>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div class="item-details">
        <span><?= $item['quantity'] ?> x <?= number_format($item['price_snapshot'], 0, ',', '.') ?></span>
        <span><?= number_format($item['subtotal'], 0, ',', '.') ?></span>
    </div>
<?php endforeach; ?>

<div class="divider"></div>

<div class="item-row">
    <strong>Total:</strong>
    <strong><?= format_rupiah($order['total_amount']) ?></strong>
</div>

<?php if($payment): ?>
<div class="item-row">
    <span>Tunai:</span>
    <span><?= number_format($payment['amount_received'], 0, ',', '.') ?></span>
</div>
<div class="item-row">
    <span>Kembali:</span>
    <span><?= number_format($payment['amount_change'], 0, ',', '.') ?></span>
</div>
<div class="item-row">
    <span>Metode:</span>
    <span><?= esc($payment['payment_method']) ?></span>
</div>
<?php endif; ?>

<div class="divider"></div>
<div class="text-center" style="margin-top: 10px;">
    <p><?= esc(business_setting('receipt_footer', 'Terima kasih. Silakan datang kembali.')) ?></p>
</div>

<script>
    window.onload = function() {
        window.print();
    }
</script>

</body>
</html>
