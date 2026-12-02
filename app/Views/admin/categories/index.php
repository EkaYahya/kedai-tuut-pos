<div class="card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 style="margin:0;">Daftar Kategori</h4>
        <button class="btn btn-primary btn-sm" onclick="openModal()">Tambah Kategori</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($categories)): ?>
                    <?php foreach($categories as $cat): ?>
                    <tr>
                        <td><?= esc($cat['sort_order']) ?></td>
                        <td><?= esc($cat['name']) ?></td>
                        <td><?= esc($cat['description']) ?></td>
                        <td>
                            <?php if($cat['is_active']): ?>
                                <span class="badge badge-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-secondary btn-sm" onclick='editCategory(<?= json_for_js($cat) ?>)'>Edit</button>
                            <!-- Note: Soft delete is preferred, but for categories hard delete or inactive is fine. Let's just inactive it or hard delete. -->
                            <form action="<?= base_url('admin/categories/delete/'.$cat['id']) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus?')">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">Belum ada kategori.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Kategori -->
<div id="categoryModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 style="margin:0;" id="modalTitle">Tambah Kategori</h4>
            <button class="btn btn-secondary btn-sm" onclick="closeModal()">✕</button>
        </div>
        
        <form action="<?= base_url('admin/categories/save') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" id="cat_id" value="">
            
            <div class="form-group">
                <label class="form-label">Nama Kategori</label>
                <input type="text" name="name" id="cat_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" id="cat_desc" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Urutan Tampil (Angka)</label>
                <input type="number" name="sort_order" id="cat_sort" class="form-control" value="0">
            </div>
            <div class="form-group d-flex align-items-center">
                <input type="checkbox" name="is_active" id="cat_active" value="1" checked style="margin-right: 8px;">
                <label class="form-label" style="margin: 0;" for="cat_active">Kategori Aktif</label>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary w-100">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('modalTitle').innerText = 'Tambah Kategori';
        document.getElementById('cat_id').value = '';
        document.getElementById('cat_name').value = '';
        document.getElementById('cat_desc').value = '';
        document.getElementById('cat_sort').value = '0';
        document.getElementById('cat_active').checked = true;
        
        const modal = document.getElementById('categoryModal');
        modal.style.display = 'flex';
    }

    function editCategory(cat) {
        document.getElementById('modalTitle').innerText = 'Edit Kategori';
        document.getElementById('cat_id').value = cat.id;
        document.getElementById('cat_name').value = cat.name;
        document.getElementById('cat_desc').value = cat.description;
        document.getElementById('cat_sort').value = cat.sort_order;
        document.getElementById('cat_active').checked = cat.is_active == 1;
        
        const modal = document.getElementById('categoryModal');
        modal.style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('categoryModal').style.display = 'none';
    }
</script>
