<div class="pos-page">
    <div class="pos-page-header">
        <div>
            <h2>Detail pesanan</h2>
            <span class="text-secondary"><?= esc($order['order_number']) ?></span>
        </div>
        <a href="<?= base_url('pos/orders') ?>" class="btn btn-secondary">Kembali</a>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card">
                <h4 class="mb-3">Informasi Pesanan</h4>
                <table class="table table-sm">
                    <tr>
                        <td class="text-secondary" style="width: 40%;">Waktu</td>
                        <td><strong><?= date('d M Y H:i', strtotime($order['created_at'])) ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-secondary">Tipe</td>
                        <td><strong><?= esc($order['order_type']) ?></strong> <?= $order['table_name'] ? '('.esc($order['table_name']).')' : '' ?></td>
                    </tr>
                    <tr>
                        <td class="text-secondary">Pemesan</td>
                        <td><strong><?= esc($order['customer_name'] ?: '-') ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-secondary">Total Tagihan</td>
                        <td><strong style="font-size: 18px; color: var(--navy-900);"><?= format_rupiah($order['total_amount']) ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-secondary">Pembayaran</td>
                        <td>
                            <?php 
                                $pBadge = 'badge-secondary';
                                if($order['payment_status'] == 'Lunas') $pBadge = 'badge-success';
                                elseif($order['payment_status'] == 'Menunggu Konfirmasi') $pBadge = 'badge-warning';
                                else $pBadge = 'badge-danger';
                            ?>
                            <span class="badge <?= $pBadge ?>"><?= esc($order['payment_status']) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-secondary">Status Dapur</td>
                        <td>
                            <strong style="color: var(--navy-700);"><?= esc($order['status']) ?></strong>
                        </td>
                    </tr>
                </table>

                <div class="d-flex mt-4" style="gap: 10px;">
                    <?php if($order['payment_status'] != 'Lunas' && !in_array($order['status'], ['Dibatalkan', 'Ditolak'], true)): ?>
                        <button class="btn btn-success flex-1" onclick="updatePayment(<?= $order['id'] ?>)">Tandai Lunas</button>
                    <?php endif; ?>
                    
                    <?php if($order['status'] == 'Baru'): ?>
                        <button class="btn btn-primary flex-1" onclick="updateOrderStatus(<?= $order['id'] ?>, 'Diterima')">Terima Pesanan</button>
                    <?php elseif($order['status'] == 'Diterima' || $order['status'] == 'Siap Disajikan'): ?>
                        <button class="btn btn-primary flex-1" onclick="updateOrderStatus(<?= $order['id'] ?>, 'Selesai')">Selesaikan</button>
                    <?php endif; ?>

                    <?php if($order['status'] != 'Selesai' && $order['status'] != 'Dibatalkan'): ?>
                        <button class="btn btn-danger flex-1" onclick="updateOrderStatus(<?= $order['id'] ?>, 'Dibatalkan')">Batalkan</button>
                    <?php endif; ?>

                    <a href="<?= base_url('pos/print_receipt/'.$order['order_number']) ?>" target="_blank" class="btn btn-secondary flex-1 text-center">Cetak Struk</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card">
                <h4 class="mb-3">Item Pesanan</h4>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-center">Qty</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($item['product_name_snapshot']) ?></strong>
                                    
                                    <?php if(!empty($item['options'])): ?>
                                        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">
                                            <?php foreach($item['options'] as $opt): ?>
                                                - <?= esc($opt['option_name_snapshot']) ?>: <?= esc($opt['value_name_snapshot']) ?><br>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if($item['item_note']): ?>
                                        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">Catatan: <?= esc($item['item_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">x<?= esc($item['quantity']) ?></td>
                                <td class="text-right"><?= format_rupiah($item['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-right">Total</th>
                                <th class="text-right" style="font-size: 18px; color: var(--navy-900);"><?= format_rupiah($order['total_amount']) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function updateOrderStatus(id, status) {
        if(confirm('Ubah status menjadi ' + status + '?')) {
            fetch(baseUrl + '/api/pos/update_status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({id: id, status: status})
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') location.reload();
                else alert(data.message);
            });
        }
    }

    function updatePayment(id) {
        if(confirm('Tandai pesanan ini LUNAS?')) {
            fetch(baseUrl + '/api/pos/update_payment', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({id: id, payment_status: 'Lunas'})
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') location.reload();
                else alert(data.message);
            });
        }
    }
</script>
