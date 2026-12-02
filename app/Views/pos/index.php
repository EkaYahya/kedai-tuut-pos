<section class="pos-catalog">
    <div class="pos-toolbar">
        <div class="pos-search">
            <span aria-hidden="true"></span>
            <input type="search" id="posSearch" class="form-control" placeholder="Cari nama menu atau SKU" autocomplete="off" aria-label="Cari menu">
            <kbd>/</kbd>
        </div>
        <div class="pos-order-type">
            <label for="posTable">Tipe pesanan</label>
            <select id="posTable" class="form-control">
                <option value="">Pilih meja</option>
                <option value="takeaway">Bawa pulang</option>
                <?php foreach($tables as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= esc($t['name']) ?> &middot; <?= esc($t['status']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="pos-catalog-body">
        <aside class="pos-category-nav" aria-label="Kategori produk">
            <span class="pos-category-label">Kategori</span>
            <button type="button" class="pos-cat-btn active" onclick="filterCategory('all', this)"><span>Semua menu</span></button>
            <?php foreach($categories as $c): ?>
                <button type="button" class="pos-cat-btn" onclick="filterCategory('<?= $c['id'] ?>', this)"><span><?= esc($c['name']) ?></span></button>
            <?php endforeach; ?>
        </aside>

        <div class="pos-product-panel">
            <div class="pos-products-heading">
                <div>
                    <h1>Daftar menu</h1>
                    <p>Pilih produk untuk menambahkannya ke pesanan.</p>
                </div>
                <span class="pos-product-count"><?= count(array_filter($products, static fn($p) => !empty($p['is_active']))) ?> produk</span>
            </div>

            <div class="pos-products-grid" id="posProducts">
                <?php foreach($products as $p): ?>
                    <?php if($p['is_active']): ?>
                    <button type="button" class="pos-product-card <?= !$p['is_available'] ? 'is-unavailable' : '' ?>" data-cat="<?= $p['category_id'] ?>" data-name="<?= strtolower(esc($p['name'])) ?>" onclick='openPosOptionsModal(<?= json_for_js([
                        "id" => $p['id'],
                        "name" => $p['name'],
                        "price" => $p['price'],
                        "available" => $p['is_available']
                    ]) ?>)'>
                        <?php if($p['image_url']): ?>
                            <img src="<?= base_url('media/menu/' . rawurlencode(basename($p['image_url']))) ?>" alt="<?= esc($p['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="pos-product-placeholder">Tidak ada foto</span>
                        <?php endif; ?>
                        <span class="pos-product-name"><?= esc($p['name']) ?></span>
                        <span class="pos-product-price"><?= format_rupiah($p['price']) ?></span>
                        <?php if(!$p['is_available']): ?>
                            <span class="pos-soldout">Stok habis</span>
                        <?php endif; ?>
                    </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="pos-product-empty" id="posProductEmpty" hidden>
                <strong>Menu tidak ditemukan</strong>
                <span>Coba kata pencarian atau kategori lain.</span>
            </div>
        </div>
    </div>
</section>

<!-- Mobile Floating Cart Button -->
<button type="button" class="pos-mobile-cart-btn" onclick="toggleMobileCart()">
    <div style="display:flex; justify-content: space-between; align-items: center; width: 100%;">
        <span>Pesanan (<span id="mobileCartCount">0</span>)</span>
        <span id="mobileCartTotal">Rp 0</span>
    </div>
</button>

<!-- Overlay for Mobile Cart -->
<div class="pos-cart-overlay" onclick="toggleMobileCart()"></div>

<div class="pos-cart-area" id="posCartArea">
    <div class="cart-header-top">
        <div>
            <h2>Pesanan baru</h2>
            <span id="posDraftStatus">Siap menerima pesanan</span>
        </div>
        <div class="d-flex" style="gap:6px;">
            <button type="button" class="btn btn-secondary btn-sm pos-cart-close-mobile" onclick="toggleMobileCart()" aria-label="Tutup pesanan">&times;</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="clearPosCart()">Hapus</button>
        </div>
    </div>
    <div class="cart-items" id="posCartItems">
        <!-- Rendered by JS -->
    </div>
    <div class="cart-summary">
        <div class="d-flex justify-content-between mb-2">
            <span>Subtotal</span>
            <strong id="posSubtotal">Rp 0</strong>
        </div>
        <div class="cart-total-row d-flex justify-content-between">
            <span>Total</span>
            <strong id="posTotal">Rp 0</strong>
        </div>
    </div>
    <div class="cart-action">
        <button type="button" class="btn btn-secondary w-100 mb-2" onclick="saveOrderOnly()">Simpan pesanan <kbd>F2</kbd></button>
        <button type="button" class="btn btn-primary w-100" onclick="openPaymentModal()">Bayar sekarang <kbd>F4</kbd></button>
    </div>
</div>

