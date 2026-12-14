<?php
declare(strict_types=1);

final class UserManagementController extends Controller
{
    public function __construct(private PDO $db) {}

    public function index(): void
    {
        require_roles(['owner', 'admin']);
        $this->view('users/index', [
            'pageTitle' => 'Manajemen Pengguna',
            'users' => (new User($this->db))->all(),
            'actorRole' => current_user()['role'],
        ]);
    }

    public function create(): void
    {
        require_roles(['owner', 'admin']);
        verify_csrf();
        $actor = current_user()['role'];
        $role = (string) ($_POST['role'] ?? 'kasir');
        if ($actor === 'admin') $role = 'kasir';
        if ($actor === 'owner' && !in_array($role, ['admin', 'kasir'], true)) $role = 'kasir';

        $name = trim((string) ($_POST['name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || !preg_match('/^[A-Za-z0-9_.-]{4,30}$/', $username) ||
            strlen($password) < 10 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            flash('error', 'Data tidak valid. Username minimal 4 karakter dan password minimal 10 karakter.');
            redirect('users');
        }

        try {
            (new User($this->db))->create([
                'name' => $name, 'username' => $username, 'email' => $email ?: null,
                'phone' => $phone ?: null, 'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role, 'status' => 'aktif',
            ]);
            flash('success', 'Pengguna berhasil ditambahkan.');
        } catch (PDOException $e) {
            error_log('[Satria Caffe user create] ' . $e->getMessage());
            flash('error', 'Pengguna gagal ditambahkan. Periksa username atau email yang mungkin sudah digunakan.');
        }
        redirect('users');
    }

    public function status(): void
    {
        require_roles(['owner', 'admin']);
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        $target = (new User($this->db))->find($id);
        if (!$target || !in_array($status, ['aktif', 'nonaktif', 'diarsipkan'], true) ||
            $id === (int) current_user()['id']) {
            flash('error', 'Perubahan status tidak diizinkan.');
            redirect('users');
        }

        $actorRole = current_user()['role'];
        if ($actorRole === 'admin' && $target['role'] !== 'kasir') {
            http_response_code(403);
            exit('Admin hanya dapat mengelola akun Kasir.');
        }
        if ($actorRole === 'owner' && $target['role'] === 'owner') {
            flash('error', 'Akun Owner tidak dapat diubah statusnya melalui halaman ini.');
            redirect('users');
        }
        (new User($this->db))->updateStatus($id, $status);
        flash('success', 'Status pengguna berhasil diperbarui.');
        redirect('users');
    }
}
