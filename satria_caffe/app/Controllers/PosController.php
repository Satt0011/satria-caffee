<?php
declare(strict_types=1);

final class PosController extends Controller
{
    public function __construct(private PDO $db) {}

    public function index(): void
    {
        require_roles(['kasir']);
        $categories = $this->db->query("SELECT id,name FROM categories WHERE status='aktif' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        $menus = $this->db->query("SELECT m.id,m.name,m.price,m.stock,m.image,c.name category_name,c.id category_id FROM menus m JOIN categories c ON c.id=m.category_id WHERE m.status='aktif' AND c.status='aktif' ORDER BY c.name,m.name")->fetchAll(PDO::FETCH_ASSOC);
        $cart = $_SESSION['pos_cart'] ?? [];
        if ($cart) {
            $refresh=$this->db->prepare("SELECT name,price FROM menus WHERE id=? AND status='aktif'");
            foreach ($cart as $key=>$item) { $refresh->execute([(int)$key]); $live=$refresh->fetch(PDO::FETCH_ASSOC); if($live) { $cart[$key]['name']=$live['name']; $cart[$key]['price']=(int)$live['price']; } }
            $_SESSION['pos_cart']=$cart;
        }
        $this->view('pos/index', ['pageTitle'=>'Point of Sale','categories'=>$categories,'menus'=>$menus,'cart'=>$cart]);
    }

    public function cart(): void
    {
        require_roles(['kasir']); verify_csrf();
        $action=(string)($_POST['action']??''); $id=(int)($_POST['menu_id']??0); $qty=(int)($_POST['quantity']??1);
        $cart=$_SESSION['pos_cart']??[];
        if($action==='clear') { $_SESSION['pos_cart']=[]; flash('success','Keranjang dikosongkan.'); redirect('pos'); }
        if($action==='remove') { unset($cart[$id]); $_SESSION['pos_cart']=$cart; redirect('pos'); }
        if($action==='set') {
            if($qty<1 || $qty>100000) { flash('error','Jumlah harus berupa bilangan bulat positif.'); redirect('pos'); }
            if(isset($cart[$id])) $cart[$id]['quantity']=$qty;
        } elseif($action==='add') {
            $q=$this->db->prepare("SELECT id,name,price,stock FROM menus WHERE id=? AND status='aktif'"); $q->execute([$id]); $m=$q->fetch(PDO::FETCH_ASSOC);
            if(!$m || (int)$m['stock']<1) { flash('error','Menu tidak tersedia atau stok habis.'); redirect('pos'); }
            $cart[$id]=['menu_id'=>(int)$m['id'],'name'=>$m['name'],'price'=>(int)$m['price'],'quantity'=>min((int)($cart[$id]['quantity']??0)+1,(int)$m['stock'])];
        }
        $_SESSION['pos_cart']=$cart; redirect('pos');
    }

    public function checkout(): void
    {
        require_roles(['kasir']); verify_csrf();
        $customer=trim((string)($_POST['customer_name']??'')); $method=(string)($_POST['payment_method']??'');
        $received=(int)($_POST['cash_received']??0); $cart=$_SESSION['pos_cart']??[];
        if($customer==='' || mb_strlen($customer)>120 || !$cart || !in_array($method,['tunai','qris'],true)) { flash('error','Nama pelanggan, keranjang, dan metode pembayaran wajib valid.'); redirect('pos'); }
        try {
            $this->db->beginTransaction(); $lines=[]; $total=0; $invoiceLock=false; $lockName='';
            foreach($cart as $row) {
                $id=(int)$row['menu_id']; $qty=(int)$row['quantity'];
                if($qty<1) throw new RuntimeException('Jumlah menu tidak valid.');
                $q=$this->db->prepare("SELECT id,name,price,stock FROM menus WHERE id=? AND status='aktif' FOR UPDATE"); $q->execute([$id]); $m=$q->fetch(PDO::FETCH_ASSOC);
                if(!$m) throw new RuntimeException('Salah satu menu sudah tidak aktif. Muat ulang keranjang.');
                if((int)$m['stock']<$qty) throw new RuntimeException('Stok '.$m['name'].' tidak mencukupi. Stok tersedia: '.$m['stock'].'.');
                $price=(int)$m['price']; $subtotal=$price*$qty; $total+=$subtotal;
                $lines[]=['id'=>$id,'name'=>$m['name'],'price'=>$price,'qty'=>$qty,'subtotal'=>$subtotal];
            }
            if($method==='tunai' && $received<$total) throw new RuntimeException('Uang diterima kurang dari total transaksi.');
            // Serialisasi nomor invoice per tanggal agar urutan harian tidak bentrok pada checkout bersamaan.
            $date=date('Ymd'); $lockName='satriacaffe_invoice_'.$date;
            $lock=$this->db->prepare('SELECT GET_LOCK(?,10)'); $lock->execute([$lockName]);
            if((int)$lock->fetchColumn()!==1) throw new RuntimeException('Nomor invoice sedang diproses. Silakan coba kembali.');
            $invoiceLock=true;
            {
                $prefix='INV-'.$date.'-';
                $seq=$this->db->prepare("SELECT MAX(CAST(SUBSTRING(invoice_number, ?) AS UNSIGNED)) FROM transactions WHERE invoice_number LIKE ?");
                $seq->execute([strlen($prefix)+1,$prefix.'%']); $next=(int)$seq->fetchColumn()+1;
                $invoice=$prefix.str_pad((string)$next,4,'0',STR_PAD_LEFT);
                $status=$method==='tunai'?'berhasil':'menunggu_pembayaran';
                $ins=$this->db->prepare('INSERT INTO transactions (invoice_number,customer_name,cashier_id,total,payment_method,payment_status,cash_received,change_amount,confirmed_by,paid_at,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
                $ins->execute([$invoice,$customer,current_user()['id'],$total,$method,$status,$method==='tunai'?$received:null,$method==='tunai'?$received-$total:null,$method==='tunai'?current_user()['id']:null,$method==='tunai'?date('Y-m-d H:i:s'):null]);
                $transactionId=(int)$this->db->lastInsertId();
                $detail=$this->db->prepare('INSERT INTO transaction_details (transaction_id,menu_id,menu_name,unit_price,quantity,subtotal,created_at) VALUES (?,?,?,?,?,?,NOW())');
                foreach($lines as $line) {
                    $detail->execute([$transactionId,$line['id'],$line['name'],$line['price'],$line['qty'],$line['subtotal']]);
                    if($method==='tunai') {
                        $before=(int)$this->db->query('SELECT stock FROM menus WHERE id='.(int)$line['id'])->fetchColumn();
                        $after=$before-$line['qty'];
                        $u=$this->db->prepare('UPDATE menus SET stock=?,updated_by=?,updated_at=NOW() WHERE id=?'); $u->execute([$after,current_user()['id'],$line['id']]);
                        $mv=$this->db->prepare("INSERT INTO stock_movements (menu_id,movement_type,stock_before,quantity_change,stock_after,user_id,reason,created_at) VALUES (?,'penjualan',?,?,?,?,?,NOW())");
                        $mv->execute([$line['id'],$before,-$line['qty'],$after,current_user()['id'],'Penjualan '.$invoice]);
                    }
                }
                if($method==='tunai') { $this->notifyOwners('transaksi_berhasil','Transaksi berhasil','Transaksi '.$invoice.' berhasil dibayar.',$transactionId); $this->notifyUser((int)current_user()['id'],'transaksi_berhasil','Transaksi berhasil','Transaksi '.$invoice.' berhasil dibayar dan tersimpan.',$transactionId); } else { $this->notifyUser((int)current_user()['id'],'transaksi_menunggu','Transaksi QRIS dibuat','Transaksi '.$invoice.' tersimpan dan menunggu konfirmasi pembayaran.',$transactionId); }
            }
            $this->db->commit();
            if($invoiceLock) { $release=$this->db->prepare('SELECT RELEASE_LOCK(?)'); $release->execute([$lockName]); $invoiceLock=false; }
            $_SESSION['pos_cart']=[];
            flash('success',$method==='tunai'?'Transaksi berhasil disimpan. Invoice '.$invoice:'Transaksi QRIS tersimpan dan menunggu konfirmasi pembayaran. Invoice '.$invoice);
            header('Location: '.app_url('transactions/detail').'&id='.$transactionId); exit;
        } catch(Throwable $e) {
            if($this->db->inTransaction()) $this->db->rollBack();
            if($invoiceLock && $lockName!=='') { try { $release=$this->db->prepare('SELECT RELEASE_LOCK(?)'); $release->execute([$lockName]); } catch(Throwable $ignored) {} }
            flash('error',$e instanceof RuntimeException?$e->getMessage():'Transaksi gagal diproses. Keranjang tetap disimpan.');
            error_log('[Satria Caffe POS] '.$e->getMessage()); redirect('pos');
        }
    }

    public function history(): void
    {
        require_roles(['owner','admin','kasir']);
        $where=[]; $params=[];
        if(current_user()['role']==='kasir') { $where[]='t.cashier_id=?'; $params[]=(int)current_user()['id']; }
        $search=trim((string)($_GET['q']??'')); if($search!==''){ $where[]='(t.invoice_number LIKE ? OR t.customer_name LIKE ?)'; $params[]='%'.$search.'%'; $params[]='%'.$search.'%'; }
        $status=(string)($_GET['status']??''); if(in_array($status,['berhasil','menunggu_pembayaran','dibatalkan'],true)){ $where[]='t.payment_status=?'; $params[]=$status; } else {$status='';}
        $from=(string)($_GET['from']??''); $to=(string)($_GET['to']??'');
        if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)){ $where[]='t.created_at>=?'; $params[]=$from.' 00:00:00'; } else {$from='';}
        if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)){ $where[]='t.created_at<?'; $params[]=date('Y-m-d',strtotime($to.' +1 day')).' 00:00:00'; } else {$to='';}
        $sqlWhere=$where?'WHERE '.implode(' AND ',$where):'';
        $q=$this->db->prepare("SELECT t.*,u.name cashier_name FROM transactions t JOIN users u ON u.id=t.cashier_id $sqlWhere ORDER BY t.id DESC LIMIT 300"); $q->execute($params);
        $this->view('transactions/index',['pageTitle'=>'Riwayat Transaksi','transactions'=>$q->fetchAll(PDO::FETCH_ASSOC),'filters'=>['q'=>$search,'status'=>$status,'from'=>$from,'to'=>$to]]);
    }

    public function detail(): void
    {
        require_roles(['owner','admin','kasir']); $id=(int)($_GET['id']??0);
        $q=$this->db->prepare('SELECT t.*,u.name cashier_name,cu.name confirmer_name,xu.name canceller_name FROM transactions t JOIN users u ON u.id=t.cashier_id LEFT JOIN users cu ON cu.id=t.confirmed_by LEFT JOIN users xu ON xu.id=t.cancelled_by WHERE t.id=?'); $q->execute([$id]); $transaction=$q->fetch(PDO::FETCH_ASSOC);
        if(!$transaction || (current_user()['role']==='kasir' && (int)$transaction['cashier_id']!==(int)current_user()['id'])) { http_response_code(404); $this->view('errors/404',['pageTitle'=>'Transaksi tidak ditemukan']); return; }
        $d=$this->db->prepare('SELECT * FROM transaction_details WHERE transaction_id=? ORDER BY id'); $d->execute([$id]);
        $this->view('transactions/detail',['pageTitle'=>'Detail Transaksi','transaction'=>$transaction,'details'=>$d->fetchAll(PDO::FETCH_ASSOC)]);
    }

    public function receipt(): void
    {
        require_roles(['owner','admin','kasir']); $id=(int)($_GET['id']??0);
        $q=$this->db->prepare('SELECT t.*,u.name cashier_name,cu.name confirmer_name FROM transactions t JOIN users u ON u.id=t.cashier_id LEFT JOIN users cu ON cu.id=t.confirmed_by WHERE t.id=?'); $q->execute([$id]); $transaction=$q->fetch(PDO::FETCH_ASSOC);
        if(!$transaction || (current_user()['role']==='kasir' && (int)$transaction['cashier_id']!==(int)current_user()['id'])) { http_response_code(404); $this->view('errors/404',['pageTitle'=>'Nota tidak ditemukan']); return; }
        $d=$this->db->prepare('SELECT menu_name,unit_price,quantity,subtotal FROM transaction_details WHERE transaction_id=? ORDER BY id'); $d->execute([$id]);
        $setting=$this->db->query("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('store_name','store_address','store_phone','receipt_footer','store_logo')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->view('transactions/receipt',['pageTitle'=>'Nota '.$transaction['invoice_number'],'transaction'=>$transaction,'details'=>$d->fetchAll(PDO::FETCH_ASSOC),'settings'=>$setting]);
    }

    public function confirm(): void
    {
        require_roles(['owner','admin','kasir']); verify_csrf(); $id=(int)($_POST['transaction_id']??0);
        try {
            $this->db->beginTransaction(); $q=$this->db->prepare("SELECT * FROM transactions WHERE id=? AND payment_method='qris' FOR UPDATE"); $q->execute([$id]); $t=$q->fetch(PDO::FETCH_ASSOC);
            if(!$t || $t['payment_status']!=='menunggu_pembayaran') throw new RuntimeException('Transaksi tidak berstatus menunggu pembayaran.');
            $d=$this->db->prepare('SELECT menu_id,menu_name,quantity FROM transaction_details WHERE transaction_id=?'); $d->execute([$id]); $lines=$d->fetchAll(PDO::FETCH_ASSOC);
            foreach($lines as $line) { $s=$this->db->prepare('SELECT name,stock FROM menus WHERE id=? FOR UPDATE'); $s->execute([$line['menu_id']]); $m=$s->fetch(PDO::FETCH_ASSOC); if(!$m || (int)$m['stock']<(int)$line['quantity']) throw new RuntimeException('Stok '.$line['menu_name'].' tidak mencukupi. Pembayaran belum dapat dikonfirmasi.'); }
            foreach($lines as $line) { $s=$this->db->prepare('SELECT stock FROM menus WHERE id=?'); $s->execute([$line['menu_id']]); $before=(int)$s->fetchColumn(); $after=$before-(int)$line['quantity']; $u=$this->db->prepare('UPDATE menus SET stock=?,updated_by=?,updated_at=NOW() WHERE id=?'); $u->execute([$after,current_user()['id'],$line['menu_id']]); $mv=$this->db->prepare("INSERT INTO stock_movements (menu_id,movement_type,stock_before,quantity_change,stock_after,user_id,reason,created_at) VALUES (?,'penjualan',?,?,?,?,?,NOW())"); $mv->execute([$line['menu_id'],$before,-(int)$line['quantity'],$after,current_user()['id'],'Konfirmasi QRIS '.$t['invoice_number']]); }
            $u=$this->db->prepare("UPDATE transactions SET payment_status='berhasil',confirmed_by=?,paid_at=NOW(),updated_at=NOW() WHERE id=?"); $u->execute([current_user()['id'],$id]);
            $this->notifyOwners('transaksi_berhasil','Pembayaran QRIS dikonfirmasi','Transaksi '.$t['invoice_number'].' berhasil dibayar.',$id); $this->notifyUser((int)$t['cashier_id'],'transaksi_berhasil','Pembayaran QRIS berhasil','Transaksi '.$t['invoice_number'].' telah dikonfirmasi dan berhasil dibayar.',$id);
            $this->db->commit(); flash('success','Pembayaran QRIS berhasil dikonfirmasi dan stok diperbarui.');
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); flash('error',$e instanceof RuntimeException?$e->getMessage():'Konfirmasi gagal diproses.'); error_log('[Satria Caffe QRIS] '.$e->getMessage()); }
        header('Location: '.app_url('transactions/detail').'&id='.$id); exit;
    }

    public function cancel(): void
    {
        require_roles(['owner']); verify_csrf(); $id=(int)($_POST['transaction_id']??0); $reason=trim((string)($_POST['cancel_reason']??''));
        if($reason==='') { flash('error','Alasan pembatalan wajib diisi.'); header('Location: '.app_url('transactions/detail').'&id='.$id); exit; }
        try {
            $this->db->beginTransaction(); $q=$this->db->prepare('SELECT * FROM transactions WHERE id=? FOR UPDATE'); $q->execute([$id]); $t=$q->fetch(PDO::FETCH_ASSOC);
            if(!$t || $t['payment_status']==='dibatalkan') throw new RuntimeException('Transaksi tidak ditemukan atau sudah dibatalkan.');
            if($t['payment_status']==='berhasil') {
                $d=$this->db->prepare('SELECT menu_id,menu_name,quantity FROM transaction_details WHERE transaction_id=?'); $d->execute([$id]); $lines=$d->fetchAll(PDO::FETCH_ASSOC);
                foreach($lines as $line) { $s=$this->db->prepare('SELECT stock FROM menus WHERE id=? FOR UPDATE'); $s->execute([$line['menu_id']]); $before=(int)$s->fetchColumn(); $after=$before+(int)$line['quantity']; $u=$this->db->prepare('UPDATE menus SET stock=?,updated_by=?,updated_at=NOW() WHERE id=?'); $u->execute([$after,current_user()['id'],$line['menu_id']]); $mv=$this->db->prepare("INSERT INTO stock_movements (menu_id,movement_type,stock_before,quantity_change,stock_after,user_id,reason,created_at) VALUES (?,'retur_pembatalan',?,?,?,?,?,NOW())"); $mv->execute([$line['menu_id'],$before,(int)$line['quantity'],$after,current_user()['id'],'Pembatalan '.$t['invoice_number']]); }
            }
            $u=$this->db->prepare("UPDATE transactions SET payment_status='dibatalkan',cancelled_by=?,cancel_reason=?,cancelled_at=NOW(),updated_at=NOW() WHERE id=?"); $u->execute([current_user()['id'],$reason,$id]);
            $this->notifyOwners('transaksi_dibatalkan','Transaksi dibatalkan','Transaksi '.$t['invoice_number'].' dibatalkan.',$id);
            $this->db->commit(); flash('success','Transaksi dibatalkan. Jika sebelumnya berhasil, stok telah dikembalikan. Pengembalian dana QRIS dilakukan secara manual.');
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); flash('error',$e instanceof RuntimeException?$e->getMessage():'Pembatalan gagal diproses.'); error_log('[Satria Caffe cancel] '.$e->getMessage()); }
        header('Location: '.app_url('transactions/detail').'&id='.$id); exit;
    }

    private function notifyUser(int $userId,string $type,string $title,string $message,int $referenceId): void
    {
        $n=$this->db->prepare('INSERT INTO notifications (user_id,type,title,message,reference_id,is_read,created_at) VALUES (?,?,?,?,?,0,NOW())'); $n->execute([$userId,$type,$title,$message,$referenceId]);
    }

    private function notifyOwners(string $type,string $title,string $message,int $referenceId): void
    {
        $n=$this->db->prepare("INSERT INTO notifications (user_id,type,title,message,reference_id,is_read,created_at) SELECT id,?,?,?,?,0,NOW() FROM users WHERE role='owner' AND status='aktif'");
        $n->execute([$type,$title,$message,$referenceId]);
    }
}
