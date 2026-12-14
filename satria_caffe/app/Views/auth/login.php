<section class="auth-card"><div class="eyebrow">SISTEM INFORMASI KEDAI KOPI</div><h1>Masuk ke Satria Caffe</h1><p class="muted">Gunakan akun yang telah dibuat oleh Owner.</p>
<?php foreach (['success'=>'success','error'=>'error','warning'=>'warning'] as $key=>$class): if ($m=flash($key)): ?><div class="notice <?= e($class) ?>"><?= e($m) ?></div><?php endif; endforeach; ?>
<form method="post" action="<?= e(app_url('login')) ?>" class="form-stack"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
<label>Username<input name="username" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button class="primary-button" type="submit">Login</button></form></section>
