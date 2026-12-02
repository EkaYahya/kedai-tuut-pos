<div class="card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 style="margin:0;">Atur Pilihan: <?= esc($product['name']) ?></h4>
        <a href="<?= base_url('admin/menus') ?>" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= esc($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= esc($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="mb-4">
        <button class="btn btn-primary" onclick="openOptionModal()">+ Tambah Kategori Pilihan (Rasa/Sajian)</button>
    </div>

    <?php if(empty($options)): ?>
        <p class="text-secondary">Belum ada pilihan untuk menu ini.</p>
    <?php else: ?>
        <div class="row">
            <?php foreach($options as $opt): ?>
                <div class="col-md-6 mb-4">
                    <div class="card" style="background: var(--bg-color); border: 1px solid var(--border);">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="margin: 0;">
                                <?= esc($opt['name']) ?>
                                <?php if($opt['is_required']): ?>
                                    <span class="badge badge-danger">Wajib</span>
                                <?php endif; ?>
                            </h5>
                            <div>
                                <button class="btn btn-secondary btn-sm" onclick='editOption(<?= json_for_js($opt) ?>)'>Edit</button>
                                <form action="<?= base_url('admin/productoptions/delete_option/'.$opt['id']) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Hapus kategori ini beserta seluruh isinya?')">
                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Isi Pilihan</th>
                                    <th>Harga Tambahan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($opt['values'])): ?>
                                    <tr><td colspan="4" class="text-center">Belum ada isi pilihan.</td></tr>
                                <?php else: ?>
                                    <?php foreach($opt['values'] as $val): ?>
                                        <tr>
                                            <td><?= esc($val['value_name']) ?></td>
                                            <td>+ <?= format_rupiah($val['additional_price']) ?></td>
                                            <td>
                                                <form action="<?= base_url('admin/productoptions/toggle_availability/'.$val['id']) ?>" method="POST" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                    <?php if($val['is_available']): ?>
                                                        <button type="submit" class="btn btn-success btn-sm">Tersedia</button>
                                                    <?php else: ?>
                                                        <button type="submit" class="btn btn-warning btn-sm">Habis</button>
                                                    <?php endif; ?>
                                                </form>
                                            </td>
                                            <td>
                                                <button class="btn btn-secondary btn-sm" onclick='editValue(<?= json_for_js($val) ?>, <?= $opt['id'] ?>)'>Edit</button>
                                                <form action="<?= base_url('admin/productoptions/delete_value/'.$val['id']) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Hapus isi pilihan ini?')">
                                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        
                        <div class="mt-2 text-right">
                            <button class="btn btn-info btn-sm" onclick="openValueModal(<?= $opt['id'] ?>)">+ Tambah Isi Pilihan</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Kategori Pilihan -->
<div id="optionModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 400px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 style="margin:0;" id="optionModalTitle">Kategori Pilihan</h4>
            <button class="btn btn-secondary btn-sm" onclick="closeOptionModal()">✕</button>
        </div>
        <form action="<?= base_url('admin/productoptions/save_option') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <input type="hidden" name="option_id" id="opt_id" value="">
            
            <div class="form-group">
                <label class="form-label">Nama Kategori (contoh: Rasa, Sajian)</label>
                <input type="text" name="name" id="opt_name" class="form-control" required>
            </div>
            <div class="form-group d-flex align-items-center">
                <input type="checkbox" name="is_required" id="opt_required" value="1" style="margin-right: 8px;">
                <label class="form-label" style="margin: 0;" for="opt_required">Wajib Dipilih</label>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan</button>
        </form>
    </div>
</div>

<!-- Modal Isi Pilihan -->
<div id="valueModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 400px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 style="margin:0;" id="valueModalTitle">Isi Pilihan</h4>
            <button class="btn btn-secondary btn-sm" onclick="closeValueModal()">✕</button>
        </div>
        <form action="<?= base_url('admin/productoptions/save_value') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <input type="hidden" name="option_id" id="val_option_id" value="">
            <input type="hidden" name="value_id" id="val_id" value="">
            
            <div class="form-group">
                <label class="form-label">Nama Pilihan (contoh: Vanilla, Dingin)</label>
                <input type="text" name="value_name" id="val_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Harga Tambahan (Isi 0 jika tidak ada)</label>
                <input type="number" name="additional_price" id="val_price" class="form-control" value="0">
            </div>
            <div class="form-group d-flex align-items-center">
                <input type="checkbox" name="is_available" id="val_available" value="1" checked style="margin-right: 8px;">
                <label class="form-label" style="margin: 0;" for="val_available">Tersedia (Stok Ada)</label>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan</button>
        </form>
    </div>
</div>

<script>
function openOptionModal() {
    document.getElementById('optionModalTitle').innerText = 'Tambah Kategori';
    document.getElementById('opt_id').value = '';
    document.getElementById('opt_name').value = '';
    document.getElementById('opt_required').checked = false;
    document.getElementById('optionModal').style.display = 'flex';
}
function editOption(opt) {
    document.getElementById('optionModalTitle').innerText = 'Edit Kategori';
    document.getElementById('opt_id').value = opt.id;
    document.getElementById('opt_name').value = opt.name;
    document.getElementById('opt_required').checked = opt.is_required == 1;
    document.getElementById('optionModal').style.display = 'flex';
}
function closeOptionModal() {
    document.getElementById('optionModal').style.display = 'none';
}

function openValueModal(optionId) {
    document.getElementById('valueModalTitle').innerText = 'Tambah Isi Pilihan';
    document.getElementById('val_option_id').value = optionId;
    document.getElementById('val_id').value = '';
    document.getElementById('val_name').value = '';
    document.getElementById('val_price').value = '0';
    document.getElementById('val_available').checked = true;
    document.getElementById('valueModal').style.display = 'flex';
}
function editValue(val, optionId) {
    document.getElementById('valueModalTitle').innerText = 'Edit Isi Pilihan';
    document.getElementById('val_option_id').value = optionId;
    document.getElementById('val_id').value = val.id;
    document.getElementById('val_name').value = val.value_name;
    document.getElementById('val_price').value = val.additional_price;
    document.getElementById('val_available').checked = val.is_available == 1;
    document.getElementById('valueModal').style.display = 'flex';
}
function closeValueModal() {
    document.getElementById('valueModal').style.display = 'none';
}
</script>
