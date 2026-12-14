<?php
declare(strict_types=1);
final class SettingsController extends Controller
{
    public function __construct(private PDO $db) {}
    public function index(): void
    {
        require_roles(['owner']);
        $rows=$this->db->query("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('store_name','store_address','store_phone','receipt_footer','store_logo')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->view('settings/index',['pageTitle'=>'Pengaturan Kafe','settings'=>$rows]);
    }
    public function save(): void
    {
        require_roles(['owner']); verify_csrf();
        $values=['store_name'=>trim((string)($_POST['store_name']??'')),'store_address'=>trim((string)($_POST['store_address']??'')),'store_phone'=>trim((string)($_POST['store_phone']??'')),'receipt_footer'=>trim((string)($_POST['receipt_footer']??''))];
        $logoName=null;
        try { $logoName=$this->uploadLogo(); } catch(Throwable $e) { flash('error',$e->getMessage()); redirect('settings'); }
        if($values['store_name']==='' || mb_strlen($values['store_name'])>120 || mb_strlen($values['store_address'])>255 || mb_strlen($values['store_phone'])>30 || mb_strlen($values['receipt_footer'])>255){flash('error','Periksa kembali data kafe. Nama wajib diisi dan panjang data tidak boleh melebihi batas.');redirect('settings');}
        try{$this->db->beginTransaction();$q=$this->db->prepare('INSERT INTO settings (setting_key,setting_value,updated_by,updated_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by),updated_at=NOW()');foreach($values as $key=>$value)$q->execute([$key,$value,(int)current_user()['id']]);if($logoName!==null)$q->execute(['store_logo',$logoName,(int)current_user()['id']]);$this->db->commit();flash('success','Pengaturan kafe berhasil disimpan. Logo dan identitas kafe akan digunakan pada header serta nota.');}
        catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();error_log('[Satria Caffe settings] '.$e->getMessage());flash('error','Pengaturan gagal disimpan. Periksa struktur tabel settings.');}
        redirect('settings');
    }
    private function uploadLogo(): ?string
    {
        if(!isset($_FILES['store_logo']) || (int)($_FILES['store_logo']['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
        if((int)$_FILES['store_logo']['error']!==UPLOAD_ERR_OK) throw new RuntimeException('Unggahan logo gagal.');
        if((int)$_FILES['store_logo']['size']>2*1024*1024) throw new RuntimeException('Ukuran logo maksimal 2 MB.');
        $tmp=$_FILES['store_logo']['tmp_name']; $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
        if(!isset($extensions[$mime]) || @getimagesize($tmp)===false) throw new RuntimeException('Format logo harus PNG, JPG, atau WEBP.');
        $dir=ROOT_PATH.'/public/assets/uploads/cafe'; if(!is_dir($dir)&&!mkdir($dir,0755,true)) throw new RuntimeException('Folder penyimpanan logo tidak tersedia.');
        $name='logo_'.bin2hex(random_bytes(12)).'.'.$extensions[$mime];
        if(!move_uploaded_file($tmp,$dir.'/'.$name)) throw new RuntimeException('Logo tidak dapat disimpan.');
        return $name;
    }
}
