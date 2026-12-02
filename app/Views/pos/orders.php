<?php
$orderCounts = [
    'all' => count($orders),
    'Baru' => 0,
    'process' => 0,
    'Siap Disajikan' => 0,
];

foreach ($orders as $order) {
    if ($order['status'] === 'Baru') $orderCounts['Baru']++;
    if (in_array($order['status'], ['Diterima', 'Sedang Dibuat'], true)) $orderCounts['process']++;
    if ($order['status'] === 'Siap Disajikan') $orderCounts['Siap Disajikan']++;
}
?>

<div class="pos-page pos-orders-page">
    <div class="pos-page-header orders-page-header">
        <div>
            <h2>Pesanan aktif</h2>
            <span class="text-secondary">Pantau pesanan QR dan kasir dalam satu antrean.</span>
        </div>
        <button type="button" class="btn btn-secondary" onclick="location.reload()">Perbarui data</button>
    </div>

    <section class="order-controls" aria-label="Filter pesanan">
        <div class="order-tabs" role="tablist">
            <button type="button" class="order-tab active" data-order-filter="all" onclick="filterOrders('all', this)">
                Semua <span><?= $orderCounts['all'] ?></span>
            </button>
            <button type="button" class="order-tab" data-order-filter="Baru" onclick="filterOrders('Baru', this)">
                Baru <span><?= $orderCounts['Baru'] ?></span>
            </button>
            <button type="button" class="order-tab" data-order-filter="process" onclick="filterOrders('process', this)">
                Diproses <span><?= $orderCounts['process'] ?></span>
            </button>
            <button type="button" class="order-tab" data-order-filter="Siap Disajikan" onclick="filterOrders('Siap Disajikan', this)">
                Siap <span><?= $orderCounts['Siap Disajikan'] ?></span>
            </button>
        </div>
        <label class="order-search">
            <span aria-hidden="true"></span>
            <input type="search" id="orderSearch" class="form-control" placeholder="Cari nomor, meja, atau pemesan" autocomplete="off">
        </label>
    </section>

    <div class="order-grid" id="activeOrderGrid">
        <?php if(!empty($orders)): ?>
            <?php foreach($orders as $o): ?>
                <?php
                    $isProcessing = in_array($o['status'], ['Diterima', 'Sedang Dibuat'], true);
                    $statusClass = $o['status'] === 'Baru'
                        ? 'is-new'
                        : ($o['status'] === 'Siap Disajikan' ? 'is-ready' : 'is-process');
                    $searchText = strtolower(implode(' ', [
                        $o['order_number'],
                        $o['table_name'] ?? '',
                        $o['customer_name'] ?? '',
                        $o['order_type'],
                        $o['source'],
                    ]));
                    $orderLabel = $o['table_name'] ?: ($o['order_type'] === 'Takeaway' ? 'TA' : strtoupper($o['source']));
                ?>
                <article class="order-card <?= $statusClass ?>"
                         data-status="<?= esc($o['status']) ?>"
                         data-process="<?= $isProcessing ? '1' : '0' ?>"
                         data-search="<?= esc($searchText) ?>">
                    <header class="order-card-header">
                        <span class="order-avatar"><?= esc(substr($orderLabel, 0, 3)) ?></span>
                        <div class="order-identity">
                            <strong><?= esc($o['table_name'] ?: $o['order_type']) ?></strong>
                            <span><?= esc($o['order_number']) ?> &middot; <?= esc($o['source']) ?></span>
                        </div>
                        <span class="order-status-chip"><?= esc($o['status']) ?></span>
                    </header>

                    <div class="order-card-meta">
                        <span><?= date('d M Y', strtotime($o['created_at'])) ?></span>
                        <strong><?= date('H:i', strtotime($o['created_at'])) ?></strong>
                    </div>

                    <dl class="order-card-details">
                        <div><dt>Tipe pesanan</dt><dd><?= esc($o['order_type']) ?></dd></div>
                        <div><dt>Pemesan</dt><dd><?= esc($o['customer_name'] ?: '-') ?></dd></div>
                        <div>
                            <dt>Pembayaran</dt>
                            <dd>
                                <?php
                                    $paymentClass = $o['payment_status'] === 'Lunas'
                                        ? 'badge-success'
                                        : ($o['payment_status'] === 'Menunggu Konfirmasi' ? 'badge-warning' : 'badge-danger');
                                ?>
                                <span class="badge <?= $paymentClass ?>"><?= esc($o['payment_status']) ?></span>
                            </dd>
                        </div>
                    </dl>

                    <div class="order-card-total">
                        <span>Total</span>
                        <strong><?= format_rupiah($o['total_amount']) ?></strong>
                    </div>

                    <footer class="order-card-actions">
                        <a href="<?= base_url('pos/detail/'.$o['id']) ?>" class="btn btn-secondary btn-sm">Detail</a>

                        <?php if($o['status'] == 'Baru'): ?>
                            <button type="button" class="btn btn-primary btn-sm" onclick="updateOrderStatus(<?= $o['id'] ?>, 'Diterima')">Terima</button>
                        <?php elseif($o['status'] == 'Diterima' || $o['status'] == 'Siap Disajikan'): ?>
                            <button type="button" class="btn btn-primary btn-sm" onclick="updateOrderStatus(<?= $o['id'] ?>, 'Selesai')">Selesaikan</button>
                        <?php endif; ?>

                        <?php if($o['payment_status'] == 'Menunggu Konfirmasi' || $o['payment_status'] == 'Belum Dibayar'): ?>
                            <button type="button" class="btn btn-success btn-sm" onclick="updatePayment(<?= $o['id'] ?>)">Lunasi</button>
                        <?php endif; ?>

                        <button type="button" class="order-more-action" onclick="updateOrderStatus(<?= $o['id'] ?>, 'Dibatalkan')" aria-label="Batalkan pesanan">Batalkan</button>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="orders-empty" id="ordersEmpty" <?= empty($orders) ? '' : 'hidden' ?>>
        <span aria-hidden="true">&#10003;</span>
        <strong><?= empty($orders) ? 'Belum ada pesanan aktif' : 'Pesanan tidak ditemukan' ?></strong>
        <p><?= empty($orders) ? 'Pesanan baru dari kasir atau QR akan muncul di halaman ini.' : 'Coba ubah filter atau kata pencarian.' ?></p>
    </div>
</div>

<script>
    let activeOrderFilter = 'all';

    function filterOrders(filter, button) {
        activeOrderFilter = filter;
        document.querySelectorAll('.order-tab').forEach(tab => tab.classList.remove('active'));
        button.classList.add('active');
        applyOrderFilters();
    }

    function applyOrderFilters() {
        const term = (document.getElementById('orderSearch')?.value || '').toLowerCase().trim();
        let visible = 0;

        document.querySelectorAll('.order-card').forEach(card => {
            const statusMatches = activeOrderFilter === 'all'
                || card.dataset.status === activeOrderFilter
                || (activeOrderFilter === 'process' && card.dataset.process === '1');
            const searchMatches = (card.dataset.search || '').includes(term);
            card.hidden = !(statusMatches && searchMatches);
            if (!card.hidden) visible++;
        });

        const empty = document.getElementById('ordersEmpty');
        if (empty) empty.hidden = visible > 0;
    }

    document.getElementById('orderSearch')?.addEventListener('input', applyOrderFilters);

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