<!-- Transaction Success -->
<div id="orderSuccessModal" class="pos-dialog-backdrop" style="display: none; z-index:1070;">
    <section class="order-success-dialog" role="dialog" aria-modal="true" aria-labelledby="successTitle">
        <span class="order-success-icon" aria-hidden="true">&#10003;</span>
        <span class="order-success-eyebrow">Transaksi berhasil</span>
        <h2 id="successTitle">Pesanan sudah masuk</h2>
        <p id="successMessage">Pesanan diteruskan ke antrean operasional.</p>
        <div class="order-success-number">
            <span>Nomor pesanan</span>
            <strong id="successOrderNumber">-</strong>
        </div>
        <div class="order-success-actions">
            <a id="successPrintLink" href="#" target="_blank" rel="noopener" class="btn btn-secondary">Cetak struk</a>
            <button type="button" class="btn btn-primary" onclick="startNewPosOrder()">Transaksi baru</button>
        </div>
    </section>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="pos-dialog-backdrop" style="display: none;">
    <section class="payment-dialog" role="dialog" aria-modal="true" aria-labelledby="paymentTitle">
        <header class="payment-dialog-header">
            <div>
                <h2 id="paymentTitle">Pembayaran</h2>
                <p>Selesaikan transaksi pesanan ini.</p>
            </div>
            <button type="button" class="dialog-close" onclick="closePaymentModal()" aria-label="Tutup pembayaran">&times;</button>
        </header>

        <div class="payment-dialog-body">
            <section class="payment-summary">
                <div class="payment-summary-label">Detail pesanan</div>
                <div id="paymentItemsPreview" class="payment-items-preview"></div>
                <div class="payment-summary-total">
                    <span>Total</span>
                    <strong id="paySummaryTotal">Rp 0</strong>
                </div>
            </section>

            <section class="payment-entry">
                <div class="form-group">
                    <label class="form-label" for="payMethod">Metode pembayaran</label>
                    <select id="payMethod" class="form-control" onchange="toggleCashInput()">
                        <option value="Tunai">Tunai</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>

                <div class="payment-due">
                    <span>Total tagihan</span>
                    <strong id="payTotalDisplay">Rp 0</strong>
                </div>

                <div id="cashPanel">
                    <div class="form-group" id="cashInputGroup">
                        <label class="form-label" for="payReceived">Uang diterima</label>
                        <input type="number" id="payReceived" class="form-control payment-cash-input" placeholder="0" inputmode="numeric" oninput="calculateChange()">
                    </div>

                    <div class="quick-cash" id="quickCashAmounts"></div>

                    <div class="payment-keypad" aria-label="Keypad pembayaran">
                        <?php foreach ([1,2,3,4,5,6,7,8,9] as $digit): ?>
                            <button type="button" onclick="appendCashDigit('<?= $digit ?>')"><?= $digit ?></button>
                        <?php endforeach; ?>
                        <button type="button" onclick="appendCashDigit('000')">000</button>
                        <button type="button" onclick="appendCashDigit('0')">0</button>
                        <button type="button" onclick="removeCashDigit()" aria-label="Hapus angka">&#9003;</button>
                    </div>
                </div>

                <div class="payment-change" id="changeGroup">
                    <span>Kembalian</span>
                    <strong id="payChangeDisplay">Rp 0</strong>
                </div>

                <button type="button" class="btn btn-primary w-100 payment-submit" id="btnProcessPayment" onclick="processPayment()">Bayar sekarang</button>
            </section>
        </div>
    </section>
</div>

<!-- Options Modal (POS) -->
<div id="posOptionsModal" class="pos-dialog-backdrop" style="display: none; z-index:1060;">
    <div class="card options-dialog">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 style="margin:0;" id="posOptProductName">Nama Produk</h4>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closePosOptionsModal()" aria-label="Tutup pilihan">&times;</button>
        </div>
        
        <div id="posOptLoading" class="text-center py-4">Memuat pilihan...</div>
        
        <div id="posOptContainer" style="display: none;">
            <div style="font-size: 18px; font-weight: bold; color: var(--navy-900); margin-bottom: 15px;" id="posOptBasePrice">Rp 0</div>
            <div id="posOptList"></div>
            
            <div class="form-group mt-3">
                <label class="form-label">Catatan Khusus</label>
                <input type="text" id="posOptNote" class="form-control" placeholder="Contoh: sedikit gula, tanpa es" onkeydown="if(event.key === 'Enter') submitPosOptionsToCart()">
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3 mb-3 pt-3" style="border-top: 1px solid var(--border);">
                <span style="font-size: 16px;">Subtotal Item</span>
                <strong style="font-size: 18px; color: var(--navy-900);" id="posOptSubtotal">Rp 0</strong>
            </div>
            
            <button type="button" class="btn btn-primary w-100" id="btnPosAddToCartWithOptions" onclick="submitPosOptionsToCart()">Tambah ke pesanan</button>
        </div>
    </div>
</div>

<script src="<?= asset('js/pos.js') ?>?v=9"></script>
