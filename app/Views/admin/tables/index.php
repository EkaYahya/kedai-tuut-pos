<div class="card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 style="margin:0;">Daftar Meja & QR Code</h4>
        <button class="btn btn-primary btn-sm" onclick="openTableModal()">Tambah Meja</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Meja</th>
                    <th>Area</th>
                    <th>Kapasitas</th>
                    <th>Status Meja</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($tables)): ?>
                    <?php foreach($tables as $t): ?>
                    <tr>
                        <td><strong><?= esc($t['table_code']) ?></strong></td>
                        <td><?= esc($t['name']) ?></td>
                        <td><?= esc($t['area']) ?></td>
                        <td><?= esc($t['capacity']) ?> orang</td>
                        <td>
                            <?php 
                                $statusClass = 'badge-secondary';
                                if($t['status'] == 'Kosong') $statusClass = 'badge-success';
                                if($t['status'] == 'Digunakan') $statusClass = 'badge-primary';
                                if($t['status'] == 'Menunggu Pembayaran') $statusClass = 'badge-warning';
                                if($t['status'] == 'Perlu Dibersihkan') $statusClass = 'badge-danger';
                            ?>
                            <span class="badge <?= $statusClass ?>"><?= esc($t['status']) ?></span>
                            <?php if(!$t['is_active']): ?>
                                <span class="badge badge-danger mt-1">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-secondary btn-sm" onclick='editTable(<?= json_for_js($t) ?>)'>Edit</button>
                            <a href="<?= base_url('admin/tables/qr/'.$t['id']) ?>" class="btn btn-success btn-sm" target="_blank">Cetak QR</a>
                            <form action="<?= base_url('admin/tables/rotate_token/'.$t['id']) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Mereset token akan membuat QR lama tidak bisa digunakan lagi. Lanjutkan?')">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <button type="submit" class="btn btn-warning btn-sm">Reset QR</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">Belum ada meja.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Meja -->
<div id="tableModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 style="margin:0;" id="tableModalTitle">Tambah Meja</h4>
            <button class="btn btn-secondary btn-sm" onclick="closeTableModal()">✕</button>
        </div>
        
        <form action="<?= base_url('admin/tables/save') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" id="table_id" value="">
            
            <div class="form-group">
                <label class="form-label">Kode Meja (Unik, misal T01)</label>
                <input type="text" name="table_code" id="table_code" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Meja (misal Meja 01)</label>
                <input type="text" name="name" id="table_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Area (misal Indoor, Teras)</label>
                <input type="text" name="area" id="table_area" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Kapasitas Orang</label>
                <input type="number" name="capacity" id="table_capacity" class="form-control" value="2">
            </div>
            <div class="form-group d-flex align-items-center mt-3">
                <input type="checkbox" name="is_active" id="table_active" value="1" checked style="margin-right: 8px;">
                <label class="form-label" style="margin: 0;" for="table_active">Meja Aktif</label>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary w-100">Simpan Meja</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTableModal() {
        document.getElementById('tableModalTitle').innerText = 'Tambah Meja';
        document.getElementById('table_id').value = '';
        document.getElementById('table_code').value = '';
        document.getElementById('table_name').value = '';
        document.getElementById('table_area').value = '';
        document.getElementById('table_capacity').value = '2';
        document.getElementById('table_active').checked = true;
        
        const modal = document.getElementById('tableModal');
        modal.style.display = 'flex';
    }

    function editTable(t) {
        document.getElementById('tableModalTitle').innerText = 'Edit Meja';
        document.getElementById('table_id').value = t.id;
        document.getElementById('table_code').value = t.table_code;
        document.getElementById('table_name').value = t.name;
        document.getElementById('table_area').value = t.area;
        document.getElementById('table_capacity').value = t.capacity;
        document.getElementById('table_active').checked = t.is_active == 1;
        
        const modal = document.getElementById('tableModal');
        modal.style.display = 'flex';
    }

    function closeTableModal() {
        document.getElementById('tableModal').style.display = 'none';
    }
</script>
