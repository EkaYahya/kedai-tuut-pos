<div class="settings-page-heading">
    <div>
        <span class="settings-eyebrow">Identitas aplikasi</span>
        <h2>Profil bisnis</h2>
        <p>Informasi ini otomatis dipakai di kasir, menu QR, dapur, QR meja, dan struk.</p>
    </div>
</div>

<div class="business-settings-grid">
    <section class="card business-settings-form">
        <form action="<?= base_url('admin/settings/save') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

            <div class="form-group">
                <label class="form-label" for="business_name">Nama bisnis</label>
                <input type="text" id="business_name" name="business_name" class="form-control"
                       maxlength="100" value="<?= esc($settings['business_name']) ?>"
                       placeholder="Contoh: Kopi Sudut" required>
                <small class="settings-help">Nama utama yang terlihat oleh kasir dan pelanggan.</small>
            </div>

            <div class="form-group">
                <label class="form-label" for="store_address">Alamat</label>
                <textarea id="store_address" name="store_address" class="form-control" rows="3"
                          maxlength="255" placeholder="Alamat lengkap bisnis"><?= esc($settings['store_address']) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="store_phone">Telepon / WhatsApp</label>
                <input type="text" id="store_phone" name="store_phone" class="form-control"
                       maxlength="50" value="<?= esc($settings['store_phone']) ?>"
                       placeholder="Contoh: 0812 3456 7890">
            </div>

            <div class="form-group">
                <label class="form-label" for="receipt_footer">Pesan penutup struk</label>
                <textarea id="receipt_footer" name="receipt_footer" class="form-control" rows="3"
                          maxlength="255" placeholder="Contoh: Terima kasih sudah mampir!"><?= esc($settings['receipt_footer']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
        </form>
    </section>

    <aside class="business-preview-card">
        <span class="business-preview-label">Pratinjau identitas</span>
        <img src="<?= asset('img/logo.png') ?>" alt="Logo bisnis">
        <strong id="businessNamePreview"><?= esc($settings['business_name']) ?></strong>
        <span>Point of Sale</span>
        <p>Perubahan nama akan langsung aktif setelah disimpan.</p>
    </aside>
</div>

<script>
    document.getElementById('business_name')?.addEventListener('input', event => {
        document.getElementById('businessNamePreview').innerText = event.target.value.trim() || 'Nama Bisnis';
    });
</script>
