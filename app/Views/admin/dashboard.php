<div class="stats-grid">
    <div class="stat-card">
        <h4>Penjualan Hari Ini</h4>
        <div class="stat-value"><?= format_rupiah($today_sales ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <h4>Transaksi Hari Ini</h4>
        <div class="stat-value"><?= number_format($today_transactions ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <h4>Pesanan Aktif</h4>
        <div class="stat-value"><?= number_format($active_orders ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <h4>Menunggu Pembayaran</h4>
        <div class="stat-value text-warning"><?= number_format($pending_payments ?? 0) ?></div>
    </div>
</div>

<div class="row d-flex flex-wrap">
    <div class="col card flex-1 mr-3" style="min-width: 300px; margin-right: 1rem;">
        <h4>Menu Hampir Habis</h4>
        <?php if(!empty($low_stocks)): ?>
            <table class="table mt-3">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Sisa Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($low_stocks as $ls): ?>
                    <tr>
                        <td><?= esc($ls['name']) ?></td>
                        <td><span class="badge badge-danger"><?= esc($ls['current_stock']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="mt-3 text-secondary">Semua stok menu aman.</p>
        <?php endif; ?>
    </div>

    <div class="col card flex-1" style="min-width: 300px;">
        <h4>Menu Terlaris</h4>
        <?php if(!empty($best_sellers)): ?>
            <table class="table mt-3">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Terjual</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($best_sellers as $bs): ?>
                    <tr>
                        <td><?= esc($bs['product_name_snapshot']) ?></td>
                        <td><?= esc($bs['total_qty']) ?> porsi</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="mt-3 text-secondary">Belum ada data penjualan.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Transaksi Terbaru</h4>
        <a href="<?= base_url('pos/history') ?>" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>No. Order</th>
                    <th>Tipe</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($recent_orders)): ?>
                    <?php foreach($recent_orders as $ro): ?>
                    <tr>
                        <td><?= date('H:i', strtotime($ro['created_at'])) ?></td>
                        <td><?= esc($ro['order_number']) ?></td>
                        <td><?= esc($ro['order_type']) ?></td>
                        <td><?= format_rupiah($ro['total_amount']) ?></td>
                        <td>
                            <?php 
                            $badgeClass = 'badge-primary';
                            if($ro['status'] == 'Selesai') $badgeClass = 'badge-success';
                            if($ro['status'] == 'Dibatalkan') $badgeClass = 'badge-danger';
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= esc($ro['status']) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">Belum ada transaksi hari ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
