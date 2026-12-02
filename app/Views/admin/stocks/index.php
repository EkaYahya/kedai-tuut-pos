<div class="row d-flex flex-wrap" style="gap: 1.5rem;">
    <!-- Sisi Kiri: Form Penyesuaian -->
    <div class="col card flex-1" style="min-width: 300px; flex: 1;">
        <h4>Penyesuaian Stok Cepat</h4>
        <form action="<?= base_url('admin/stocks/adjust') ?>" method="POST" class="mt-3">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            
            <div class="form-group">
                <label class="form-label">Menu (Stok Terbatas)</label>
                <select name="product_id" id="product_id" class="form-control" required onchange="updateCurrentStockDisplay()">
                    <option value="">-- Pilih Menu --</option>
                    <?php foreach($products as $p): ?>
                        <option value="<?= $p['id'] ?>" data-stock="<?= $p['current_stock'] ?>" data-unit="<?= esc($p['stock_unit']) ?>">
                            <?= esc($p['name']) ?> (Sisa: <?= $p['current_stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Jenis Mutasi</label>
                <select name="movement_type" id="movement_type" class="form-control" required onchange="toggleQuantityInput()">
                    <option value="In">Stok Masuk (Tambah)</option>
                    <option value="Out">Stok Keluar (Kurang)</option>
                    <option value="Adjustment">Koreksi Absolut (Ubah Menjadi)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" id="qty_label">Jumlah Ditambahkan</label>
                <div class="d-flex align-items-center">
                    <input type="number" name="quantity_change" id="quantity_change" class="form-control" required min="0" style="flex: 1;">
                    <span id="unit_display" style="margin-left: 10px; color: var(--text-secondary);">pcs</span>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Catatan / Alasan</label>
                <input type="text" name="note" class="form-control" placeholder="Misa: Pembelian dari supplier">
            </div>
            
            <button type="submit" class="btn btn-primary w-100 mt-2">Simpan Perubahan</button>
        </form>
    </div>

    <!-- Sisi Kanan: Riwayat Mutasi -->
    <div class="col card flex-2" style="min-width: 400px; flex: 2;">
        <h4>Riwayat Mutasi Terakhir</h4>
        <div class="table-responsive mt-3" style="max-height: 400px; overflow-y: auto;">
            <table class="table">
                <thead style="position: sticky; top: 0; background: var(--cream-100);">
                    <tr>
                        <th>Waktu</th>
                        <th>Menu</th>
                        <th>Tipe</th>
                        <th>Perubahan</th>
                        <th>Stok Akhir</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($movements)): ?>
                        <?php foreach($movements as $m): ?>
                        <tr>
                            <td style="white-space: nowrap;"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
                            <td><?= esc($m['product_name']) ?></td>
                            <td>
                                <?php 
                                    $mTypeClass = 'badge-secondary';
                                    if($m['movement_type'] == 'In' || $m['movement_type'] == 'Refund') $mTypeClass = 'badge-success';
                                    if($m['movement_type'] == 'Out' || $m['movement_type'] == 'Sale') $mTypeClass = 'badge-danger';
                                    if($m['movement_type'] == 'Adjustment') $mTypeClass = 'badge-warning';
                                ?>
                                <span class="badge <?= $mTypeClass ?>"><?= esc($m['movement_type']) ?></span>
                            </td>
                            <td>
                                <?php if($m['quantity_change'] > 0): ?>
                                    <span class="text-success">+<?= esc($m['quantity_change']) ?></span>
                                <?php elseif($m['quantity_change'] < 0): ?>
                                    <span class="text-danger"><?= esc($m['quantity_change']) ?></span>
                                <?php else: ?>
                                    0
                                <?php endif; ?>
                            </td>
                            <td><strong><?= esc($m['quantity_after']) ?></strong></td>
                            <td><?= esc($m['user_name'] ?? 'Sistem') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">Belum ada riwayat mutasi stok.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function updateCurrentStockDisplay() {
        const sel = document.getElementById('product_id');
        const opt = sel.options[sel.selectedIndex];
        if (opt.value) {
            document.getElementById('unit_display').innerText = opt.getAttribute('data-unit');
        } else {
            document.getElementById('unit_display').innerText = '';
        }
    }

    function toggleQuantityInput() {
        const type = document.getElementById('movement_type').value;
        const lbl = document.getElementById('qty_label');
        if (type === 'In') {
            lbl.innerText = 'Jumlah Ditambahkan';
        } else if (type === 'Out') {
            lbl.innerText = 'Jumlah Dikurangi';
        } else {
            lbl.innerText = 'Koreksi Menjadi Stok Riil';
        }
    }
</script>
