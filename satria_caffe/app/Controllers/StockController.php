<?php
declare(strict_types=1);

final class StockController extends Controller
{
    public function __construct(private PDO $db) {}
    public function index(): void
    {
        require_roles(['owner','admin']);
        $menus=$this->db->query("SELECT m.id,m.name,m.stock,m.status,c.name category_name FROM menus m JOIN categories c ON c.id=m.category_id WHERE m.status<>'diarsipkan' ORDER BY m.stock ASC,m.name")->fetchAll(PDO::FETCH_ASSOC);
        $logs=$this->db->query("SELECT sm.*,m.name menu_name,u.name user_name FROM stock_movements sm JOIN menus m ON m.id=sm.menu_id LEFT JOIN users u ON u.id=sm.user_id ORDER BY sm.id DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
        $this->view('stock/index',['pageTitle'=>'Manajemen Stok','menus'=>$menus,'logs'=>$logs]);
    }
    public function adjust(): void
    {
        require_roles(['owner','admin']); verify_csrf(); $id=(int)($_POST['menu_id']??0);$type=(string)($_POST['movement_type']??'');$qty=(int)($_POST['quantity']??0);$reason=trim((string)($_POST['reason']??''));
        $allowed=['stok_masuk','stok_keluar','penyesuaian']; if($id<1||!in_array($type,$allowed,true)||$qty<1||$qty>100000||$reason===''){flash('error','Jenis, jumlah, dan alasan wajib diisi dengan benar.');redirect('stock');}
        try{$this->db->beginTransaction();$q=$this->db->prepare('SELECT id,name,stock FROM menus WHERE id=? FOR UPDATE');$q->execute([$id]);$menu=$q->fetch(PDO::FETCH_ASSOC);if(!$menu)throw new RuntimeException('Menu tidak ditemukan.');
            $before=(int)$menu['stock'];$delta=$type==='stok_masuk'?$qty:-$qty;$after=$before+$delta;if($after<0)throw new RuntimeException('Stok keluar melebihi stok tersedia.');
            $u=$this->db->prepare('UPDATE menus SET stock=?,updated_by=?,updated_at=NOW() WHERE id=?');$u->execute([$after,current_user()['id'],$id]);
            $l=$this->db->prepare('INSERT INTO stock_movements (menu_id,user_id,movement_type,stock_before,quantity_change,stock_after,reason,created_at) VALUES (?,?,?,?,?,?,?,NOW())');$l->execute([$id,current_user()['id'],$type,$before,$delta,$after,$reason]);
            if($after<=5){$n=$this->db->prepare("INSERT INTO notifications (user_id,type,title,message,reference_id,is_read,created_at) SELECT id,?, ?, ?, ?,0,NOW() FROM users WHERE role IN ('owner','admin') AND status='aktif'");$n->execute(['perubahan_stok','Stok perlu diperhatikan',$menu['name'].' tersisa '.$after.' unit.',$id]);}
            $this->db->commit();flash('success','Stok berhasil diperbarui.');
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();flash('error',$e instanceof RuntimeException?$e->getMessage():'Stok gagal diperbarui.');error_log('[Satria Caffe stock] '.$e->getMessage());}
        redirect('stock');
    }
}
