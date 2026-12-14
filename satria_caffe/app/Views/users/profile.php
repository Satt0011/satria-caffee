<div class="section-heading"><div><h2>Foto profil</h2><p>Unggah foto yang akan ditampilkan pada header akun Anda.</p></div></div>
<div class="form-card profile-photo-card">
    <div class="profile-photo-preview">
        <?php if (!empty($user['profile_photo'])): ?>
            <img src="<?= e('public/assets/uploads/profiles/' . rawurlencode($user['profile_photo'])) ?>" alt="Foto profil saat ini">
        <?php else: ?>
            <span class="avatar profile-photo-fallback"><?= e(user_initials($user['name'] ?? '')) ?></span>
        <?php endif; ?>
        <div><strong><?= e($user['name'] ?? '') ?></strong><small><?= e(role_label($user['role'] ?? '')) ?></small></div>
    </div>
    <form method="post" action="<?= e(app_url('profile/photo')) ?>" class="form-stack" enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
        <label>Unggah foto profil
            <input type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
            <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB. Foto hanya berlaku untuk akun Anda.</small>
        </label>
        <button class="primary-button" type="submit">Simpan foto profil</button>
    </form>
</div>

<div class="section-heading"><div><h2>Informasi profil</h2><p>Perbarui informasi akun pribadi.</p></div></div>
<div class="form-card"><form method="post" action="<?= e(app_url('profile/update')) ?>" class="form-stack"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
<label>Nama lengkap<input name="name" required maxlength="100" value="<?= e($user['name']) ?>"></label>
<label>Username<input value="<?= e($user['username']) ?>" disabled></label>
<label>Email<input type="email" name="email" maxlength="150" value="<?= e($user['email'] ?? '') ?>"></label>
<label>Nomor telepon<input name="phone" maxlength="25" value="<?= e($user['phone'] ?? '') ?>"></label><button class="primary-button">Simpan profil</button></form></div>
<div class="form-card"><h2>Ubah password</h2><form method="post" action="<?= e(app_url('profile/password')) ?>" class="form-stack"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
<label>Password saat ini<input type="password" name="current_password" required></label><label>Password baru<input type="password" name="new_password" minlength="10" required><small>Minimal 10 karakter.</small></label><label>Konfirmasi password baru<input type="password" name="password_confirmation" minlength="10" required></label><button class="primary-button">Ubah password</button></form></div>
