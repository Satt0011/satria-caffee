<?php
declare(strict_types=1);

$router = new Router();
$auth = new AuthController($pdo);
$dashboard = new DashboardController($pdo);
$profile = new ProfileController($pdo);
$preference = new PreferenceController($pdo);
$userManagement = new UserManagementController($pdo);
$menu = new MenuController($pdo);
$stock = new StockController($pdo);
$pos = new PosController($pdo);
$report = new ReportController($pdo);
$notification = new NotificationController($pdo);
$settings = new SettingsController($pdo);

$router->get('setup', [$auth, 'setup']);
$router->post('setup', [$auth, 'storeOwner']);
$router->get('login', [$auth, 'login']);
$router->post('login', [$auth, 'authenticate']);
$router->post('logout', [$auth, 'logout']);

$router->get('dashboard', [$dashboard, 'index']);
$router->get('home', [$dashboard, 'index']);
$router->get('profile', [$profile, 'index']);
$router->post('profile/update', [$profile, 'update']);
$router->post('profile/photo', [$profile, 'uploadPhoto']);
$router->post('profile/password', [$profile, 'password']);
$router->post('preferences/theme', [$preference, 'saveTheme']);
$router->get('notifications', [$notification, 'index']);
$router->post('notifications/read', [$notification, 'read']);
$router->post('notifications/read-all', [$notification, 'readAll']);
$router->get('settings', [$settings, 'index']);
$router->post('settings/save', [$settings, 'save']);

$router->get('users', [$userManagement, 'index']);
$router->post('users/create', [$userManagement, 'create']);
$router->post('users/status', [$userManagement, 'status']);

$router->get('menus', [$menu, 'index']);
$router->post('menus/store', [$menu, 'store']);
$router->post('menus/update', [$menu, 'update']);
$router->get('stock', [$stock, 'index']);
$router->post('stock/adjust', [$stock, 'adjust']);

$router->get('pos', [$pos, 'index']);
$router->post('pos/cart', [$pos, 'cart']);
$router->post('pos/checkout', [$pos, 'checkout']);
$router->get('transactions', [$pos, 'history']);
$router->get('transactions/detail', [$pos, 'detail']);
$router->get('transactions/receipt', [$pos, 'receipt']);
$router->get('reports', [$report, 'index']);
$router->get('reports/export', [$report, 'export']);
$router->post('transactions/confirm', [$pos, 'confirm']);
$router->post('transactions/cancel', [$pos, 'cancel']);

return $router;
