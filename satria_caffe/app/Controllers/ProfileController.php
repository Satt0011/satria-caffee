<?php
declare(strict_types=1);

final class ProfileController extends Controller
{
    public function __construct(private PDO $db) {}

    public function index(): void
    {
        require_login();
        $this->view('users/profile', ['pageTitle' => 'Profil Saya', 'user' => current_user()]);
    }

    public function update(): void
    {
        require_login();
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($name === '' || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            flash('error', 'Nama wajib diisi dan format email harus valid.');
            redirect('profile');
        }
        (new User($this->db))->updateProfile((int) current_user()['id'], $name, $email, $phone);
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['phone'] = $phone;
        flash('success', 'Profil berhasil diperbarui.');
        redirect('profile');
    }

    public function uploadPhoto(): void
    {
        require_login();
        verify_csrf();

        if (!isset($_FILES['profile_photo']) || !is_array($_FILES['profile_photo'])) {
            flash('error', 'Pilih foto profil terlebih dahulu.');
            redirect('profile');
        }

        $file = $_FILES['profile_photo'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('error', 'Foto gagal diunggah. Pastikan ukuran file tidak melebihi 2 MB.');
            redirect('profile');
        }

        if ((int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 2 * 1024 * 1024) {
            flash('error', 'Ukuran foto maksimal 2 MB.');
            redirect('profile');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $imageInfo = $tmp !== '' ? @getimagesize($tmp) : false;
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $tmp !== '' ? $finfo->file($tmp) : false;
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if ($imageInfo === false || !isset($allowed[$mime])) {
            flash('error', 'Format foto harus JPG, PNG, atau WEBP yang valid.');
            redirect('profile');
        }

        $userId = (int) current_user()['id'];
        $uploadDir = dirname(__DIR__, 2) . '/public/assets/uploads/profiles';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            flash('error', 'Direktori penyimpanan foto tidak dapat dibuat.');
            redirect('profile');
        }

        $filename = 'user_' . $userId . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        $destination = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($tmp, $destination)) {
            flash('error', 'Foto profil gagal disimpan.');
            redirect('profile');
        }

        $oldPhoto = (string) (current_user()['profile_photo'] ?? '');
        try {
            $stmt = $this->db->prepare('UPDATE users SET profile_photo=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$filename, $userId]);
        } catch (Throwable $e) {
            @unlink($destination);
            flash('error', 'Kolom foto profil belum tersedia. Jalankan SQL pembaruan database terlebih dahulu.');
            redirect('profile');
        }

        $_SESSION['user']['profile_photo'] = $filename;

        if ($oldPhoto !== '' && basename($oldPhoto) === $oldPhoto) {
            $oldPath = $uploadDir . '/' . $oldPhoto;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        flash('success', 'Foto profil berhasil diperbarui.');
        redirect('profile');
    }

    public function password(): void
    {
        require_login();
        verify_csrf();
        $old = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        $stmt = $this->db->prepare('SELECT password FROM users WHERE id=?');
        $stmt->execute([(int) current_user()['id']]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($old, $hash) || strlen($new) < 10 || $new !== $confirm) {
            flash('error', 'Password lama tidak sesuai atau password baru belum memenuhi ketentuan.');
            redirect('profile');
        }
        (new User($this->db))->updatePassword((int) current_user()['id'], password_hash($new, PASSWORD_DEFAULT));
        flash('success', 'Password berhasil diubah.');
        redirect('profile');
    }
}
