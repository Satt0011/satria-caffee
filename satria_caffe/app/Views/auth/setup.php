<section class="auth-card"><div class="eyebrow">PENGATURAN AWAL</div><h1>Buat akun Owner</h1><p class="muted">Buat akun utama untuk mengelola Satria Caffe. Halaman ini hanya tersedia sebelum akun pertama dibuat.</p>
<?php if ($m=flash('error')): ?><div class="notice error"><?= e($m) ?></div><?php endif; ?>
<form method="post" action="<?= e(app_url('setup')) ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
<label>Nama lengkap<input name="name" required maxlength="100" autocomplete="name"></label>
<label>Username<input name="username" required minlength="4" maxlength="30" pattern="[A-Za-z0-9_.-]{4,30}" autocomplete="username"></label>
<label>Email (opsional)<input type="email" name="email" maxlength="150" autocomplete="email"></label>
<label>Nomor telepon (opsional)<input name="phone" maxlength="25" autocomplete="tel"></label>
<label>Password<input type="password" name="password" required minlength="10" autocomplete="new-password"><small>Minimal 10 karakter.</small></label>
<label>Konfirmasi password<input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password"></label>
<button class="primary-button" type="submit">Buat akun Owner</button></form></section>
