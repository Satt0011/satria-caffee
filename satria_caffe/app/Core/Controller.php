<?php
declare(strict_types=1);

abstract class Controller
{
    protected function view(string $view, array $data = []): void
    {
        View::render($view, $data);
    }
}

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $viewFile = APP_PATH . '/Views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('View tidak ditemukan: ' . $view);
        }
        extract($data, EXTR_SKIP);
        if (current_user() && !isset($data['theme'])) {
            try {
                $themeQuery = $GLOBALS['pdo']->prepare('SELECT theme FROM user_preferences WHERE user_id=? LIMIT 1');
                $themeQuery->execute([(int) current_user()['id']]);
                $savedTheme = $themeQuery->fetchColumn();
                $theme = in_array($savedTheme, ['light', 'dark'], true) ? $savedTheme : 'light';
            } catch (Throwable $e) { $theme = 'light'; }
        }
        $isAuthPage = str_starts_with($view, 'auth/');
        if (!$isAuthPage) {
            require APP_PATH . '/Views/layouts/header.php';
        } else {
            require APP_PATH . '/Views/layouts/auth_header.php';
        }
        require $viewFile;
        if (!$isAuthPage) {
            require APP_PATH . '/Views/layouts/footer.php';
        } else {
            require APP_PATH . '/Views/layouts/auth_footer.php';
        }
    }
}
