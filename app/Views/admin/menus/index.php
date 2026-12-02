<div class="card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 style="margin:0;">Daftar Menu</h4>
        <button class="btn btn-primary btn-sm" onclick="openMenuModal()">Tambah Menu</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama / SKU</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($products)): ?>
                    <?php foreach($products as $p): ?>
                    <tr>
                        <td>
                            <?php if($p['image_url']): ?>
                                <img src="<?= base_url('media/menu/' . rawurlencode(basename($p['image_url']))) ?>" alt="Foto" style="width:50px; height:50px; object-fit:cover; border-radius:4px;">
                            <?php else: ?>
                                <div style="width:50px; height:50px; background:#eee; display:flex; align-items:center; justify-content:center; border-radius:4px; font-size:10px; color:#aaa;">No Img</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= esc($p['name']) ?></strong><br>
                            <small class="text-secondary"><?= esc($p['sku']) ?></small>
                        </td>
                        <td><?= esc($p['category_name']) ?></td>
                        <td><?= format_rupiah($p['price']) ?></td>
                        <td>
                            <?php if($p['has_unlimited_stock']): ?>
                                <span class="badge badge-success">Tak Terbatas</span>
                            <?php else: ?>
                                <?= esc($p['current_stock']) ?> <?= esc($p['stock_unit']) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($p['is_active'] && $p['is_available']): ?>
                                <span class="badge badge-success">Tersedia</span>
                            <?php elseif(!$p['is_active']): ?>
                                <span class="badge badge-danger">Nonaktif</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Habis</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-secondary btn-sm" onclick='editMenu(<?= json_for_js($p) ?>)'>Edit</button>
                            <a href="<?= base_url('admin/productoptions/manage/'.$p['id']) ?>" class="btn btn-info btn-sm">Atur Pilihan</a>
                            <form action="<?= base_url('admin/menus/delete/'.$p['id']) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">Belum ada menu.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Menu -->
<div id="menuModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 style="margin:0;" id="menuModalTitle">Tambah Menu</h4>
            <button class="btn btn-secondary btn-sm" onclick="closeMenuModal()">✕</button>
        </div>
        
        <form action="<?= base_url('admin/menus/save') ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" id="menu_id" value="">
            
            <div class="d-flex flex-wrap" style="gap: 1rem;">
                <div class="form-group flex-1" style="min-width: 250px;">
                    <label class="form-label">Nama Menu *</label>
                    <input type="text" name="name" id="menu_name" class="form-control" required>
                </div>
                <div class="form-group flex-1" style="min-width: 150px;">
                    <label class="form-label">SKU</label>
                    <input type="text" name="sku" id="menu_sku" class="form-control">
                </div>
            </div>

            <div class="d-flex flex-wrap" style="gap: 1rem;">
                <div class="form-group flex-1" style="min-width: 250px;">
                    <label class="form-label">Kategori *</label>
                    <select name="category_id" id="menu_category" class="form-control" required>
                        <option value="">Pilih Kategori</option>
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group flex-1" style="min-width: 150px;">
                    <label class="form-label">Foto</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
            </div>

            <div class="d-flex flex-wrap" style="gap: 1rem;">
                <div class="form-group flex-1">
                    <label class="form-label">Harga Jual *</label>
                    <input type="number" name="price" id="menu_price" class="form-control" required>
                </div>
                <div class="form-group flex-1">
                    <label class="form-label">Harga Modal</label>
                    <input type="number" name="cost_price" id="menu_cost" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Deskripsi Singkat</label>
                <textarea name="description" id="menu_desc" class="form-control" rows="2"></textarea>
            </div>

            <hr class="my-3" style="border:0; border-top:1px solid var(--border);">
            
            <div class="d-flex flex-wrap" style="gap: 1rem;">
                <div class="form-group flex-1 d-flex align-items-center">
                    <input type="checkbox" name="is_active" id="menu_active" value="1" checked style="margin-right: 8px;">
                    <label class="form-label" style="margin: 0;" for="menu_active">Aktif</label>
                </div>
                <div class="form-group flex-1 d-flex align-items-center">
                    <input type="checkbox" name="is_available" id="menu_available" value="1" checked style="margin-right: 8px;">
                    <label class="form-label" style="margin: 0;" for="menu_available">Tersedia</label>
                </div>
                <div class="form-group flex-1 d-flex align-items-center">
                    <input type="checkbox" name="has_unlimited_stock" id="menu_unlimited" value="1" checked style="margin-right: 8px;" onchange="toggleStockOptions()">
                    <label class="form-label" style="margin: 0;" for="menu_unlimited">Stok Tak Terbatas</label>
                </div>
            </div>

            <div id="stock_options" style="display: none;" class="mt-2 p-3 border rounded">
                <div class="d-flex flex-wrap" style="gap: 1rem;">
                    <div class="form-group flex-1">
                        <label class="form-label">Stok Minimum Peringatan</label>
                        <input type="number" name="minimum_stock" id="menu_min_stock" class="form-control" value="0">
                    </div>
                    <div class="form-group flex-1">
                        <label class="form-label">Satuan (pcs, porsi, gelas)</label>
                        <input type="text" name="stock_unit" id="menu_unit" class="form-control" value="porsi">
                    </div>
                </div>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary w-100">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleStockOptions() {
        const isUnlimited = document.getElementById('menu_unlimited').checked;
        document.getElementById('stock_options').style.display = isUnlimited ? 'none' : 'block';
    }

    function openMenuModal() {
        document.getElementById('menuModalTitle').innerText = 'Tambah Menu';
        document.getElementById('menu_id').value = '';
        document.getElementById('menu_name').value = '';
        document.getElementById('menu_sku').value = '';
        document.getElementById('menu_category').value = '';
        document.getElementById('menu_price').value = '';
        document.getElementById('menu_cost').value = '';
        document.getElementById('menu_desc').value = '';
        
        document.getElementById('menu_active').checked = true;
        document.getElementById('menu_available').checked = true;
        document.getElementById('menu_unlimited').checked = true;
        document.getElementById('menu_min_stock').value = '0';
        document.getElementById('menu_unit').value = 'porsi';
        
        toggleStockOptions();
        const modal = document.getElementById('menuModal');
        modal.style.display = 'flex';
    }

    function editMenu(menu) {
        document.getElementById('menuModalTitle').innerText = 'Edit Menu';
        document.getElementById('menu_id').value = menu.id;
        document.getElementById('menu_name').value = menu.name;
        document.getElementById('menu_sku').value = menu.sku;
        document.getElementById('menu_category').value = menu.category_id;
        document.getElementById('menu_price').value = menu.price;
        document.getElementById('menu_cost').value = menu.cost_price;
        document.getElementById('menu_desc').value = menu.description;
        
        document.getElementById('menu_active').checked = menu.is_active == 1;
        document.getElementById('menu_available').checked = menu.is_available == 1;
        document.getElementById('menu_unlimited').checked = menu.has_unlimited_stock == 1;
        document.getElementById('menu_min_stock').value = menu.minimum_stock;
        document.getElementById('menu_unit').value = menu.stock_unit;
        
        toggleStockOptions();
        const modal = document.getElementById('menuModal');
        modal.style.display = 'flex';
    }

    function closeMenuModal() {
        document.getElementById('menuModal').style.display = 'none';
    }
</script>
