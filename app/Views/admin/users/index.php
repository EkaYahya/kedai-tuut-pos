<div class="card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 style="margin:0;">Manajemen Pengguna</h4>
        <button class="btn btn-primary btn-sm" onclick="openUserModal()">Tambah Pengguna</button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>Peran (Role)</th>
                    <th>Login Terakhir</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($users)): ?>
                    <?php foreach($users as $u): ?>
                    <tr>
                        <td><strong><?= esc($u['username']) ?></strong></td>
                        <td><?= esc($u['full_name']) ?></td>
                        <td><span class="badge badge-secondary"><?= esc(ucfirst($u['role_name'])) ?></span></td>
                        <td><?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : '-' ?></td>
                        <td>
                            <?php if($u['is_active']): ?>
                                <span class="badge badge-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-secondary btn-sm" onclick='editUser(<?= json_for_js($u) ?>)'>Edit</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">Belum ada data.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Pengguna -->
<div id="userModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card" style="width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 style="margin:0;" id="userModalTitle">Tambah Pengguna</h4>
            <button class="btn btn-secondary btn-sm" onclick="closeUserModal()">✕</button>
        </div>
        
        <form action="<?= base_url('admin/users/save') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" id="user_id" value="">
            
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" id="user_username" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="full_name" id="user_fullname" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Peran (Role)</label>
                <select name="role" id="user_role" class="form-control" required>
                    <option value="admin">Admin</option>
                    <option value="kasir">Kasir</option>
                    <option value="dapur">Dapur</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Password <small class="text-secondary" id="passHelp">(Kosongkan jika tidak ingin diubah)</small></label>
                <input type="password" name="password" id="user_password" class="form-control">
            </div>
            <div class="form-group d-flex align-items-center mt-3">
                <input type="checkbox" name="is_active" id="user_active" value="1" checked style="margin-right: 8px;">
                <label class="form-label" style="margin: 0;" for="user_active">Akun Aktif</label>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary w-100">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openUserModal() {
        document.getElementById('userModalTitle').innerText = 'Tambah Pengguna';
        document.getElementById('user_id').value = '';
        document.getElementById('user_username').value = '';
        document.getElementById('user_fullname').value = '';
        document.getElementById('user_role').value = 'kasir';
        document.getElementById('user_password').required = true;
        document.getElementById('passHelp').innerText = '(Wajib diisi untuk pengguna baru)';
        document.getElementById('user_active').checked = true;
        
        document.getElementById('userModal').style.display = 'flex';
    }

    function editUser(u) {
        document.getElementById('userModalTitle').innerText = 'Edit Pengguna';
        document.getElementById('user_id').value = u.id;
        document.getElementById('user_username').value = u.username;
        document.getElementById('user_fullname').value = u.full_name;
        document.getElementById('user_role').value = u.role_name;
        document.getElementById('user_password').required = false;
        document.getElementById('passHelp').innerText = '(Kosongkan jika tidak ingin diubah)';
        document.getElementById('user_active').checked = u.is_active == 1;
        
        document.getElementById('userModal').style.display = 'flex';
    }

    function closeUserModal() {
        document.getElementById('userModal').style.display = 'none';
    }
</script>
