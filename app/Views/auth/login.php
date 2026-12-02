<form action="<?= base_url('auth/do_login') ?>" method="POST">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    
    <div class="form-group">
        <label class="form-label" for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username" autocomplete="username" required autofocus>
    </div>
    
    <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" required>
    </div>
    
    <button type="submit" class="btn btn-primary w-100 mt-2">Masuk</button>
</form>

