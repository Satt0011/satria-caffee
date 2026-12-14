<?php
declare(strict_types=1);

final class MenuController extends Controller
{
    public function __construct(private PDO $db) {}

    private function ensureCategories(): void
    {
        $rows = [
            ['Coffee','coffee'], ['Non-Coffee','non-coffee'], ['Food','food']
        ];
        $find = $this->db->prepare('SELECT id FROM categories WHERE slug=? LIMIT 1');
        $insert = $this->db->prepare("INSERT INTO categories (name, slug, status, created_at, updated_at) VALUES (?, ?, 'aktif', NOW(), NOW())");
        foreach ($rows as $row) { $find->execute([$row[1]]); if (!$find->fetchColumn()) $insert->execute($row); }
    }

    public function index(): void
    {
        require_roles(['owner','admin']);
        $this->ensureCategories();
        $categories = $this->db->query("SELECT id,name FROM categories WHERE status='aktif' ORDER BY FIELD(slug,'coffee','non-coffee','food')")->fetchAll(PDO::FETCH_ASSOC);
        $sql = "SELECT m.*, c.name AS category_name FROM menus m JOIN categories c ON c.id=m.category_id";
        $params = [];
        if (isset($_GET['status']) && in_array($_GET['status'], ['aktif','nonaktif','diarsipkan'], true)) { $sql .= ' WHERE m.status=?'; $params[] = $_GET['status']; }
        $sql .= ' ORDER BY c.id, m.name';
        $stmt = $this->db->prepare($sql); $stmt->execute($params);
        $this->view('menus/index', ['pageTitle'=>'Manajemen Menu','menus'=>$stmt->fetchAll(PDO::FETCH_ASSOC),'categories'=>$categories]);
    }

    public function store(): void
    {
        require_roles(['owner','admin']); verify_csrf(); $this->ensureCategories();
        $name=trim((string)($_POST['name']??'')); $category=(int)($_POST['category_id']??0); $price=(int)($_POST['price']??0); $stock=(int)($_POST['stock']??0);
        if ($name==='' || mb_strlen($name)>120 || $price<0 || $stock<0) { flash('error','Nama, harga, atau stok tidak valid.'); redirect('menus'); }
        $check=$this->db->prepare("SELECT id FROM categories WHERE id=? AND status='aktif'"); $check->execute([$category]);
        if (!$check->fetchColumn()) { flash('error','Kategori tidak valid.'); redirect('menus'); }
        $image=null;
        try {
            $image=$this->uploadImage();
            $this->db->beginTransaction();
            $stmt=$this->db->prepare("INSERT INTO menus (category_id,name,image,price,stock,status,created_by,updated_by,created_at,updated_at) VALUES (?,?,?,?,?,'aktif',?,?,NOW(),NOW())");
            $stmt->execute([$category,$name,$image,$price,$stock,current_user()['id'],current_user()['id']]); $menuId=(int)$this->db->lastInsertId();
            if ($stock>0) { $log=$this->db->prepare("INSERT INTO stock_movements (menu_id,user_id,movement_type,stock_before,quantity_change,stock_after,reason,created_at) VALUES (?,?,'stok_awal',0,?,?,?,NOW())"); $log->execute([$menuId,current_user()['id'],$stock,$stock,'Stok awal saat menu dibuat']); }
            $this->db->commit(); flash('success','Menu berhasil ditambahkan.');
        } catch (Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); if($image)$this->deleteImage($image); error_log('[Satria Caffe menu] '.$e->getMessage()); flash('error','Menu gagal disimpan. Periksa struktur tabel dan data.'); }
        redirect('menus');
    }

    public function update(): void
    {
        require_roles(['owner','admin']); verify_csrf();
        $id=(int)($_POST['id']??0); $name=trim((string)($_POST['name']??'')); $category=(int)($_POST['category_id']??0); $price=(int)($_POST['price']??0); $status=(string)($_POST['status']??'aktif');
        if($id<1||$name===''||$price<0||!in_array($status,['aktif','nonaktif','diarsipkan'],true)){flash('error','Data menu tidak valid.');redirect('menus');}
        $old=$this->db->prepare('SELECT * FROM menus WHERE id=?');$old->execute([$id]);$menu=$old->fetch(PDO::FETCH_ASSOC);if(!$menu){flash('error','Menu tidak ditemukan.');redirect('menus');}
        $image=null;
        try{$image=$this->uploadImage(); $newImage=$image ?: $menu['image']; $this->db->beginTransaction();
            $stmt=$this->db->prepare('UPDATE menus SET category_id=?,name=?,image=?,price=?,status=?,updated_by=?,updated_at=NOW() WHERE id=?');$stmt->execute([$category,$name,$newImage,$price,$status,current_user()['id'],$id]);
            if((int)$menu['price']!==$price){$log=$this->db->prepare('INSERT INTO price_histories (menu_id,old_price,new_price,changed_by,created_at) VALUES (?,?,?,?,NOW())');$log->execute([$id,$menu['price'],$price,current_user()['id']]);}
            $this->db->commit(); if($image && $menu['image'])$this->deleteImage($menu['image']);flash('success','Menu berhasil diperbarui.');
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();if($image)$this->deleteImage($image);error_log('[Satria Caffe menu update] '.$e->getMessage());flash('error','Perubahan menu gagal disimpan.');}
        redirect('menus');
    }

    private function uploadImage(): ?string
    {
        if (empty($_FILES['image']['name'])) return null;
        if (!isset($_FILES['image']['tmp_name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Unggahan gambar gagal.');
        if ($_FILES['image']['size'] > 2*1024*1024) throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
        if(!$ext) throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
        $dir=ROOT_PATH.'/public/assets/uploads/menus'; if(!is_dir($dir)&&!mkdir($dir,0755,true))throw new RuntimeException('Folder upload tidak tersedia.');
        $name=bin2hex(random_bytes(16)).'.'.$ext; if(!move_uploaded_file($_FILES['image']['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Gambar tidak dapat disimpan.'); return $name;
    }
    private function deleteImage(?string $name): void { if($name && basename($name)===$name){$p=ROOT_PATH.'/public/assets/uploads/menus/'.$name;if(is_file($p))@unlink($p);} }
}
