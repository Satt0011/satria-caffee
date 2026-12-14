<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function __construct(private PDO $db) {}
    public function index(): void
    {
        require_login();
        $theme=(new UserPreference($this->db))->getTheme((int)current_user()['id']);
        $stats=['menu_count'=>0,'low_stock'=>0,'out_stock'=>0,'active_menu'=>0];
        try{$row=$this->db->query("SELECT COUNT(*) menu_count, SUM(stock BETWEEN 1 AND 5 AND status<>'diarsipkan') low_stock, SUM(stock=0 AND status<>'diarsipkan') out_stock, SUM(status='aktif') active_menu FROM menus")->fetch(PDO::FETCH_ASSOC);if($row)$stats=array_map('intval',$row);}catch(Throwable $e){error_log('[Satria Caffe dashboard] '.$e->getMessage());}
        $this->view('dashboard/index',['pageTitle'=>'Ringkasan','theme'=>$theme,'user'=>current_user(),'stats'=>$stats]);
    }
}
