<?php
declare(strict_types=1);

final class UserPreference extends BaseModel
{
    public function getTheme(int $userId): string
    {
        $stmt = $this->db->prepare('SELECT theme FROM user_preferences WHERE user_id=? LIMIT 1');
        $stmt->execute([$userId]);
        $theme = $stmt->fetchColumn();
        return in_array($theme, ['light', 'dark'], true) ? $theme : 'light';
    }

    public function saveTheme(int $userId, string $theme): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_preferences (user_id, theme, updated_at)
             VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE theme=VALUES(theme), updated_at=NOW()'
        );
        $stmt->execute([$userId, $theme]);
    }
}
