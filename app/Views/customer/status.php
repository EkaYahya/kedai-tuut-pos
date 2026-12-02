<div class="card text-center order-success-card" style="margin-top: 1rem;">
    <h3>Pesanan berhasil dibuat</h3>
    <p class="text-secondary">Nomor pesanan<br><strong style="color: var(--navy-950); font-size: 18px;"><?= esc($order['order_number']) ?></strong></p>
    <div style="font-size: 24px; font-weight: bold; margin: 10px 0; color: var(--navy-700);">
        <?= format_rupiah($order['total_amount']) ?>
    </div>
    
    <?php
        $badge = 'badge-primary';
        if($order['status'] == 'Selesai') $badge = 'badge-success';
        if($order['status'] == 'Dibatalkan') $badge = 'badge-danger';
        if($order['status'] == 'Sedang Dibuat') $badge = 'badge-warning';
    ?>
    <p style="margin-bottom:0;">Status <span class="badge <?= $badge ?>"><?= esc($order['status']) ?></span></p>
</div>

<?php if($order['payment_status'] == 'Menunggu Konfirmasi'): ?>
    <!-- If QRIS payment is selected -->
    <div class="card mt-3 text-center">
        <h4>Pembayaran QRIS</h4>
        <p class="text-secondary" style="font-size: 12px;">Pindai QR berikut dengan aplikasi pembayaran Anda.</p>
        
        <!-- Assuming we have a static QRIS image set in settings, fallback to a placeholder -->
        <div class="qris-box d-flex align-items-center justify-content-center">
            <img src="<?= base_url('media/qris') ?>" alt="QRIS" style="max-width: 100%; max-height: 100%;">
        </div>
        
        <p><strong>Atas Nama: <?= esc(business_name()) ?></strong></p>
        
        <p style="font-size: 12px; color: var(--text-secondary); margin-bottom:0;">Pembayaran akan diperiksa oleh kasir. Halaman ini otomatis diperbarui saat status berubah.</p>
    </div>
<?php elseif($order['payment_status'] == 'Belum Dibayar'): ?>
    <div class="card mt-3 text-center">
        <h4>Bayar Tunai di Kasir</h4>
        <p class="text-secondary">Silakan menuju kasir untuk melakukan pembayaran sebesar <strong><?= format_rupiah($order['total_amount']) ?></strong>.</p>
    </div>
<?php else: ?>
    <div class="card mt-3 text-center">
        <h4>Status Pembayaran: <span class="text-success"><?= esc($order['payment_status']) ?></span></h4>
    </div>
<?php endif; ?>

<div class="card mt-3">
    <h4>Detail Item</h4>
    <div style="border-top: 1px dashed var(--border); margin: 10px 0;"></div>
    <?php foreach($items as $item): ?>
    <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 14px;">
        <div>
            <strong><?= esc($item['product_name_snapshot']) ?></strong> x<?= esc($item['quantity']) ?>
            
            <?php if(!empty($item['options'])): ?>
                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">
                    <?php foreach($item['options'] as $opt): ?>
                        - <?= esc($opt['option_name_snapshot']) ?>: <?= esc($opt['value_name_snapshot']) ?><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if($item['item_note']): ?>
                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">Catatan: <?= esc($item['item_note']) ?></div>
            <?php endif; ?>
        </div>
        <div>
            <?= format_rupiah($item['subtotal']) ?>
        </div>
    </div>
    <?php endforeach; ?>
    <div style="border-top: 1px dashed var(--border); margin: 10px 0;"></div>
    <div class="d-flex justify-content-between align-items-center" style="font-size: 16px; font-weight: bold;">
        <span>Total</span>
        <span><?= format_rupiah($order['total_amount']) ?></span>
    </div>
</div>

<div class="text-center mt-4">
    <button type="button" class="btn btn-secondary" onclick="location.reload()">Perbarui status</button>
</div>

<!-- AJAX Polling to check status changes dynamically (fallback as requested) -->
<script>
    const orderNumber = '<?= esc($order['order_number']) ?>';
    const orderAccessToken = <?= json_encode($status_token ?? '') ?>;
    const currentStatus = '<?= esc($order['status']) ?>';
    const currentPaymentStatus = '<?= esc($order['payment_status']) ?>';

    setInterval(() => {
        fetch('<?= base_url("api/order/check_status/") ?>' + orderNumber + '?token=' + encodeURIComponent(orderAccessToken))
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (data.order.status !== currentStatus || data.order.payment_status !== currentPaymentStatus) {
                        // Reload if status changed
                        window.location.reload();
                    }
                }
            });
    }, 5000);
</script>
