<?php
$completedCount = 0;
$cancelledCount = 0;
$paidRevenue = 0;
foreach ($orders as $order) {
    if ($order['status'] === 'Selesai') $completedCount++;
    if ($order['status'] === 'Dibatalkan') $cancelledCount++;
    if ($order['status'] === 'Selesai' && $order['payment_status'] === 'Lunas') {
        $paidRevenue += (float)$order['total_amount'];
    }
}
?>

<div class="pos-page pos-history-page">
    <div class="pos-page-header history-page-header">
        <div>
            <h2>Riwayat hari ini</h2>
            <span class="text-secondary">Transaksi selesai dan dibatalkan pada hari berjalan.</span>
        </div>
        <label class="order-search history-search">
            <span aria-hidden="true"></span>
            <input type="search" id="historySearch" class="form-control" placeholder="Cari transaksi" autocomplete="off">
        </label>
    </div>

    <section class="history-summary" aria-label="Ringkasan transaksi">
        <div><span>Transaksi selesai</span><strong><?= number_format($completedCount) ?></strong></div>
        <div><span>Dibatalkan</span><strong><?= number_format($cancelledCount) ?></strong></div>
        <div class="history-revenue"><span>Pendapatan lunas</span><strong><?= format_rupiah($paidRevenue) ?></strong></div>
    </section>

    <section class="history-panel">
        <div class="history-filter-row">
            <button type="button" class="history-filter active" onclick="filterHistory('all', this)">Semua</button>
            <button type="button" class="history-filter" onclick="filterHistory('Selesai', this)">Selesai</button>
            <button type="button" class="history-filter" onclick="filterHistory('Dibatalkan', this)">Dibatalkan</button>
        </div>

        <div class="table-responsive">
            <table class="table history-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>No. Order</th>
                        <th>Sumber</th>
                        <th>Meja/Tipe</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="historyRows">
                    <?php foreach($orders as $o): ?>
                        <?php $historySearch = strtolower(implode(' ', [$o['order_number'], $o['source'], $o['order_type'], $o['table_name'] ?? '', $o['payment_status'], $o['status']])); ?>
                        <tr data-status="<?= esc($o['status']) ?>" data-search="<?= esc($historySearch) ?>">
                            <td><span class="history-time"><?= date('H:i', strtotime($o['created_at'])) ?></span></td>
                            <td><strong><?= esc($o['order_number']) ?></strong></td>
                            <td><span class="source-chip"><?= esc($o['source']) ?></span></td>
                            <td><?= esc($o['table_name'] ?: $o['order_type']) ?></td>
                            <td><strong><?= format_rupiah($o['total_amount']) ?></strong></td>
                            <td><?= esc($o['payment_status']) ?></td>
                            <td>
                                <span class="badge <?= $o['status'] === 'Selesai' ? 'badge-success' : 'badge-danger' ?>"><?= esc($o['status']) ?></span>
                            </td>
                            <td><a class="btn btn-secondary btn-sm" href="<?= base_url('pos/detail/' . $o['id']) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="orders-empty compact" id="historyEmpty" <?= empty($orders) ? '' : 'hidden' ?>>
            <strong><?= empty($orders) ? 'Belum ada riwayat transaksi hari ini' : 'Transaksi tidak ditemukan' ?></strong>
            <p><?= empty($orders) ? 'Riwayat akan muncul setelah pesanan selesai atau dibatalkan.' : 'Coba kata pencarian atau filter lainnya.' ?></p>
        </div>
    </section>
</div>

<script>
    let activeHistoryFilter = 'all';

    function filterHistory(filter, button) {
        activeHistoryFilter = filter;
        document.querySelectorAll('.history-filter').forEach(item => item.classList.remove('active'));
        button.classList.add('active');
        applyHistoryFilters();
    }

    function applyHistoryFilters() {
        const term = (document.getElementById('historySearch')?.value || '').toLowerCase().trim();
        let visible = 0;
        document.querySelectorAll('#historyRows tr').forEach(row => {
            const matchesStatus = activeHistoryFilter === 'all' || row.dataset.status === activeHistoryFilter;
            const matchesSearch = (row.dataset.search || '').includes(term);
            row.hidden = !(matchesStatus && matchesSearch);
            if (!row.hidden) visible++;
        });
        const empty = document.getElementById('historyEmpty');
        if (empty) empty.hidden = visible > 0;
    }

    document.getElementById('historySearch')?.addEventListener('input', applyHistoryFilters);
</script>
