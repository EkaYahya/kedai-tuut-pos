<div class="category-nav">
    <a href="#" class="cat-btn active" onclick="scrollToCategory('all', event)">Semua menu</a>
    <?php foreach($categories as $c): ?>
        <?php if(isset($menuData[$c['id']])): ?>
            <a href="#" class="cat-btn" onclick="scrollToCategory('cat_<?= $c['id'] ?>', event)"><?= esc($c['name']) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<div id="menuContainer">
    <?php foreach($categories as $c): ?>
        <?php if(isset($menuData[$c['id']])): ?>
            <div class="menu-section" id="cat_<?= $c['id'] ?>">
                <h3 class="menu-section-title"><?= esc($c['name']) ?></h3>
                
                <?php foreach($menuData[$c['id']] as $p): ?>
                <div class="menu-item" data-search="<?= esc(strtolower($p['name'] . ' ' . ($p['description'] ?? ''))) ?>">
                    <?php if($p['image_url']): ?>
                        <img src="<?= base_url('media/menu/' . rawurlencode(basename($p['image_url']))) ?>" alt="<?= esc($p['name']) ?>" class="menu-img" loading="lazy">
                    <?php else: ?>
                        <div class="menu-img d-flex align-items-center justify-content-center text-secondary" style="font-size:11px; text-align:center; padding:8px;">Foto belum ada</div>
                    <?php endif; ?>
                    
                    <div class="menu-info">
                        <h4 class="menu-name"><?= esc($p['name']) ?></h4>
                        <div class="menu-desc"><?= esc($p['description']) ?></div>
                        <div class="menu-price-row">
                            <span class="menu-price"><?= format_rupiah($p['price']) ?></span>
                            <?php if($p['is_available']): ?>
                                <button type="button" class="btn-add" aria-label="Tambah <?= esc($p['name']) ?>" onclick='openOptionsModal(<?= json_for_js([
                                    "id" => $p['id'],
                                    "name" => $p['name'],
                                    "price" => $p['price']
                                ]) ?>)'>+</button>
                            <?php else: ?>
                                <span class="badge badge-danger">Habis</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<div id="menuEmptyState" class="menu-empty-state" hidden>
    <strong>Menu tidak ditemukan</strong>
    <span>Coba gunakan kata pencarian yang berbeda.</span>
</div>

<!-- Cart Modal -->
<div id="cartModal" class="cart-modal">
    <div class="cart-header">
        <button type="button" class="btn btn-secondary btn-sm" onclick="closeCart()" aria-label="Tutup keranjang">&larr;</button>
        <h3>Keranjang pesanan</h3>
    </div>
    
    <div class="cart-body" id="cartItemsContainer">
        <!-- Rendered by JS -->
    </div>
    
    <div class="cart-footer">
        <div class="checkout-section" id="checkoutSection" style="display: none;">
            <div class="form-group">
                <label class="form-label" for="custName">Nama pemesan <span class="text-secondary">(opsional)</span></label>
                <input type="text" id="custName" class="form-control" placeholder="Contoh: Raka" autocomplete="name">
            </div>
            <div class="form-group">
                <label class="form-label" for="paymentMethod">Metode pembayaran</label>
                <select id="paymentMethod" class="form-control">
                    <option value="Tunai">Tunai di Kasir</option>
                    <option value="QRIS">QRIS</option>
                </select>
            </div>
            <hr>
            <div class="d-flex justify-content-between mb-2">
                <span>Subtotal</span>
                <strong id="cartSubtotal">Rp 0</strong>
            </div>
            <!-- Tax & Service could be added here based on settings -->
            <div class="d-flex justify-content-between mb-3">
                <span style="font-size: 18px; font-weight: bold;">Total Akhir</span>
                <strong style="font-size: 18px; color: var(--navy-900);" id="cartTotal">Rp 0</strong>
            </div>
            <button type="button" class="btn btn-primary w-100" id="btnSubmitOrder" onclick="submitOrder()">Pesan sekarang</button>
        </div>
        <div id="emptyCartMsg" class="text-center py-4" style="color: var(--text-secondary);">
            Belum ada menu di keranjang.<br><small>Pilih menu favoritmu untuk mulai memesan.</small>
        </div>
    </div>
</div>

<!-- Options Modal -->
<div id="optionsModal" class="cart-modal" style="z-index: 1060; display: none;">
    <div class="cart-header">
        <button type="button" class="btn btn-secondary btn-sm" onclick="closeOptionsModal()" aria-label="Tutup pilihan">&larr;</button>
        <h3 id="optProductName">Nama Produk</h3>
    </div>
    
    <div class="cart-body" style="padding-bottom: 80px;">
        <div id="optLoading" class="text-center py-4">Memuat pilihan...</div>
        <div id="optContainer" style="display: none;">
            <div style="font-size: 18px; font-weight: bold; color: var(--navy-900); margin-bottom: 15px;" id="optBasePrice">Rp 0</div>
            <div id="optList"></div>
            
            <div class="form-group mt-3">
                <label class="form-label" for="optNote">Catatan khusus <span class="text-secondary">(opsional)</span></label>
                <input type="text" id="optNote" class="form-control" placeholder="Contoh: sedikit gula, tanpa es">
            </div>
        </div>
    </div>
    
    <div class="cart-footer" style="position: absolute; bottom: 0; width: 100%; border-top: 1px solid var(--border);">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span style="font-size: 16px;">Subtotal Item</span>
            <strong style="font-size: 18px; color: var(--navy-900);" id="optSubtotal">Rp 0</strong>
        </div>
        <button type="button" class="btn btn-primary w-100" id="btnAddToCartWithOptions" onclick="submitOptionsToCart()">Tambah ke keranjang</button>
    </div>
</div>

<!-- Toast Container -->
<div id="toast-container">
    <div class="toast-msg" id="toastMsg">Pesanan ditambahkan!</div>
</div>
