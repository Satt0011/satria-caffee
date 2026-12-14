<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$flashSuccess = flash('success'); $flashError = flash('error'); $flashWarning = flash('warning');
$user = current_user(); $theme = $theme ?? 'light'; $currentRoute = (string)($_GET['r'] ?? 'dashboard');
$role = $user['role'] ?? '';
$unreadCount = 0; $storeLogo = '';
try { $logoQuery=$GLOBALS['pdo']->prepare("SELECT setting_value FROM settings WHERE setting_key='store_logo' LIMIT 1"); $logoQuery->execute(); $storeLogo=(string)($logoQuery->fetchColumn()?:''); } catch(Throwable $e) {}
try { $nq=$GLOBALS['pdo']->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0'); $nq->execute([(int)$user['id']]); $unreadCount=(int)$nq->fetchColumn(); } catch(Throwable $e) {}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($pageTitle) ?> | Satria Caffe</title><link rel="stylesheet" href="public/assets/css/app.css"></head>
<body class="<?= e($theme) ?>"><div class="app-shell">
<aside class="sidebar"><a class="brand" href="<?= e(app_url('dashboard')) ?>"><?php if($storeLogo!==''): ?><span class="brand-mark brand-image"><img src="public/assets/uploads/cafe/<?= e(rawurlencode($storeLogo)) ?>" alt="Logo kafe"></span><?php else: ?><span class="brand-mark">SC</span><?php endif; ?><span><strong>Satria Caffe</strong><small>Management System</small></span></a>
<div class="nav-caption">MENU UTAMA</div>
<a class="nav-link <?= $currentRoute==='dashboard'?'active':'' ?>" href="<?= e(app_url('dashboard')) ?>"><span class="nav-icon">▦</span> Dashboard</a>
<?php if ($role==='kasir'): ?><a class="nav-link <?= str_starts_with($currentRoute,'pos')?'active':'' ?>" href="<?= e(app_url('pos')) ?>"><span class="nav-icon">▣</span> Kasir / POS</a><?php endif; ?>
<a class="nav-link <?= str_starts_with($currentRoute,'transactions')?'active':'' ?>" href="<?= e(app_url('transactions')) ?>"><span class="nav-icon">▤</span> Riwayat Transaksi</a>
<?php if (in_array($role,['owner','admin'],true)): ?>
<a class="nav-link <?= $currentRoute==='menus'?'active':'' ?>" href="<?= e(app_url('menus')) ?>"><span class="nav-icon">☕</span> Manajemen Menu</a>
<a class="nav-link <?= $currentRoute==='stock'?'active':'' ?>" href="<?= e(app_url('stock')) ?>"><span class="nav-icon">▤</span> Manajemen Stok</a>
<?php endif; ?>
<a class="nav-link <?= $currentRoute==='notifications'?'active':'' ?>" href="<?= e(app_url('notifications')) ?>"><span class="nav-icon">♢</span> Notifikasi <?php if($unreadCount): ?><span class="nav-count"><?= $unreadCount>99?'99+':$unreadCount ?></span><?php endif; ?></a>
<a class="nav-link <?= $currentRoute==='profile'?'active':'' ?>" href="<?= e(app_url('profile')) ?>"><span class="nav-icon">◉</span> Profil Saya</a>
<?php if ($role==='owner'): ?><a class="nav-link <?= $currentRoute==='settings'?'active':'' ?>" href="<?= e(app_url('settings')) ?>"><span class="nav-icon">⚙</span> Pengaturan Kafe</a><?php endif; ?>
<?php if (in_array($role,['owner','admin'],true)): ?><a class="nav-link <?= str_starts_with($currentRoute,'users')?'active':'' ?>" href="<?= e(app_url('users')) ?>"><span class="nav-icon">♙</span> Manajemen Pengguna</a><?php endif; ?>
<?php if ($role==='owner'): ?><a class="nav-link <?= str_starts_with($currentRoute,'reports')?'active':'' ?>" href="<?= e(app_url('reports')) ?>"><span class="nav-icon">▥</span> Laporan Penjualan</a><?php endif; ?>
<div class="sidebar-note"><span class="status-dot"></span> Akun <?= e(role_label($role)) ?> aktif</div></aside>
<main class="main-area"><header class="topbar"><div><div class="eyebrow">SISTEM INFORMASI KEDAI KOPI</div><h1><?= e($pageTitle) ?></h1></div>
<div class="profile-placeholder"><a class="notification-button" href="<?= e(app_url('notifications')) ?>" aria-label="Notifikasi">♢<?php if($unreadCount): ?><span><?= $unreadCount>99?'99+':$unreadCount ?></span><?php endif; ?></a><?php $profilePhoto = basename((string)($user['profile_photo'] ?? '')); ?><?php if($profilePhoto!==''): ?><span class="avatar avatar-image"><img src="<?= e('public/assets/uploads/profiles/' . rawurlencode($profilePhoto)) ?>" alt="Foto profil <?= e($user['name'] ?? 'pengguna') ?>"></span><?php else: ?><span class="avatar"><?= e(user_initials((string)($user['name'] ?? ''))) ?></span><?php endif; ?><span><strong><?= e($user['name']) ?></strong><small><?= e(role_label($role)) ?></small></span><form method="post" action="<?= e(app_url('logout')) ?>"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><button class="link-button" type="submit">Keluar</button></form></div></header>
<section class="page-content"><?php foreach (['success'=>$flashSuccess,'error'=>$flashError,'warning'=>$flashWarning] as $kind=>$message): if ($message): ?><div class="notice <?= e($kind) ?>"><?= e($message) ?></div><?php endif; endforeach; ?>
