<?php
declare(strict_types=1);

final class User extends BaseModel
{
    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, username, email, phone, role, status, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, username, email, phone, password, role, status, failed_attempts, created_at, updated_at)
             VALUES (:name, :username, :email, :phone, :password, :role, :status, 0, NOW(), NOW())'
        );
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function all(): array
    {
        return $this->db->query(
            "SELECT id, name, username, email, phone, role, status, created_at
             FROM users ORDER BY FIELD(role,'owner','admin','kasir'), name"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatus(int $id, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$status, $id]);
    }

    public function updateProfile(int $id, string $name, string $email, string $phone): void
    {
        $stmt = $this->db->prepare('UPDATE users SET name=?, email=?, phone=?, updated_at=NOW() WHERE id=?');
        $stmt->execute([$name, $email ?: null, $phone ?: null, $id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password=?, updated_at=NOW() WHERE id=?');
        $stmt->execute([$hash, $id]);
    }

    public function recordFailure(int $id, int $attempts, ?string $lockedUntil): void
    {
        $stmt = $this->db->prepare('UPDATE users SET failed_attempts=?, locked_until=?, updated_at=NOW() WHERE id=?');
        $stmt->execute([$attempts, $lockedUntil, $id]);
    }

    public function resetLoginState(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login=NOW(), updated_at=NOW() WHERE id=?');
        $stmt->execute([$id]);
    }

    public function findForAuth(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, username, email, phone, role, status FROM users WHERE id=?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
