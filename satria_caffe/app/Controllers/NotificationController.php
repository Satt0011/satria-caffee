<?php
declare(strict_types=1);
final class NotificationController extends Controller
{
    public function __construct(private PDO $db) {}
    public function index(): void
    {
        require_login(); $q=$this->db->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT 100');
        $q->execute([(int)current_user()['id']]);
        $this->view('notifications/index',['pageTitle'=>'Notifikasi','notifications'=>$q->fetchAll(PDO::FETCH_ASSOC)]);
    }
    public function read(): void
    {
        require_login(); verify_csrf(); $id=(int)($_POST['id']??0);
        $q=$this->db->prepare('UPDATE notifications SET is_read=1,read_at=NOW() WHERE id=? AND user_id=?'); $q->execute([$id,(int)current_user()['id']]);
        redirect('notifications');
    }
    public function readAll(): void
    {
        require_login(); verify_csrf(); $q=$this->db->prepare('UPDATE notifications SET is_read=1,read_at=NOW() WHERE user_id=? AND is_read=0'); $q->execute([(int)current_user()['id']]);
        flash('success','Semua notifikasi ditandai telah dibaca.'); redirect('notifications');
    }
}
