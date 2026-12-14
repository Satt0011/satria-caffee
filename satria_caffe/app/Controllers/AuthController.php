<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public function __construct(private PDO $db) {}

    public function setup(): void
    {
        $users = new User($this->db);
        if ($users->countAll() > 0) {
            redirect('login');
        }
        $this->view('auth/setup', ['pageTitle' => 'Buat Owner Pertama']);
    }

    public function storeOwner(): void
    {
        verify_csrf();
        $users = new User($this->db);
        if ($users->countAll() > 0) {
            redirect('login');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if ($name === '' || !preg_match('/^[A-Za-z0-9_.-]{4,30}$/', $username) ||
            strlen($password) < 10 || $password !== $confirm ||
            ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            flash('error', 'Periksa kembali data. Username 4–30 karakter; password minimal 10 karakter dan harus sama dengan konfirmasi.');
            redirect('setup');
        }

        try {
            $users->create([
                'name' => $name,
                'username' => $username,
                'email' => $email ?: null,
                'phone' => $phone ?: null,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'owner',
                'status' => 'aktif',
            ]);
            flash('success', 'Akun Owner berhasil dibuat. Silakan login.');
            redirect('login');
        } catch (PDOException $e) {
            error_log('[Satria Caffe setup] ' . $e->getMessage());
            flash('error', 'Akun tidak dapat dibuat. Pastikan username atau email belum digunakan.');
            redirect('setup');
        }
    }

    public function login(): void
    {
        if (current_user()) redirect('dashboard');
        if ((new User($this->db))->countAll() === 0) redirect('setup');
        $this->view('auth/login', ['pageTitle' => 'Login']);
    }

    public function authenticate(): void
    {
        verify_csrf();
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $userModel = new User($this->db);
        $user = $userModel->findByUsername($username);

        if (!$user || $user['status'] !== 'aktif') {
            flash('error', 'Username atau password tidak sesuai.');
            redirect('login');
        }

        if (!empty($user['locked_until']) && strtotime((string) $user['locked_until']) > time()) {
            flash('error', 'Akun terkunci sementara. Coba kembali setelah 5 menit.');
            redirect('login');
        }

        if (!password_verify($password, (string) $user['password'])) {
            $attempts = (int) $user['failed_attempts'] + 1;
            $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 300) : null;
            $userModel->recordFailure((int) $user['id'], $attempts >= 5 ? 0 : $attempts, $lockedUntil);
            flash('error', 'Username atau password tidak sesuai.');
            redirect('login');
        }

        $userModel->resetLoginState((int) $user['id']);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'profile_photo' => $user['profile_photo'] ?? null,
            'role' => $user['role'],
        ];
        $_SESSION['_last_activity'] = time();
        flash('success', 'Login berhasil. Selamat datang, ' . $user['name'] . '.');
        redirect('dashboard');
    }

    public function logout(): void
    {
        verify_csrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('login');
    }
}
