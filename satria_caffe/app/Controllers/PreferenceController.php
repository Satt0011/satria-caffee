<?php
declare(strict_types=1);
final class PreferenceController extends Controller
{
    public function __construct(private PDO $db) {}
    public function saveTheme(): void
    {
        require_login(); verify_csrf();
        $theme=(string)($_POST['theme']??'light');
        if(!in_array($theme,['light','dark'],true)){flash('error','Pilihan tema tidak valid.');redirect('dashboard');}
        (new UserPreference($this->db))->saveTheme((int)current_user()['id'],$theme);
        flash('success','Preferensi tema berhasil disimpan dan diterapkan ke seluruh halaman.');
        $back=(string)($_POST['return_to']??'dashboard');
        $allowed=['dashboard','profile','menus','stock','transactions','notifications','settings'];
        redirect(in_array($back,$allowed,true)?$back:'dashboard');
    }
}
